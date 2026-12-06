<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A below-cost (promotion) price is sellable only when a super admin approved it, and only while the
     * provider cost stays at or under the cost it was approved at. NULL = no approved loss.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('loss_approved_cost', 18, 4)->nullable()->after('selling_price');
        });

        // Keep promotions that are already running: a product that is below cost now, whose latest price row
        // was written by an admin (only a confirmed super-admin loss can do that) at today's cost.
        $products = DB::table('products')->whereColumn('selling_price', '<', 'provider_cost')->get(['id', 'provider_cost']);

        foreach ($products as $product) {
            $latest = DB::table('product_price_histories')
                ->where('product_id', $product->id)
                ->orderByDesc('id')
                ->first(['changed_by', 'new_price', 'new_cost']);

            if ($latest
                && $latest->changed_by !== null
                && bccomp((string) $latest->new_price, (string) $latest->new_cost, 4) < 0
                && bccomp((string) $latest->new_cost, (string) $product->provider_cost, 4) === 0) {
                DB::table('products')->where('id', $product->id)->update(['loss_approved_cost' => $product->provider_cost]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('loss_approved_cost');
        });
    }
};
