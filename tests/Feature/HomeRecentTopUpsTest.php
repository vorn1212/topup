<?php

namespace Tests\Feature;

use App\Http\Controllers\Site\HomeController;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

class HomeRecentTopUpsTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    public function test_names_are_masked(): void
    {
        $this->assertSame('so****', HomeController::mask('Sokha Chan'));
        $this->assertSame('**', substr(HomeController::mask('  '), 0, 2));
    }

    public function test_a_completed_order_shows_only_a_masked_name_game_and_package(): void
    {
        $this->setUpShop();
        $this->customer->forceFill(['name' => 'Dara Keo'])->save();
        $order = Order::findOrFail($this->placeOrder()->order_id);
        $order->forceFill(['status' => 'completed', 'completed_at' => now()])->save();

        $this->get('/')
            ->assertOk()
            ->assertSee('Recent top-ups')
            ->assertSee('da****')
            ->assertSee($order->product_name)
            ->assertDontSee('Dara Keo')
            ->assertDontSee($this->customer->email)
            ->assertDontSee($order->order_number)
            ->assertDontSee('123456789');
    }

    public function test_unfinished_orders_are_not_listed(): void
    {
        $this->setUpShop();
        $this->customer->forceFill(['name' => 'Vuthy'])->save();
        $this->placeOrder();

        $this->get('/')->assertOk()->assertDontSee('vu****')->assertSee('The latest top-ups will show here.');
    }
}
