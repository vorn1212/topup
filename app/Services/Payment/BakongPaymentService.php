<?php

namespace App\Services\Payment;

use App\Contracts\BakongGateway;
use App\Enums\DepositStatus;
use App\Exceptions\BakongUnavailableException;
use App\Models\User;
use App\Models\WalletDeposit;
use App\Services\AuditService;
use App\Support\Khqr;
use App\Support\Money;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pay by Bakong KHQR. The site builds a one-time KHQR for the exact amount, the customer pays it from any
 * Cambodian bank app, and check() asks Bakong whether a payment for that exact code arrived.
 *
 * The wallet is credited only through DepositService::markPaid(), and only when Bakong reports a payment
 * to OUR account, in the deposit's currency, for exactly the deposit's amount. Anything else goes to review.
 */
class BakongPaymentService
{
    /** After the QR expires, keep looking this long for a last-second payment before calling it expired. */
    public const EXPIRY_GRACE_SECONDS = 120;

    /** If Bakong cannot be asked for this long after expiry, staff must check by hand. */
    public const UNKNOWN_REVIEW_MINUTES = 15;

    /** Fastest a single deposit is checked again (the payment page asks every 2 seconds). */
    private const CHECK_EVERY_SECONDS = 3;

    public const LAST_OK_KEY = 'bakong:last-ok';

    public const LAST_ERROR_KEY = 'bakong:last-error';

    public function __construct(
        private readonly BakongGateway $gateway,
        private readonly DepositService $deposits,
        private readonly AuditService $audit,
    ) {
    }

    /** Payments can be taken: an account to receive them, and a way to confirm them. */
    public static function ready(): bool
    {
        return filled(config('bakong.account_id'))
            && (filled(config('bakong.token')) || self::fakeMode());
    }

    /** Fake payments are possible only in local/testing, whatever .env says. */
    public static function fakeMode(): bool
    {
        return (bool) config('bakong.fake') && app()->environment(['local', 'testing']);
    }

    /**
     * Create a deposit and its KHQR in one step. The QR can be shown at once.
     *
     * @param  array<string,mixed>  $metadata  merged into the deposit's metadata (for example the checkout)
     */
    public function open(User $user, string $amount, array $metadata = []): WalletDeposit
    {
        $deposit = $this->deposits->create($user, $amount, DepositService::METHOD_BAKONG);

        $created = now();
        $expires = $created->copy()->addMinutes(max(1, (int) config('bakong.qr_minutes', 5)));

        $qr = Khqr::individual(
            (string) config('bakong.account_id'),
            (string) config('bakong.merchant_name'),
            (string) config('bakong.merchant_city'),
            Money::round((string) $deposit->amount, 2),
            (string) $deposit->currency,
            $deposit->deposit_number,
            $created,
            $expires,
        );

        return $this->deposits->transition($deposit->id, DepositStatus::Processing, [
            'gateway_stage' => DepositService::STAGE_QR_READY,
            'qr_expires_at' => $expires,
        ], $metadata + ['bakong' => ['qr' => $qr, 'md5' => Khqr::md5($qr)]]);
    }

    /** True while a payment for this deposit can still arrive (QR shown or just expired). */
    public function isOpen(WalletDeposit $deposit): bool
    {
        return $deposit->payment_method === DepositService::METHOD_BAKONG
            && in_array($deposit->status, [DepositStatus::Pending, DepositStatus::Processing], true)
            && $deposit->gateway_stage === DepositService::STAGE_QR_READY
            && filled($deposit->metadata['bakong']['md5'] ?? null);
    }

