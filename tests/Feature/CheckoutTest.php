<?php

namespace Tests\Feature;

use App\Jobs\PlaceCheckoutOrderJob;
use App\Models\Order;
use App\Models\ProviderOrder;
use App\Models\User;
use App\Models\WalletDeposit;
use App\Services\Payment\DepositService;
use App\Support\Khqr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpShop();
    }

    private function checkout(array $extra = [])
    {
        return $this->post('/checkout', array_merge([
            'game' => 'pubg-mobile',
            'product_id' => $this->product->id,
            'fields' => ['player_id' => '123456789'],
        ], $extra));
    }

    private function deposit(): WalletDeposit
    {
        return WalletDeposit::query()->latest('id')->firstOrFail();
    }

    private function url(WalletDeposit $deposit, string $page = ''): string
    {
        return '/pay/'.$deposit->deposit_number.'/'.$deposit->metadata['checkout']['token'].$page;
    }

    public function test_a_visitor_without_an_account_starts_a_qr_payment_for_the_exact_price(): void
    {
        $response = $this->checkout();
        $deposit = $this->deposit();

        $response->assertRedirect($this->url($deposit));
        $this->assertSame('1.0000', (string) $deposit->amount);
        $this->assertTrue(User::findOrFail($deposit->user_id)->isGuest());
        $this->assertSame(0, Order::count(), 'no order before the payment is confirmed');

        Queue::assertPushed(PlaceCheckoutOrderJob::class);

        // The KHQR is ready at once: our account, the exact price, the deposit number as the bill number.
        $this->assertSame('qr_ready', $deposit->gateway_stage);
        $khqr = $deposit->metadata['bakong']['qr'];
        $this->assertTrue(Khqr::hasValidCrc($khqr));
        $this->assertSame('1.00', Khqr::parse($khqr)['54']);
        $this->assertStringContainsString('topup@test', $khqr);
        $this->assertStringContainsString($deposit->deposit_number, $khqr);

        $this->get($this->url($deposit))->assertOk()->assertSee('123456789')->assertSee('KHQR');
        $this->get($this->url($deposit, '/qr'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_a_scanned_and_paid_khqr_places_the_order(): void
    {
        $this->checkout();
        $deposit = $this->deposit();

        $this->postJson($this->url($deposit, '/simulate'))->assertOk();
        Cache::forget('bakong-check:'.$deposit->id); // the check spacing would otherwise wait 3 seconds

        $json = $this->getJson($this->url($deposit, '/status'))->assertOk()->json('data');

        $this->assertSame('paid', $json['status']);
        $this->assertNotNull($json['order']);
        $this->assertSame(1, Order::count());
        $this->assertStringStartsWith('fake', (string) $this->deposit()->aba_transaction_id);
    }

    public function test_the_order_is_placed_by_the_background_job_when_the_page_was_closed(): void
    {
        $this->checkout();
        $deposit = $this->deposit();

        $this->postJson($this->url($deposit, '/simulate'))->assertOk();
        Cache::forget('bakong-check:'.$deposit->id);

        (new PlaceCheckoutOrderJob($deposit->id))->handle(app(\App\Services\Checkout\CheckoutService::class), app(\App\Services\Payment\BakongPaymentService::class));

        $this->assertSame('paid', $this->deposit()->status->value);
        $this->assertSame(1, Order::count());
    }

    public function test_a_payment_waiting_for_staff_never_uses_up_the_attempts_counter(): void
    {
        $this->checkout();
        $deposit = $this->deposit();
        $deposit->forceFill(['gateway_stage' => DepositService::STAGE_REVIEW])->save();

        $attempts = 0;
        $seconds = 0;

        // The jobs table holds at most 255 attempts. The job watches for 60 minutes.
        while ($seconds < 3600) {
            $attempts++;
            $job = (new PlaceCheckoutOrderJob($deposit->id))->withFakeQueueInteractions();
            $job->job->attempts = $attempts;
            $job->handle(app(\App\Services\Checkout\CheckoutService::class), app(\App\Services\Payment\BakongPaymentService::class));
            $job->assertReleased();
            $seconds += $job->job->releaseDelay;
        }

        $this->assertLessThan(255, $attempts);
    }

    public function test_a_technical_error_after_payment_is_reported_to_staff(): void
    {
        $this->checkout();
        $deposit = $this->deposit();
        app(DepositService::class)->markPaid($deposit->id, 'ABA-TEST-3');

        $this->mock(\App\Services\TopUp\OrderService::class)->shouldReceive('create')->andThrow(new \RuntimeException('broken'));
        $checkout = app(\App\Services\Checkout\CheckoutService::class);

        $checkout->placeOrder($deposit->id);
        $this->assertTrue($checkout->waitingForOrder($this->deposit()), 'still tried again in the first minutes');

        $this->travel(11)->minutes();
        $checkout->placeOrder($deposit->id);
        $this->assertStringContainsString('technical error', $this->deposit()->metadata['checkout']['error']);
        $this->assertFalse($checkout->waitingForOrder($this->deposit()));
    }

    public function test_staff_hear_about_a_stuck_order_once_even_if_the_cache_is_cleared(): void
    {
        $this->staff('admin');
        $po = $this->reviewOrder();
        \Illuminate\Support\Facades\Notification::fake();

        $this->artisan('ops:alert')->expectsOutputToContain('about 1 order')->assertSuccessful();

        $alert = new \App\Notifications\OrderNeedsReviewNotification('x', $po->id);
        \Illuminate\Notifications\DatabaseNotification::query()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => $alert::class,
            'notifiable_type' => User::class,
            'notifiable_id' => 1,
            'data' => $alert->toArray($alert),
        ]);

        Cache::flush();
        $this->artisan('ops:alert')->expectsOutputToContain('about 0 order')->assertSuccessful();
    }

    public function test_payment_simulation_is_refused_outside_fake_mode(): void
    {
        $this->checkout();
        $deposit = $this->deposit();

        config(['bakong.fake' => false]);

        $this->postJson($this->url($deposit, '/simulate'))->assertNotFound();
    }

    public function test_a_wrong_token_finds_nothing(): void
    {
        $this->checkout();
        $deposit = $this->deposit();

        $this->get('/pay/'.$deposit->deposit_number.'/'.str_repeat('a', 40))->assertNotFound();
        $this->getJson('/pay/'.$deposit->deposit_number.'/'.str_repeat('a', 40).'/status')->assertNotFound();
    }

    public function test_the_order_starts_once_the_payment_is_confirmed(): void
    {
        $this->checkout();
        $deposit = $this->deposit();

        $first = $this->getJson($this->url($deposit, '/status'))->assertOk()->json('data');
        $this->assertNull($first['order']);

        app(DepositService::class)->markPaid($deposit->id, 'ABA-TEST-1');

        $paid = $this->getJson($this->url($deposit, '/status'))->assertOk()->json('data');
        $this->assertSame('paid', $paid['status']);
        $this->assertNotNull($paid['order']);

        $this->getJson($this->url($deposit, '/status'))->assertOk();

        $this->assertSame(1, Order::count());
        $this->assertSame(1, ProviderOrder::count());
        $this->assertSame($deposit->user_id, Order::firstOrFail()->user_id);
    }

    public function test_a_price_rise_after_payment_is_reported_and_nothing_is_ordered(): void
    {
        $this->checkout();
        $deposit = $this->deposit();

        \App\Models\Product::query()->whereKey($this->product->id)->update(['selling_price' => '2.0000']);
        app(DepositService::class)->markPaid($deposit->id, 'ABA-TEST-2');

        $json = $this->getJson($this->url($deposit, '/status'))->assertOk()->json('data');

        $this->assertTrue($json['problem']);
        $this->assertSame(0, Order::count());
        $this->assertNotEmpty($this->deposit()->metadata['checkout']['error']);
    }

    public function test_a_changed_price_is_refused_before_any_payment_starts(): void
    {
        $this->checkout(['expected_price' => '9.99'])->assertSessionHas('error');

        $this->assertSame(0, WalletDeposit::count());
    }

    public function test_below_cost_is_refused_unless_it_is_an_approved_promotion(): void
    {
        $pricing = app(\App\Services\Pricing\PricingService::class);
        $cost = (string) $this->product->provider_cost;
        $below = \App\Support\Money::sub($cost, '0.10');

        // Pushed below cost by a provider cost sync: not approved, so refused.
        $pricing->update($this->product->fresh(), null, \App\Enums\MarkupType::FixedPrice, $cost, null, 'At cost');
        $pricing->syncCost($this->product->fresh(), \App\Support\Money::add($cost, '0.10'));
        $this->checkout()->assertSessionHas('error');
        $this->assertSame(0, WalletDeposit::count());

        // Approved by a super admin as a promotion: payment starts.
        $super = User::factory()->superAdmin()->create();
        $pricing->update($this->product->fresh(), $cost, \App\Enums\MarkupType::FixedPrice, $below, $super, 'Promo', true);
        $this->checkout()->assertSessionMissing('error');
        $this->assertSame(1, WalletDeposit::count());
    }

    public function test_a_signed_in_customer_pays_into_their_own_account(): void
    {
        $this->actingAs($this->customer);
        $this->checkout();

        $this->assertSame($this->customer->id, $this->deposit()->user_id);
    }

    public function test_one_address_cannot_open_many_payments(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->checkout()->assertSessionMissing('error');
        }

        $this->checkout()->assertSessionHas('error');
        $this->assertSame(3, WalletDeposit::count());
    }

    public function test_guest_accounts_never_get_e_mail(): void
    {
        $guest = new User(['email' => 'abc@'.User::GUEST_DOMAIN]);

        $this->assertNull($guest->routeNotificationFor('mail'));
        $this->assertSame($this->customer->email, $this->customer->routeNotificationFor('mail'));
    }

    public function test_the_top_up_page_offers_qr_payment_to_visitors(): void
    {
        $this->get('/games/pubg-mobile/top-up')
            ->assertOk()
            ->assertSee('Pay with QR')
            ->assertSee(route('checkout.store'), false)
            ->assertDontSee('to place an order.');
    }
}
