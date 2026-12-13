<?php

namespace Tests\Feature;

use App\Exceptions\OrderRejectedException;
use App\Exceptions\PriceChangedException;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\WalletDeposit;
use App\Services\Checkout\CheckoutService;
use App\Services\Pricing\PromoCodeService;
use App\Services\TopUp\OrderService;
use App\Services\TopUp\PlayerFields;
use App\Services\TopUp\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The shop's package costs 0.80 and sells for 1.00, so a discount can be at most 0.20. */
class PromoCodeTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpShop();
    }

    private function promo(array $attributes = []): PromoCode
    {
        return PromoCode::create($attributes + ['code' => 'SAVE10', 'type' => 'percent', 'value' => '10', 'is_active' => true, 'game_id' => $this->product->game_id]);
    }

    private function order(?string $code = 'SAVE10', ?string $expected = null, string $player = '123456789'): Order
    {
        return app(OrderService::class)->create(
            $this->customer, 'pubg-mobile', $this->product->id, ['player_id' => $player],
            expectedPrice: $expected, promoCode: $code,
        );
    }

    private function refused(callable $action, string $message): void
    {
        $orders = Order::count();
        $balance = $this->customerBalance();

        try {
            $action();
            $this->fail('Expected: '.$message);
        } catch (OrderRejectedException $e) {
            $this->assertSame($message, $e->getMessage());
        }

        $this->assertSame($orders, Order::count());
        $this->assertSame($balance, $this->customerBalance());
    }

    private function checkout(array $extra = [])
    {
        return $this->post('/checkout', $extra + [
            'game' => 'pubg-mobile', 'product_id' => $this->product->id,
            'fields' => ['player_id' => '123456789'], 'promo_code' => 'SAVE10',
        ]);
    }

    public function test_a_wallet_order_pays_the_discounted_price_and_records_the_code(): void
    {
        $promo = $this->promo();
        $order = $this->order(' save10 ', '0.9000')->fresh();

        $this->assertSame('0.9000', $order->selling_price);
        $this->assertSame('0.1000', $order->discount_amount);
        $this->assertSame('0.1000', $order->profit);
        $this->assertSame('SAVE10', $order->promo_code);
        $this->assertSame($promo->id, $order->promo_code_id);
        $this->assertSame('19.1000', $this->customerBalance());

        $this->actingAs($this->customer)->get(route('orders.show', $order->order_number))->assertOk()->assertSee('SAVE10');
        $this->actingAs($this->staff('admin'))->get(route('admin.orders.show', $order))->assertOk()->assertSee('SAVE10');
    }

    public function test_the_order_form_sends_the_code_through(): void
    {
        $this->promo();

        $this->actingAs($this->customer)->post(route('orders.store'), [
            'game' => 'pubg-mobile', 'product_id' => $this->product->id, 'fields' => ['player_id' => '123456789'],
            'expected_price' => '0.9000', 'promo_code' => 'SAVE10',
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertSame('0.9000', Order::firstOrFail()->selling_price);
    }

    public function test_the_full_price_shown_is_not_charged_as_a_different_price(): void
    {
        $this->promo();
        $this->expectException(PriceChangedException::class);
        $this->order('SAVE10', '1.0000');
    }

    public function test_a_refund_returns_only_what_was_paid_and_gives_the_use_back(): void
    {
        $this->promo(['max_uses' => 1, 'max_uses_per_user' => 1]);
        $order = $this->order();
        $this->refused(fn () => $this->order(), 'This promo code has been fully used.');

        app(RefundService::class)->failAndRefund($order, 'test');
        $this->assertSame('20.0000', $this->customerBalance());
        $this->assertSame('0.9000', $this->order()->selling_price);
    }

    public function test_a_discount_never_goes_below_cost_or_to_zero(): void
    {
        $promos = app(PromoCodeService::class);

        $this->assertSame('0.8000', $promos->quote($this->promo(['value' => '90']), $this->product)['price']);
        $this->assertSame('0.8000', $promos->quote($this->promo(['code' => 'FIVE', 'type' => 'fixed', 'value' => '5']), $this->product)['price']);
        $this->assertSame('0.8500', $promos->quote($this->promo(['code' => 'CENTS', 'type' => 'fixed', 'value' => '0.15']), $this->product)['price']);

        $free = $this->makeProduct($this->product->game, '0.00', value: '1.00');
        $this->assertSame('0.0100', $promos->quote($this->promo(['code' => 'ALL', 'value' => '100']), $free)['price']);

        $noProfit = $this->makeProduct($this->product->game, '1.00', value: '0.00');
        $this->assertNull($promos->quote($this->promo(['code' => 'NONE']), $noProfit));
    }

    public function test_codes_that_may_not_be_used_are_refused(): void
    {
        $this->refused(fn () => $this->order('NOPE'), 'This promo code is not valid.');

        $cases = [
            [['is_active' => false], 'This promo code is not valid.'],
            [['starts_at' => now()->addHour()], 'This promo code is not valid.'],
            [['expires_at' => now()->subMinute()], 'This promo code has expired.'],
            [['min_price' => '5'], 'This promo code does not work with this package.'],
            [['game_id' => $this->makeGame()->id], 'This promo code does not work with this package.'],
            [['game_id' => null], 'This promo code does not work with this package.'],
        ];

        foreach ($cases as $i => [$attributes, $message]) {
            $this->promo($attributes + ['code' => "CASE{$i}"]);
            $this->refused(fn () => $this->order("CASE{$i}"), $message);
        }
    }

    public function test_the_limit_per_customer_checks_the_account_and_the_in_game_id(): void
    {
        $this->promo(['max_uses_per_user' => 1]);
        $order = $this->order();
        $this->assertSame('123456789', $order->fresh()->promo_player);

        // Same account, another in-game ID.
        $this->refused(fn () => $this->order(player: '987654321'), 'You have already used this promo code.');

        // Another account or a visitor, same in-game ID, however it is typed.
        $promos = app(PromoCodeService::class);
        $used = 'This promo code was already used for this in-game ID.';
        $this->refused(fn () => $promos->usable('SAVE10', User::factory()->create(), '123456789'), $used);
        $this->checkout()->assertSessionHas('error', $used);
        $this->checkout(['fields' => ['player_id' => '0123456789']])->assertSessionHas('error', $used);
        $this->assertSame(0, WalletDeposit::count());

        $this->assertSame('SAVE10', $promos->usable('SAVE10', User::factory()->create(), '555555')->code);
        $this->refused(fn () => $promos->usable('SAVE10', null, null), 'Please enter your in-game ID first, then apply the code.');
    }

    public function test_a_visitor_uses_a_limited_code_once_per_in_game_id_without_an_account(): void
    {
        $this->promo(['max_uses_per_user' => 1]);
        $this->checkout()->assertSessionMissing('error');

        // Paying is still possible: the code is held for this ID, and free for others.
        $this->checkout()->assertSessionHas('error', 'A payment with this promo code is already open for this in-game ID. Finish it, or wait a few minutes and try again.');
        $this->checkout(['fields' => ['player_id' => '987654321']])->assertSessionMissing('error');
        $this->assertSame(2, WalletDeposit::count());

        $deposit = WalletDeposit::query()->oldest('id')->firstOrFail();
        $url = '/pay/'.$deposit->deposit_number.'/'.$deposit->metadata['checkout']['token'];
        $this->postJson($url.'/simulate')->assertOk();
        Cache::forget('bakong-check:'.$deposit->id);
        $this->getJson($url.'/status')->assertOk();

        $this->assertSame('123456789', Order::sole()->promo_player);
        $this->checkout()->assertSessionHas('error', 'This promo code was already used for this in-game ID.');
    }

    public function test_the_player_id_has_one_spelling_and_ignores_the_server(): void
    {
        $this->assertSame('123', PlayerFields::identity(['server_id' => '9', 'player_id' => ' 0123 ']));
        $this->assertSame(PlayerFields::identity(['player_id' => '@MrVorn']), PlayerFields::identity(['player_id' => 'mrvorn']));
        $this->assertSame('80012', PlayerFields::identity(['uid' => '80012', 'server' => 'Asia']));
        $this->assertNull(PlayerFields::identity(['server_id' => '9']));
        $this->assertNull(PlayerFields::identity(['player_id' => ['x']]));
    }

    public function test_a_paid_qr_keeps_its_discount_even_if_the_code_ends_first(): void
    {
        $promo = $this->promo();
        $this->checkout(['expected_price' => '0.9000'])->assertSessionMissing('error');

        $deposit = WalletDeposit::firstOrFail();
        $this->assertSame('0.9000', $deposit->amount);
        $url = '/pay/'.$deposit->deposit_number.'/'.$deposit->metadata['checkout']['token'];
        $this->get($url)->assertOk()->assertSee('SAVE10');

        $promo->delete();
        $this->postJson($url.'/simulate')->assertOk();
        Cache::forget('bakong-check:'.$deposit->id);
        $this->getJson($url.'/status')->assertOk();
        app(CheckoutService::class)->placeOrder($deposit->id); // again: still one order

        $order = Order::sole();
        $this->assertSame('0.9000', $order->selling_price);
        $this->assertSame('SAVE10', $order->promo_code);
        $this->assertNull($order->promo_code_id);
    }

    public function test_an_open_qr_payment_holds_the_last_use_until_it_expires(): void
    {
        $this->promo(['max_uses' => 1]);
        $this->checkout();
        $this->refused(fn () => $this->order(), 'This promo code has been fully used.');

        WalletDeposit::query()->update(['status' => 'expired']);
        $this->assertSame('0.9000', $this->order()->selling_price);
    }

    public function test_the_apply_button_previews_the_price_of_each_package(): void
    {
        $this->promo(['min_price' => '0.50', 'max_uses_per_user' => 1]);
        $small = $this->makeProduct($this->product->game, '0.10', value: '0.10');

        $this->postJson(route('games.promo-code', 'pubg-mobile'), ['code' => 'save10'])
            ->assertStatus(422)->assertJsonPath('message', 'Please enter your in-game ID first, then apply the code.');

        $this->postJson(route('games.promo-code', 'pubg-mobile'), ['code' => 'save10', 'fields' => ['player_id' => '123456789']])
            ->assertOk()
            ->assertJsonPath('code', 'SAVE10')
            ->assertJsonPath('prices.p'.$this->product->id.'.raw', '0.9000')
            ->assertJsonPath('prices.p'.$this->product->id.'.price', '$0.90')
            ->assertJsonMissingPath('prices.p'.$small->id);

        foreach (['NOPE', null, ['x']] as $bad) {
            $this->postJson(route('games.promo-code', 'pubg-mobile'), ['code' => $bad])
                ->assertStatus(422)->assertJsonPath('message', 'This promo code is not valid.');
        }
    }

    public function test_admins_manage_codes_and_support_cannot(): void
    {
        $admin = $this->staff('admin');
        $data = ['code' => 'new-year', 'type' => 'fixed', 'value' => '0.50', 'max_uses' => '', 'is_active' => '1', 'game_id' => $this->product->game_id];

        $this->actingAs($admin)->post(route('admin.promo-codes.store'), ['game_id' => ''] + $data)->assertSessionHasErrors('game_id');

        $this->actingAs($admin)->post(route('admin.promo-codes.store'), $data)->assertSessionHasNoErrors();
        $promo = PromoCode::sole();
        $this->assertSame('NEW-YEAR', $promo->code);

        $this->actingAs($admin)->post(route('admin.promo-codes.store'), $data)->assertSessionHasErrors('code');
        $this->actingAs($admin)->post(route('admin.promo-codes.store'), ['code' => 'BIG', 'type' => 'percent', 'value' => '101'])->assertSessionHasErrors('value');
        $this->actingAs($admin)->post(route('admin.promo-codes.store'), ['code' => 'NEG', 'type' => 'fixed', 'value' => '-1'])->assertSessionHasErrors('value');

        $this->actingAs($admin)->get(route('admin.promo-codes.index'))->assertOk()->assertSee('NEW-YEAR')->assertSee('$0.50');
        $this->actingAs($admin)->get(route('admin.promo-codes.edit', $promo))->assertOk();
        $this->actingAs($admin)->patch(route('admin.promo-codes.update', $promo), ['value' => '0.75'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('0.7500', $promo->fresh()->value);
        $this->actingAs($admin)->patch(route('admin.promo-codes.toggle', $promo));
        $this->assertFalse($promo->fresh()->is_active);

        $support = $this->staff('support');
        $this->actingAs($support)->get(route('admin.promo-codes.index'))->assertForbidden();
        $this->actingAs($support)->delete(route('admin.promo-codes.destroy', $promo))->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.promo-codes.destroy', $promo));
        $this->assertSame(0, PromoCode::count());
    }
}
