<?php

namespace App\Services\TopUp;

use App\Contracts\CatalogTopUpProvider;
use App\Contracts\TopUpProvider;
use InvalidArgumentException;

class TopUpProviderRegistry
{
    /** Suppliers this shop can use. G2Bulk is the only one. */
    public const PROVIDERS = ['g2bulk'];

    public function defaultKey(): string
    {
        $key = (string) config('topup.provider', 'g2bulk');

        return in_array($key, self::PROVIDERS, true) ? $key : 'g2bulk';
    }

    public function catalog(string $provider): CatalogTopUpProvider
    {
        return match ($provider) {
            'g2bulk' => app(G2BulkService::class),
            default => throw new InvalidArgumentException("Unsupported top-up provider [{$provider}]."),
        };
    }

    /** Whether the built-in fake supplier is on (local/testing only, whatever .env says). */
    public static function fakeEnabled(): bool
    {
        return (bool) config('topup.fake_provider') && app()->environment(['local', 'testing']);
    }

    public function orders(string $provider): TopUpProvider
    {
        if (self::fakeEnabled()) {
            return app(FakeTopUpProvider::class);
        }

        return $this->catalog($provider);
    }
}
