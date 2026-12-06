<?php

namespace App\Console\Commands;

use App\Enums\DepositStatus;
use App\Models\WalletDeposit;
use App\Services\Payment\BakongPaymentService;
use App\Services\Payment\DepositService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Asks Bakong about every open KHQR payment, so a payment is credited (and its QR expired) even when the
 * customer closed the page. Runs every minute from the scheduler.
 */
class BakongCheckCommand extends Command
{
    protected $signature = 'bakong:check';

    protected $description = 'Confirm or expire open Bakong KHQR payments.';

    public function handle(BakongPaymentService $bakong): int
    {
        $found = 0;
        $paid = 0;

        WalletDeposit::query()
            ->where('payment_method', DepositService::METHOD_BAKONG)
            ->whereIn('status', [DepositStatus::Pending->value, DepositStatus::Processing->value])
            ->where('gateway_stage', DepositService::STAGE_QR_READY)
            ->where('created_at', '>', now()->subDays(2))
            ->orderBy('id')
            ->each(function (WalletDeposit $deposit) use ($bakong, &$found, &$paid) {
                $found++;

                try {
                    if ($bakong->check($deposit, true)->status === DepositStatus::Paid) {
                        $paid++;
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });

        $this->info("Checked {$found} open KHQR payment(s), {$paid} newly paid.");

        return self::SUCCESS;
    }
}
