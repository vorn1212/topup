<?php

namespace App\Jobs;

use App\Enums\DepositStatus;
use App\Models\WalletDeposit;
use App\Services\Checkout\CheckoutService;
use App\Services\Payment\BakongPaymentService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Watches one pay-by-QR checkout. When the payment is confirmed it places the order, even if the customer
 * has closed the page. Gives up when the payment window has passed.
 */
class PlaceCheckoutOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0;

    public function __construct(public int $depositId)
    {
    }

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addMinutes(75);
    }

    public function handle(CheckoutService $checkout, BakongPaymentService $bakong): void
    {
        $deposit = WalletDeposit::query()->find($this->depositId);

        if (! $deposit) {
            return;
        }

        // The customer may have closed the page: ask Bakong here too.
        $deposit = $bakong->check($deposit);

        if ($deposit->status === DepositStatus::Paid) {
            $checkout->placeOrder($deposit->id);

            if ($checkout->waitingForOrder($deposit->fresh())) {
                $this->release($this->pause());
            }

            return;
        }

        $open = in_array($deposit->status, [DepositStatus::Pending, DepositStatus::Processing], true);

        if ($open && $deposit->created_at->gt(now()->subMinutes(60))) {
            $this->release($this->pause());
        }
    }

    /**
     * Every 10 seconds for the first 10 minutes, then every 30. The jobs table counts attempts only up to 255,
     * and a payment that waits for staff can keep this job busy for the whole hour.
     */
    private function pause(): int
    {
        return $this->attempts() < 60 ? 10 : 30;
    }
}
