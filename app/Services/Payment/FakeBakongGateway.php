<?php

namespace App\Services\Payment;

use App\Contracts\BakongGateway;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Local testing without a Bakong token. A payment "arrives" when simulate() is called
 * (the QR page shows a button for it in fake mode). Never bound in production.
 */
class FakeBakongGateway implements BakongGateway
{
    public function findByMd5(string $md5): ?BakongTransaction
    {
        $paid = Cache::get(self::key($md5));

        if (! is_array($paid)) {
            return null;
        }

        return new BakongTransaction(
            hash: $paid['hash'],
            fromAccountId: 'customer@fake',
            toAccountId: (string) config('bakong.account_id'),
            amount: $paid['amount'],
            currency: $paid['currency'],
            paidAt: CarbonImmutable::now(),
        );
    }

    public static function simulate(string $md5, string $amount, string $currency): void
    {
        Cache::put(self::key($md5), [
            'hash' => 'fake'.Str::lower(Str::random(60)),
            'amount' => $amount,
            'currency' => strtoupper($currency),
        ], now()->addDay());
    }

    private static function key(string $md5): string
    {
        return 'bakong-fake-paid:'.$md5;
    }
}
