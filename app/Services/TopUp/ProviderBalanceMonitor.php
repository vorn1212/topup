<?php

namespace App\Services\TopUp;

use App\Exceptions\ProviderException;
use App\Notifications\ProviderBalanceLowNotification;
use App\Services\Notifications\StaffNotifier;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Keeps a recent copy of the active supplier wallet balance.
 *
 *  - refresh() asks the provider (scheduler: every 10 minutes) and warns staff when it is low;
 *  - blocks() tells OrderService that an order would certainly fail for lack of provider funds,
 *    so the customer is refused BEFORE being charged.
 *
 * An unknown or old balance never blocks anything: only a fresh, clearly too low number does.
 */
class ProviderBalanceMonitor
{
    private const ALERT_KEY = 'provider:low-balance-alerted';

    public function __construct(private readonly TopUpProviderRegistry $providers)
    {
    }

    private function providerName(?string $provider = null): string { return $provider ?? $this->providers->defaultKey(); }

    private function api(?string $provider = null): \App\Contracts\CatalogTopUpProvider { return $this->providers->catalog($this->providerName($provider)); }

    private function cacheKey(?string $provider = null): string { return $this->providerName($provider).':balance'; }

    private function lowLimit(?string $provider = null): string
    {
        return Money::normalize((string) config($this->providerName($provider).'.low_balance', '20.00'));
    }

    public function enabled(?string $provider = null): bool
    {
        $provider = $this->providerName($provider);
        return ! TopUpProviderRegistry::fakeEnabled() && $this->api($provider)->isConfigured();
    }

    /**
     * @return array{balance:string,currency:string,checked_at:int}|null  the new snapshot, or null when the provider could not be asked
     */
    public function refresh(?string $provider = null): ?array
    {
        $provider = $this->providerName($provider);
        if (! $this->enabled($provider)) {
            return null;
        }

        try {
            $balance = $this->api($provider)->getBalance();
        } catch (ProviderException $e) {
            Log::warning('Could not read the active provider balance.', ['provider' => $provider, 'status' => $e->httpStatus]);

            return null;
        }

        $snapshot = [
            'balance' => $balance['balance'],
            'currency' => $balance['currency'],
            'checked_at' => now()->getTimestamp(),
        ];

        Cache::put($this->cacheKey($provider), $snapshot, now()->addHours(6));

        $limit = $this->lowLimit($provider);

        if (Money::cmp($snapshot['balance'], $limit) < 0) {
            // One warning per 6 hours, not one per check.
            if (Cache::add(self::ALERT_KEY, 1, now()->addHours(6))) {
                StaffNotifier::send(new ProviderBalanceLowNotification($snapshot['balance'], $limit, $snapshot['currency'], $provider));
            }
        } else {
            Cache::forget(self::ALERT_KEY);
        }

        return $snapshot;
    }

    /**
     * @return array{balance:string,currency:string,checked_at:int}|null
     */
    public function snapshot(?string $provider = null): ?array
    {
        $snapshot = Cache::get($this->cacheKey($provider));

        return is_array($snapshot) && isset($snapshot['balance'], $snapshot['checked_at']) ? $snapshot : null;
    }

    public function isLow(?array $snapshot = null, ?string $provider = null): bool
    {
        $snapshot ??= $this->snapshot();

        return $snapshot !== null
            && Money::cmp($snapshot['balance'], $this->lowLimit($provider)) < 0;
    }

    /**
     * Would an order costing $providerCost fail because the provider wallet is too low?
     */
    public function blocks(string $providerCost, ?string $provider = null): bool
    {
        $provider = $this->providerName($provider);
        if (! $this->enabled($provider)) {
            return false;
        }

        $snapshot = $this->snapshot($provider);

        if ($snapshot === null) {
            return false;
        }

        $maxAge = max(1, (int) config($provider.'.balance_max_age_minutes', 30)) * 60;

        if (now()->getTimestamp() - (int) $snapshot['checked_at'] > $maxAge) {
            return false;
        }

        return Money::cmp($snapshot['balance'], Money::normalize($providerCost)) < 0;
    }
}
