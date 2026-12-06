<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * ABA PayWay was replaced by Bakong KHQR. PayWay payments still open at that moment can never finish on
     * their own any more:
     *  - a QR was shown: the customer may have paid, so staff must check in the ABA app (review);
     *  - no QR yet: nobody could pay, so it simply expires.
     */
    public function up(): void
    {
        $open = fn () => DB::table('wallet_deposits')
            ->whereIn('payment_method', ['aba_payway_link', 'aba_payway'])
            ->whereIn('status', ['pending', 'processing']);

        $open()->where('gateway_stage', 'qr_ready')->update([
            'gateway_stage' => 'review',
            'gateway_error' => 'Open when ABA PayWay was switched off: check the ABA app before crediting.',
            'updated_at' => now(),
        ]);

        $open()->where(fn ($q) => $q->whereIn('gateway_stage', ['queued', 'starting'])->orWhereNull('gateway_stage'))->update([
            'status' => 'expired',
            'gateway_stage' => 'expired',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Intentionally empty: closed payments are not reopened.
    }
};
