<?php

namespace App\Services\Payment;

use Carbon\CarbonImmutable;

/** One payment as reported by the Bakong Open API. */
final class BakongTransaction
{
    public function __construct(
        public readonly string $hash,
        public readonly string $fromAccountId,
        public readonly string $toAccountId,
        public readonly string $amount,
        public readonly string $currency,
        public readonly ?CarbonImmutable $paidAt,
    ) {
    }
}
