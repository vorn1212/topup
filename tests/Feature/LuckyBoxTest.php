<?php

namespace Tests\Feature;

use App\Exceptions\OrderRejectedException;
use App\Models\LuckyBox;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProviderOrder;
use App\Models\PromoCode;
use App\Models\WalletDeposit;
use App\Services\Payment\DepositService;
use App\Services\TopUp\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

/** The shop's normal package costs 0.80. A second, big package costs 4.00. */
class LuckyBoxTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    private Product $jackpot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpShop();
        $this->jackpot = $this->makeProduct($this->product->game, '4.00', attributes: ['name' => '600 UC', 'provider_offer_id' => 'offer_600uc']);
    }

    /** @param array<int,int> $prizes product id => weight */
    private function box(array $prizes = [], string $price = '1.50', array $attributes = []): LuckyBox
    {
        $box = LuckyBox::create($attributes + ['game_id' => $this->product->game_id, 'name' => 'Lucky UC', 'price' => $price, 'is_active' => true]);

        foreach ($prizes ?: [$this->product->id => 9, $this->jackpot->id => 1] as $productId => $weight) {
            $box->prizes()->create(['product_id' => $productId, 'weight' => $weight]);
        }

        return $box;
    }

    private function buy(LuckyBox $box, ?string $promo = null): Order
    {
        return app(OrderService::class)->create(
            $this->customer, 'pubg-mobile', 0, ['player_id' => '123456789'],
            promoCode: $promo, luckyBoxId: $box->id,
        );
    }

    public function test_a_wallet_purchase_charges_the_box_price_and_delivers_the_drawn_package(): void
    {
        // Average cost 0.80 * 0.9 + 4.00 * 0.1 = 1.12, below the price of 1.50.
        $box = $this->box();
        $order = $this->buy($box)->fresh();

        $this->assertSame('1.5000', $order->selling_price);
        $this->assertSame('18.5000', $this->customerBalance());
        $this->assertSame($box->id, $order->lucky_box_id);
        $this->assertSame('Lucky UC', $order->lucky_box_name);
        $this->assertContains($order->product_id, [$this->product->id, $this->jackpot->id]);

        $won = Product::findOrFail($order->product_id);
        $this->assertSame($won->name, $order->product_name);
        $this->assertSame((string) $won->provider_cost, (string) $order->provider_cost);
        $this->assertSame($won->provider_offer_id, ProviderOrder::where('order_id', $order->id)->value('offer_id'));

        $this->actingAs($this->customer)->get(route('orders.show', $order->order_number))
            ->assertOk()->assertSee('Lucky UC')->assertSee($won->name);
        $this->actingAs($this->staff('admin'))->get(route('admin.orders.show', $order))->assertOk()->assertSee('Lucky UC');
    }

    public function test_only_packages_on_sale_can_be_won_and_the_chances_follow_them(): void
    {
        $box = $this->box([$this->product->id => 1, $this->jackpot->id => 1000], '5.00');
        $this->jackpot->forceFill(['is_available' => false])->save();
        // With only the small prize left the box could sell much cheaper; the test just needs money for 15 boxes.
        $box->update(['price' => '1.00']);

        for ($i = 0; $i < 15; $i++) {
            $this->assertSame($this->product->id, $this->buy($box)->product_id);
        }

        $chances = $box->fresh()->load('prizes.product')->chances();
        $this->assertCount(1, $chances);
        $this->assertSame('100', $chances[0]['percent']);
    }

    public function test_the_draw_follows_the_weights(): void
    {
        $box = $this->box([$this->product->id => 3, $this->jackpot->id => 1], '5.00')->load('prizes.product');
        $wins = [$this->product->id => 0, $this->jackpot->id => 0];

        for ($i = 0; $i < 2000; $i++) {
            $wins[$box->draw()->id]++;
        }

        // Expected 1500 : 500. Far outside chance for a fair draw: below 1350 or above 1650.
        $this->assertGreaterThan(1350, $wins[$this->product->id]);
        $this->assertLessThan(1650, $wins[$this->product->id]);
        $this->assertSame(['75', '25'], array_column($box->chances(), 'percent'));
    }

    public function test_a_box_that_loses_money_on_average_is_not_sold(): void
    {
        // Average cost (0.80 + 4.00) / 2 = 2.40, above the price.
        $box = $this->box([$this->product->id => 1, $this->jackpot->id => 1], '2.00');

        try {
            $this->buy($box);
            $this->fail('A losing box must not be sold.');
        } catch (OrderRejectedException $e) {
            $this->assertSame('This lucky box is not available right now.', $e->getMessage());
        }

        $this->assertSame(0, Order::count());
        $this->assertSame('20.0000', $this->customerBalance());
        $this->get(route('games.topup', 'pubg-mobile'))->assertOk()->assertDontSee('Lucky UC');
    }

    public function test_switched_off_and_other_games_boxes_are_refused(): void
    {
        $off = $this->box(attributes: ['is_active' => false]);
        $other = $this->makeGame(['slug' => 'free-fire', 'provider_category_id' => 'cat_ff']);
        $foreign = LuckyBox::create(['game_id' => $other->id, 'name' => 'FF box', 'price' => '1.00', 'is_active' => true]);

        foreach ([$off, $foreign] as $box) {
            try {
                $this->buy($box);
                $this->fail('Expected a refusal.');
            } catch (OrderRejectedException) {
            }
        }

        $this->assertSame(0, Order::count());
    }

    public function test_promo_codes_do_not_work_with_lucky_boxes(): void
    {
        PromoCode::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => '10', 'is_active' => true, 'game_id' => $this->product->game_id]);

        $this->expectExceptionMessage('Promo codes do not work with lucky boxes.');
        $this->buy($this->box(), 'SAVE10');
    }

    public function test_the_order_form_buys_a_box_with_the_wallet(): void
    {
        $box = $this->box();

        $this->actingAs($this->customer)->post(route('orders.store'), [
            'game' => 'pubg-mobile', 'lucky_box_id' => $box->id, 'fields' => ['player_id' => '123456789'],
            'expected_price' => '1.5000', 'promo_code' => 'IGNORED',
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertSame($box->id, Order::firstOrFail()->lucky_box_id);
    }

    public function test_a_visitor_pays_the_box_by_qr_and_sees_the_prize(): void
    {
        $box = $this->box();

        $this->post('/checkout', [
            'game' => 'pubg-mobile', 'lucky_box_id' => $box->id, 'fields' => ['player_id' => '123456789'], 'expected_price' => '1.5000',
        ])->assertRedirect();

        $deposit = WalletDeposit::query()->latest('id')->firstOrFail();
        $this->assertSame('1.5000', (string) $deposit->amount);
        $this->assertSame($box->id, $deposit->metadata['checkout']['lucky_box_id']);
        $this->assertNull($deposit->metadata['checkout']['product_id']);
        $this->assertSame(0, Order::count(), 'nothing is drawn before payment');

        $url = '/pay/'.$deposit->deposit_number.'/'.$deposit->metadata['checkout']['token'];
        $this->get($url)->assertOk()->assertSee('Lucky UC');

        app(DepositService::class)->markPaid($deposit->id, 'ABA-LUCKY-1');
        Cache::forget('bakong-check:'.$deposit->id);
        $data = $this->getJson($url.'/status')->assertOk()->json('data');

        $order = Order::firstOrFail();
        $this->assertSame($box->id, $order->lucky_box_id);
        $this->assertSame($order->product_name, $data['order']['prize']);
    }

    public function test_the_top_up_page_shows_the_box_and_its_prizes_without_chances(): void
    {
        $this->box();

        $this->get(route('games.topup', 'pubg-mobile'))->assertOk()
            ->assertSee('Lucky UC')->assertSee('$1.50')->assertSee('600 UC')
            ->assertDontSee('90%')->assertDontSee('10%');
    }

    public function test_the_game_page_shows_the_box_and_opens_it_on_the_top_up_page(): void
    {
        $box = $this->box();
        $link = route('games.topup', ['pubg-mobile', 'box' => $box->id]);

        $this->get(route('games.show', 'pubg-mobile'))->assertOk()->assertSee('Lucky UC')->assertSee($link, false);
        $this->get($link)->assertOk()->assertSee("selected: 'L".$box->id."'", false);

        $box->update(['is_active' => false]);
        $this->get(route('games.show', 'pubg-mobile'))->assertOk()->assertDontSee('Lucky UC');
    }

    public function test_admins_set_up_boxes_per_game(): void
    {
        $admin = $this->staff('admin');
        $game = $this->product->game_id;
        $data = ['name' => 'Mega box', 'price' => '1.50', 'is_active' => '1', 'weights' => [$this->product->id => 9, $this->jackpot->id => 1]];

        $this->actingAs($admin)->get(route('admin.lucky-boxes.create'))->assertOk()->assertSee('Choose a game');
        $this->actingAs($admin)->get(route('admin.lucky-boxes.create', ['game' => $game]))->assertOk()->assertSee('600 UC');

        // Losing money on average, no prize, or a package of another game: refused.
        $this->actingAs($admin)->post(route('admin.lucky-boxes.store'), ['game_id' => $game, 'price' => '1.00'] + $data)->assertSessionHasErrors('price');
        $this->actingAs($admin)->post(route('admin.lucky-boxes.store'), ['game_id' => $game, 'weights' => [$this->product->id => 0]] + $data)->assertSessionHasErrors('weights');
        $foreign = $this->makeProduct();
        $this->actingAs($admin)->post(route('admin.lucky-boxes.store'), ['game_id' => $game, 'weights' => [$foreign->id => 1]] + $data)->assertSessionHasErrors('weights');

        $this->actingAs($admin)->post(route('admin.lucky-boxes.store'), ['game_id' => $game] + $data)->assertSessionHasNoErrors();
        $box = LuckyBox::firstOrFail();
        $this->assertSame([$this->product->id => 9, $this->jackpot->id => 1], $box->prizes()->pluck('weight', 'product_id')->all());

        $this->actingAs($admin)->get(route('admin.lucky-boxes.index'))->assertOk()->assertSee('Mega box')->assertSee('$0.38');
        $this->actingAs($admin)->get(route('admin.lucky-boxes.edit', $box))->assertOk();

        // Editing changes the prizes; the game stays.
        $this->actingAs($admin)->patch(route('admin.lucky-boxes.update', $box), ['weights' => [$this->product->id => 1]] + $data)->assertSessionHasNoErrors();
        $this->assertSame([$this->product->id => 1], $box->prizes()->pluck('weight', 'product_id')->all());

        $this->actingAs($admin)->patch(route('admin.lucky-boxes.toggle', $box));
        $this->assertFalse($box->fresh()->is_active);

        $support = $this->staff('support');
        $this->actingAs($support)->get(route('admin.lucky-boxes.index'))->assertForbidden();
        $this->actingAs($support)->delete(route('admin.lucky-boxes.destroy', $box))->assertForbidden();

        $this->actingAs($admin)->delete(route('admin.lucky-boxes.destroy', $box));
        $this->assertSame(0, LuckyBox::count());
    }

    public function test_a_sold_box_can_be_deleted_and_the_order_keeps_its_name(): void
    {
        $box = $this->box();
        $order = $this->buy($box);
        $box->delete();

        $order->refresh();
        $this->assertNull($order->lucky_box_id);
        $this->assertSame('Lucky UC', $order->lucky_box_name);
    }
}
