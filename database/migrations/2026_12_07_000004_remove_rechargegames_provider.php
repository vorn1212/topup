<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * RechargeGames is removed: G2Bulk is the only supplier.
 *
 *  - Games and packages are KEPT (names, pictures, prices, markups).
 *  - A game whose code is a real G2Bulk game keeps its link; any other game is unlinked.
 *  - A package keeps its link only when its offer exists in that G2Bulk game; otherwise it is
 *    hidden from sale until it is linked again in Admin > Provider.
 *  - Orders still open at RechargeGames go to "Needs attention", where staff check them by hand.
 */
return new class extends Migration
{
    private const OLD = 'rechargegames';

    private const NEW = 'g2bulk';

    public function up(): void
    {
        foreach (['games', 'products', 'provider_categories', 'provider_offers', 'provider_orders'] as $table) {
            DB::statement("ALTER TABLE {$table} ALTER COLUMN provider SET DEFAULT '".self::NEW."'");
        }

        $g2bulkGames = DB::table('provider_categories')->where('provider', self::NEW)->pluck('provider_category_id')->all();

        DB::table('games')->where('provider', self::OLD)
            ->whereIn('provider_category_id', $g2bulkGames === [] ? [''] : $g2bulkGames)
            ->update(['provider' => self::NEW]);

        DB::table('games')->where('provider', self::OLD)->update([
            'provider' => self::NEW,
            'provider_category_id' => null,
            'validation_category_id' => null,
        ]);

        DB::table('products')->where('provider', self::OLD)->orderBy('id')->each(function ($product) {
            $category = DB::table('games')->where('id', $product->game_id)->value('provider_category_id');

            $offerExists = filled($category) && filled($product->provider_offer_id) && DB::table('provider_offers')
                ->where('provider', self::NEW)
                ->where('provider_category_id', $category)
                ->where('provider_offer_id', $product->provider_offer_id)
                ->exists();

            DB::table('products')->where('id', $product->id)->update($offerExists
                ? ['provider' => self::NEW]
                : ['provider' => self::NEW, 'provider_offer_id' => null, 'is_available' => false]);
        });

        // The old supplier's cached catalogue means nothing now.
        DB::table('provider_offers')->where('provider', self::OLD)->delete();
        DB::table('provider_categories')->where('provider', self::OLD)->delete();

        // Orders still open at RechargeGames can no longer be tracked automatically.
        DB::table('provider_orders')
            ->where('provider', self::OLD)
            ->whereIn('status', ['queued', 'submitting', 'unknown', 'processing'])
            ->update([
                'status' => 'review',
                'next_check_at' => null,
                'last_error' => 'RechargeGames was removed from the shop. Check this order in your RechargeGames account, then mark it completed or refund it.',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Intentionally empty: RechargeGames is gone from the code.
    }
};
