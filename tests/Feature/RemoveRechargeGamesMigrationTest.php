<?php

namespace Tests\Feature;

use App\Enums\ProviderOrderStatus;
use App\Models\ProviderOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesCatalog;
use Tests\Concerns\MakesOrders;
use Tests\TestCase;

class RemoveRechargeGamesMigrationTest extends TestCase
{
    use MakesCatalog, MakesOrders, RefreshDatabase;

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_07_000004_remove_rechargegames_provider.php'))->up();
    }

    public function test_games_and_packages_are_kept_and_only_real_g2bulk_links_survive(): void
    {
        DB::table('provider_categories')->insert(['provider' => 'g2bulk', 'provider_category_id' => 'mlbb', 'name' => 'Mobile Legends', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('provider_offers')->insert(['provider' => 'g2bulk', 'provider_category_id' => 'mlbb', 'provider_offer_id' => '86 Diamonds', 'name' => '86 Diamonds', 'provider_cost' => '1.2', 'created_at' => now(), 'updated_at' => now()]);

        $kept = $this->makeGame(['slug' => 'mlbb-game', 'provider' => 'rechargegames', 'provider_category_id' => 'mlbb']);
        $linked = $this->makeProduct($kept, attributes: ['provider' => 'rechargegames', 'provider_offer_id' => '86 Diamonds']);
        $stale = $this->makeProduct($kept, attributes: ['provider' => 'rechargegames', 'provider_offer_id' => 'topup/mobile-legends/global/Weekly Pass']);

        $old = $this->makeGame(['slug' => 'ff-game', 'provider' => 'rechargegames', 'provider_category_id' => 'free-fire/brazil', 'validation_category_id' => 'free_fire']);
        $oldProduct = $this->makeProduct($old, attributes: ['provider' => 'rechargegames', 'provider_offer_id' => 'topup/free-fire/brazil/100 Diamonds']);

        $this->migrate();

        $this->assertDatabaseHas('games', ['id' => $kept->id, 'provider' => 'g2bulk', 'provider_category_id' => 'mlbb']);
        $this->assertDatabaseHas('products', ['id' => $linked->id, 'provider' => 'g2bulk', 'provider_offer_id' => '86 Diamonds', 'is_available' => 1]);
        $this->assertDatabaseHas('products', ['id' => $stale->id, 'provider' => 'g2bulk', 'provider_offer_id' => null, 'is_available' => 0]);

        $this->assertDatabaseHas('games', ['id' => $old->id, 'provider' => 'g2bulk', 'provider_category_id' => null, 'validation_category_id' => null]);
        $this->assertDatabaseHas('products', ['id' => $oldProduct->id, 'provider' => 'g2bulk', 'provider_offer_id' => null, 'is_available' => 0]);

        $this->assertSame(0, DB::table('games')->where('provider', 'rechargegames')->count());
        $this->assertSame(0, DB::table('products')->where('provider', 'rechargegames')->count());
    }

    public function test_orders_still_open_at_rechargegames_go_to_review(): void
    {
        $this->setUpShop();
        $open = $this->processingOrder('ord-9002');
        DB::table('provider_orders')->where('id', $open->id)->update(['provider' => 'rechargegames']);

        $this->migrate();

        $open = ProviderOrder::findOrFail($open->id);
        $this->assertSame(ProviderOrderStatus::Review, $open->status);
        $this->assertNull($open->next_check_at);
        $this->assertStringContainsString('RechargeGames was removed', $open->last_error);
    }
}
