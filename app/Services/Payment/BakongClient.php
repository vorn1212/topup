<?php

namespace App\Services\Payment;

use App\Contracts\BakongGateway;
use App\Exceptions\BakongUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Bakong Open API (https://api-bakong.nbc.gov.kh). Only the payment lookup is used:
 * POST /v1/check_transaction_by_md5 {"md5": "..."} with "Authorization: Bearer <token>".
 *
 * responseCode 0 = found (details in "data"); responseCode 1 = not found / not paid.
 * HTTP 401/403 = token wrong or expired, or the request came from an address Bakong blocks.
 */
class BakongClient implements BakongGateway
{
    public function findByMd5(string $md5): ?BakongTransaction
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $md5)) {
            throw new BakongUnavailableException('Invalid KHQR md5.');
        }

        $token = (string) config('bakong.token');
        if ($token === '') {
            throw new BakongUnavailableException('BAKONG_TOKEN is not set.');
        }

        try {
            $response = Http::baseUrl((string) config('bakong.api_url'))
                ->withToken($token)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->post('/v1/check_transaction_by_md5', ['md5' => $md5]);
        } catch (ConnectionException $e) {
            throw new BakongUnavailableException('Bakong could not be reached: '.Str::limit($e->getMessage(), 120), 0, $e);
        }

        if (in_array($response->status(), [401, 403], true)) {
            throw new BakongUnavailableException("Bakong refused the request (HTTP {$response->status()}): the token is wrong or expired, or this server's address is blocked.");
        }

        if (! $response->successful()) {
            throw new BakongUnavailableException("Bakong answered HTTP {$response->status()}.");
        }

        $body = $response->json();
        if (! is_array($body) || ! array_key_exists('responseCode', $body)) {
            throw new BakongUnavailableException('Bakong sent an answer that is not understood.');
        }

        if ((int) $body['responseCode'] !== 0) {
            // errorCode 1 = "Transaction could not be found" (not paid yet), 3 = the payment failed: nothing arrived.
            // Any other code (token, server trouble) means the answer cannot be trusted.
            $error = $body['errorCode'] ?? null;
            if ($error === null || in_array((int) $error, [1, 3], true)) {
                return null;
            }

            throw new BakongUnavailableException(
                'Bakong error '.(int) $error.': '.Str::limit((string) ($body['responseMessage'] ?? ''), 120)
            );
        }

        $data = $body['data'] ?? null;
        if (! is_array($data) || blank($data['hash'] ?? null)) {
            throw new BakongUnavailableException('Bakong reported a payment without details.');
        }

        return new BakongTransaction(
            hash: Str::limit((string) $data['hash'], 100, ''),
            fromAccountId: (string) ($data['fromAccountId'] ?? ''),
            toAccountId: (string) ($data['toAccountId'] ?? ''),
            amount: self::decimal($data['amount'] ?? null),
            currency: strtoupper((string) ($data['currency'] ?? '')),
            paidAt: isset($data['acknowledgedDateMs']) && is_numeric($data['acknowledgedDateMs'])
                ? CarbonImmutable::createFromTimestampMs((int) $data['acknowledgedDateMs'])
                : (isset($data['createdDateMs']) && is_numeric($data['createdDateMs'])
                    ? CarbonImmutable::createFromTimestampMs((int) $data['createdDateMs'])
                    : null),
        );
    }

    /** JSON numbers like 1.5 or 1.0E-2 become a plain decimal string; anything else becomes "". */
    private static function decimal(mixed $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
        }

        if (is_string($value) && preg_match('/^\d{1,14}(\.\d{1,4})?$/', $value)) {
            return $value;
        }

        return '';
    }
}
