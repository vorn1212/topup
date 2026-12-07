<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpShop();
    }

    public function test_admins_see_sales_charts_recent_orders_and_quick_actions(): void
    {
        $order = Order::findOrFail($this->placeOrder()->order_id);

        $this->actingAs($this->staff('admin'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total sales')
            ->assertSee('Total profit')
            ->assertSee('Sales overview')
            ->assertSee('Orders by game')
            ->assertSee($order->order_number)
            ->assertSee('Quick actions')
            ->assertSee(route('admin.games.create'), false)
            ->assertDontSee('arrives in Phase 9');
    }

    public function test_support_staff_see_orders_but_no_money_figures(): void
    {
        $order = Order::findOrFail($this->placeOrder()->order_id);

        $this->actingAs($this->staff('support'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertDontSee('Total sales')
            ->assertDontSee('Total profit')
            ->assertDontSee('Customer wallets')
            ->assertDontSee(route('admin.games.create'), false);
    }

    public function test_the_dashboard_works_with_no_orders_at_all(): void
    {
        $this->actingAs($this->staff('admin'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No orders yet.');
    }
}