    /**
     * Ask Bakong about one open deposit and move it on: paid, expired, or review. Safe to call often and
     * from several places at once: a deposit is credited once, and calls are spaced unless $now is true.
     */
    public function check(WalletDeposit $deposit, bool $now = false): WalletDeposit
    {
        if (! $this->isOpen($deposit)) {
            return $deposit;
        }

        if (! $now && ! Cache::add('bakong-check:'.$deposit->id, 1, self::CHECK_EVERY_SECONDS)) {
            return $deposit;
        }

        try {
            $payment = $this->gateway->findByMd5((string) $deposit->metadata['bakong']['md5']);
            Cache::put(self::LAST_OK_KEY, now()->getTimestamp(), now()->addDays(7));
        } catch (BakongUnavailableException $e) {
            Cache::put(self::LAST_ERROR_KEY, ['at' => now()->getTimestamp(), 'message' => Str::limit($e->getMessage(), 200)], now()->addDays(7));
            Log::warning('Bakong check failed', ['deposit' => $deposit->deposit_number, 'error' => $e->getMessage()]);

            if ($this->pastExpiry($deposit, self::UNKNOWN_REVIEW_MINUTES * 60)) {
                return $this->flagForReview($deposit, 'Bakong could not be asked whether this QR was paid: '.Str::limit($e->getMessage(), 150));
            }

            return $deposit->fresh();
        }

        if ($payment !== null) {
            return $this->settle($deposit, $payment);
        }

        if ($this->pastExpiry($deposit, self::EXPIRY_GRACE_SECONDS)) {
            $expired = $this->deposits->transition($deposit->id, DepositStatus::Expired, [
                'gateway_stage' => DepositService::STAGE_EXPIRED,
            ]);
            $this->audit->log('deposit.expired', $expired);

            return $expired;
        }

        return $deposit->fresh();
    }

    /** The KHQR of an open deposit as an SVG image. */
    public function qrSvg(WalletDeposit $deposit, int $size = 480): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd));

        return $writer->writeString((string) ($deposit->metadata['bakong']['qr'] ?? ''));
    }

    /** Local testing only: pretend the customer paid this deposit's QR exactly. */
    public function simulatePayment(WalletDeposit $deposit): void
    {
        abort_unless(self::fakeMode() && $this->isOpen($deposit), 404);

        FakeBakongGateway::simulate(
            (string) $deposit->metadata['bakong']['md5'],
            Money::round((string) $deposit->amount, 2),
            (string) $deposit->currency,
        );
    }

    private function settle(WalletDeposit $deposit, BakongTransaction $payment): WalletDeposit
    {
        $expected = Money::round((string) $deposit->amount, 2);

        $problems = [];
        if (strcasecmp(trim($payment->toAccountId), trim((string) config('bakong.account_id'))) !== 0) {
            $problems[] = 'paid to another account';
        }
        if ($payment->currency !== strtoupper((string) $deposit->currency)) {
            $problems[] = "currency {$payment->currency}";
        }
        if ($payment->amount === '' || Money::cmp($payment->amount, $expected) !== 0) {
            $problems[] = 'amount '.($payment->amount === '' ? 'missing' : $payment->amount)." instead of {$expected}";
        }

        $evidence = ['bakong_payment' => [
            'hash' => $payment->hash,
            'from' => Str::limit($payment->fromAccountId, 60, ''),
            'to' => Str::limit($payment->toAccountId, 60, ''),
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'paid_at' => $payment->paidAt?->toIso8601String(),
        ]];

        if ($problems !== []) {
            return $this->flagForReview($deposit, 'Bakong payment does not match: '.implode(', ', $problems).'.', $evidence);
        }

        try {
            $this->deposits->transition($deposit->id, null, [], $evidence);

            return $this->deposits->markPaid($deposit->id, $payment->hash, $payment->paidAt);
        } catch (Throwable $e) {
            report($e);

            return $this->flagForReview($deposit, 'Payment found but crediting failed: '.Str::limit($e->getMessage(), 120), $evidence);
        }
    }

    private function pastExpiry(WalletDeposit $deposit, int $seconds): bool
    {
        return $deposit->qr_expires_at !== null && $deposit->qr_expires_at->copy()->addSeconds($seconds)->isPast();
    }

    /** @param array<string,mixed> $metadata */
    private function flagForReview(WalletDeposit $deposit, string $reason, array $metadata = []): WalletDeposit
    {
        $updated = $this->deposits->transition($deposit->id, null, [
            'gateway_stage' => DepositService::STAGE_REVIEW,
            'gateway_error' => Str::limit($reason, 255, ''),
        ], $metadata);

        Log::critical('Bakong deposit needs manual review', [
            'deposit' => $deposit->deposit_number,
            'amount' => (string) $deposit->amount,
            'reason' => $reason,
        ]);

        $this->audit->log('deposit.needs_review', $updated, [], ['reason' => $reason]);

        return $updated;
    }
}
