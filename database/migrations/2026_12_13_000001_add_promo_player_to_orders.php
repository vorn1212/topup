<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The in-game ID a promo code was used for, so the limit per customer also works without an account. */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('promo_player', 100)->nullable()->after('promo_code');
            $table->index(['promo_code_id', 'promo_player']);
        });

        // Codes used before this change count too. Same rule as PlayerFields::identity() had on this day.
        DB::table('orders')->whereNotNull('promo_code_id')->select(['id', 'player_fields'])->chunkById(500, function ($orders) {
            foreach ($orders as $order) {
                $fields = (array) json_decode($order->player_fields, true);
                $value = $fields['player_id'] ?? $fields['user_id'] ?? $fields['uid'] ?? null;

                if (is_scalar($value)) {
                    $value = mb_strtolower(ltrim((string) preg_replace('/\s+/u', '', (string) $value), '@'));
                    $value = ctype_digit($value) ? (ltrim($value, '0') ?: '0') : $value;
                    DB::table('orders')->where('id', $order->id)->update(['promo_player' => $value]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // The foreign key needs an index of its own before the shared one can go.
            $table->index('promo_code_id');
            $table->dropIndex(['promo_code_id', 'promo_player']);
            $table->dropColumn('promo_player');
        });
    }
};
