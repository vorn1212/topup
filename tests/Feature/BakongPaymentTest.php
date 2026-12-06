<?php

namespace Tests\Feature;

use App\Contracts\BakongGateway;
use App\Enums\DepositStatus;
use App\Exceptions\BakongUnavailableException;
use App\Models\User;
use App\Models\WalletDeposit;
use App\Services\Payment\BakongClient;
use App\Services\Payment\BakongPaymentService;
use App\Services\Payment\BakongTransaction;
use App\Services\Payment\FakeBakongGateway;
use App\Services\Wallet\WalletService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BakongPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function bakong(): BakongPaymentService
    {
        return app(BakongPaymentService::class);
    }

    private function open(string $amount = '10.50'): WalletDeposit
    {
        return $this->bakong()->open($this->user, $amount);
    }

    private function balance(): string
    {
        return app(WalletService::class)->getBalance($this->user);
    }

    /** Bakong answers with this payment for any code. */
    private function bakongReports(?BakongTransaction $payment): void
    {
        $this->app->instance(BakongGateway::class, new class($payment) implements BakongGateway
        {
            public function __construct(private ?BakongTransaction $payment) {}

            public function findByMd5(string $md5): ?BakongTransaction
            {
                return $this->payment;
            }
        });
    }

    private function bakongIsDown(): void
    {
        $this->app->instance(BakongGateway::class, new class implements BakongGateway
        {
            public function findByMd5(string $md5): ?BakongTransaction
            {
                throw new BakongUnavailableException('HTTP 403');
            }
        });
    }

    private function payment(string $amount = '10.50', string $to = 'topup@test', string $currency = 'USD'): BakongTransaction
    {
        return new BakongTransaction(str_repeat('a', 64), 'payer@aba', $to, $amount, $currency, CarbonImmutable::now());
    }

    // ---------------------------------------------------------------- opening

    public function test_a_deposit_gets_its_khqr_at_once(): void
    {
        $deposit = $this->open();

        $this->assertSame('bakong_khqr', $deposit->payment_method);
        $this->assertSame(DepositStatus::Processing, $deposit->status);
        $this->assertSame('qr_ready', $deposit->gateway_stage);
        $this->assertTrue($deposit->qr_expires_at->between(now()->addMinutes(4), now()->addMinutes(6)));
        $this->assertSame(md5($deposit->metadata['bakong']['qr']), $deposit->metadata['bakong']['md5']);
        $this->assertStringContainsString('<svg', $this->bakong()->qrSvg($deposit));
    }

    // ---------------------------------------------------------------- paying

    public function test_an_exact_payment_credits_the_wallet_once(): void
    {
        $deposit = $this->open();
        $this->bakongReports($this->payment());

        $paid = $this->bakong()->check($deposit, true);
        $again = $this->bakong()->check($paid->fresh(), true);

        $this->assertSame(DepositStatus::Paid, $again->status);
        $this->assertSame(str_repeat('a', 64), $paid->aba_transaction_id);
        $this->assertSame('payer@aba', $paid->fresh()->metadata['bakong_payment']['from']);
        $this->assertSame(0, bccomp($this->balance(), '10.50', 4));
    }

    public function test_a_payment_that_does_not_match_goes_to_review_and_credits_nothing(): void
    {
        foreach ([
            'wrong amount' => $this->payment('10.00'),
            'other account' => $this->payment('10.50', 'someone@else'),
            'other currency' => $this->payment('10.50', 'topup@test', 'KHR'),
            'missing amount' => $this->payment(''),
        ] as $case => $payment) {
            $deposit = $this->open();
            $this->bakongReports($payment);

            $checked = $this->bakong()->check($deposit, true);

            $this->assertSame('review', $checked->gateway_stage, $case);
            $this->assertNotSame(DepositStatus::Paid, $checked->status, $case);
            $this->assertSame(0, bccomp($this->balance(), '0', 4), $case);
            $this->assertNotNull($checked->metadata['bakong_payment'] ?? null, $case.': the evidence is kept for staff');

            WalletDeposit::query()->delete();
        }
    }

    public function test_an_unpaid_qr_expires_only_after_the_grace_time(): void
    {
        $deposit = $this->open();
        $this->bakongReports(null);

        $this->travel(6)->minutes(); // past the 5 minutes, within the grace
        $this->assertSame('qr_ready', $this->bakong()->check($deposit->fresh(), true)->gateway_stage);

        $this->travel(2)->minutes();
        $expired = $this->bakong()->check($deposit->fresh(), true);
        $this->assertSame(DepositStatus::Expired, $expired->status);
        $this->assertSame('expired', $expired->gateway_stage);
    }

    public function test_a_last_second_payment_is_still_credited(): void
    {
        $deposit = $this->open();
        $this->bakongReports($this->payment());

        $this->travel(6)->minutes();

        $this->assertSame(DepositStatus::Paid, $this->bakong()->check($deposit->fresh(), true)->status);
    }

    public function test_when_bakong_cannot_be_asked_the_deposit_waits_then_goes_to_review(): void
    {
        $deposit = $this->open();
        $this->bakongIsDown();

        $this->travel(10)->minutes();
        $waiting = $this->bakong()->check($deposit->fresh(), true);
        $this->assertSame('qr_ready', $waiting->gateway_stage, 'never expired while the answer is unknown');
        $this->assertSame('HTTP 403', Cache::get(BakongPaymentService::LAST_ERROR_KEY)['message']);

        $this->travel(15)->minutes();
        $this->assertSame('review', $this->bakong()->check($deposit->fresh(), true)->gateway_stage);
    }

    public function test_checks_from_the_page_are_spaced(): void
    {
        $deposit = $this->open();
        $gateway = new class implements BakongGateway
        {
            public int $calls = 0;

            public function findByMd5(string $md5): ?BakongTransaction
            {
                $this->calls++;

                return null;
            }
        };
        $this->app->instance(BakongGateway::class, $gateway);

        $this->bakong()->check($deposit);
        $this->bakong()->check($deposit);
        $this->bakong()->check($deposit);

        $this->assertSame(1, $gateway->calls);
    }

    public function test_the_scheduled_command_credits_customers_who_closed_the_page(): void
    {
        $deposit = $this->open();
        FakeBakongGateway::simulate($deposit->metadata['bakong']['md5'], '10.50', 'USD');

        $this->artisan('bakong:check')->expectsOutputToContain('1 newly paid')->assertExitCode(0);

        $this->assertSame(DepositStatus::Paid, $deposit->fresh()->status);
        $this->assertSame(0, bccomp($this->balance(), '10.50', 4));
    }

    public function test_fake_mode_never_works_in_production(): void
    {
        $this->assertTrue(BakongPaymentService::fakeMode());

        $this->app['env'] = 'production';

        $this->assertFalse(BakongPaymentService::fakeMode());
        $this->assertInstanceOf(BakongClient::class, app(BakongGateway::class));
    }

    // ---------------------------------------------------------------- the wallet pages

    public function test_the_wallet_deposit_flow_with_a_simulated_payment(): void
    {
        $this->actingAs($this->user);

        $location = $this->post('/wallet/deposit', ['amount' => '10.50'])->assertRedirect()->headers->get('Location');
        $deposit = WalletDeposit::firstOrFail();

        $this->get($location)->assertOk()->assertSee('KHQR')->assertSee('Test mode: simulate this payment');
        $this->get('/wallet/deposit/'.$deposit->deposit_number.'/qr')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');

        // A second deposit while this QR is open leads back to it.
        $this->post('/wallet/deposit', ['amount' => '5'])->assertRedirect($location);
        $this->assertSame(1, WalletDeposit::count());

        $this->postJson('/wallet/deposit/'.$deposit->deposit_number.'/simulate')->assertOk();
        Cache::forget('bakong-check:'.$deposit->id);

        $this->getJson('/wallet/deposit/'.$deposit->deposit_number.'/status')
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.qr_url', null);
    }

    public function test_without_a_receiving_account_nobody_can_start_a_payment(): void
    {
        config(['bakong.account_id' => '']);

        $this->actingAs($this->user)->post('/wallet/deposit', ['amount' => '10'])->assertSessionHas('error');
        $this->assertSame(0, WalletDeposit::count());
    }

    // ---------------------------------------------------------------- the real API client

    public function test_the_client_reads_a_found_payment(): void
    {
        config(['bakong.token' => 'tok-123', 'bakong.api_url' => 'https://bakong.test']);
        Http::fake(['bakong.test/v1/check_transaction_by_md5' => Http::response([
            'responseCode' => 0,
            'responseMessage' => 'Getting transaction successfully.',
            'errorCode' => null,
            'data' => [
                'hash' => 'abc123hash',
                'fromAccountId' => 'payer@aba',
                'toAccountId' => 'topup@test',
                'currency' => 'USD',
                'amount' => 1.5,
                'description' => '',
                'createdDateMs' => 1765000000000,
                'acknowledgedDateMs' => 1765000001000,
            ],
        ])]);

        $payment = app(BakongClient::class)->findByMd5(str_repeat('f', 32));

        $this->assertSame('abc123hash', $payment->hash);
        $this->assertSame('1.5', $payment->amount);
        $this->assertSame('USD', $payment->currency);
        $this->assertSame(1765000001, $payment->paidAt->getTimestamp());

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer tok-123') && $r['md5'] === str_repeat('f', 32));
    }

    public function test_the_client_tells_not_paid_from_unknown(): void
    {
        config(['bakong.token' => 'tok-123', 'bakong.api_url' => 'https://bakong.test']);
        $md5 = str_repeat('f', 32);

        Http::fake(['*' => Http::sequence()
            ->push(['responseCode' => 1, 'responseMessage' => 'Transaction could not be found.', 'errorCode' => 1, 'data' => null])
            ->push(['message' => 'Forbidden'], 403)
            ->push(['responseCode' => 1, 'responseMessage' => 'Unauthorized', 'errorCode' => 6, 'data' => null])
            ->push('<html>bad gateway</html>', 502)]);

        $client = app(BakongClient::class);

        $this->assertNull($client->findByMd5($md5));

        foreach (['403', 'error 6', '502'] as $expected) {
            try {
                $client->findByMd5($md5);
                $this->fail("{$expected} must not count as an answer");
            } catch (BakongUnavailableException $e) {
                $this->assertStringContainsString($expected, $e->getMessage());
            }
        }
    }
}
