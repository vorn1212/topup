<?php

namespace App\Contracts;

use App\Exceptions\BakongUnavailableException;
use App\Services\Payment\BakongTransaction;

interface BakongGateway
{
    /**
     * The payment made for one KHQR, found by the MD5 of the KHQR string.
     *
     * @return BakongTransaction|null null when no payment for that code exists (yet)
     *
     * @throws BakongUnavailableException when Bakong could not answer (network, token, blocked address)
     */
    public function findByMd5(string $md5): ?BakongTransaction;
}
