<?php

namespace App\Support;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Builds a dynamic KHQR (Bakong) payment string for an individual Bakong account.
 *
 * KHQR is EMVCo merchant-presented QR: TLV fields (2-digit tag, 2-digit length, value), ending with a
 * CRC-16/CCITT-FALSE checksum. The MD5 of the whole string is what the Bakong Open API looks payments up by.
 */
final class Khqr
{
    public const CURRENCY_USD = '840';

    public const CURRENCY_KHR = '116';

    /**
     * @param  string  $amount  decimal string; USD is sent with 2 decimals, KHR as a whole number
     */
    public static function individual(
        string $accountId,
        string $merchantName,
        string $merchantCity,
        string $amount,
        string $currency,
        string $billNumber,
        CarbonInterface $createdAt,
        CarbonInterface $expiresAt,
    ): string {
        $accountId = trim($accountId);
        if (! preg_match('/^[A-Za-z0-9._\-]{1,32}@[A-Za-z0-9._\-]{1,32}$/', $accountId)) {
            throw new InvalidArgumentException('The Bakong account ID must look like name@bank.');
        }

        $code = match (strtoupper($currency)) {
            'USD' => self::CURRENCY_USD,
            'KHR' => self::CURRENCY_KHR,
            default => throw new InvalidArgumentException("KHQR supports only USD and KHR, not {$currency}."),
        };

        if (! preg_match('/^\d{1,10}(\.\d{1,4})?$/', $amount) || bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException('The KHQR amount must be a positive decimal.');
        }

        $amountText = $code === self::CURRENCY_USD
            ? number_format((float) Money::round($amount, 2), 2, '.', '')
            : (string) (int) Money::round($amount, 0);

        if ($expiresAt->lessThanOrEqualTo($createdAt)) {
            throw new InvalidArgumentException('The KHQR must expire after it is created.');
        }

        $payload = self::tlv('00', '01')                          // payload format indicator
            .self::tlv('01', '12')                                  // 12 = dynamic (one payment, fixed amount)
            .self::tlv('29', self::tlv('00', $accountId))           // individual Bakong account
            .self::tlv('52', '5999')                                // merchant category: misc. retail
            .self::tlv('53', $code)
            .self::tlv('54', $amountText)
            .self::tlv('58', 'KH')
            .self::tlv('59', self::latin($merchantName, 25, 'Merchant'))
            .self::tlv('60', self::latin($merchantCity, 15, 'Phnom Penh'))
            .self::tlv('62', self::tlv('01', self::latin($billNumber, 25, 'BILL')))
            .self::tlv('99', self::tlv('00', self::millis($createdAt)).self::tlv('01', self::millis($expiresAt)))
            .'6304';

        return $payload.self::crc16($payload);
    }

    /** MD5 of the full KHQR string: the key for check_transaction_by_md5. */
    public static function md5(string $khqr): string
    {
        return md5($khqr);
    }

    /** True when the string's last field is a correct CRC for everything before it. */
    public static function hasValidCrc(string $khqr): bool
    {
        if (strlen($khqr) < 8 || substr($khqr, -8, 4) !== '6304') {
            return false;
        }

        return hash_equals(self::crc16(substr($khqr, 0, -4)), substr($khqr, -4));
    }

    /**
     * Parse top-level TLV fields (for tests and admin display). Sub-fields stay as raw strings.
     *
     * @return array<string,string>
     */
    public static function parse(string $khqr): array
    {
        $fields = [];
        $i = 0;
        $n = strlen($khqr);

        while ($i + 4 <= $n) {
            $tag = substr($khqr, $i, 2);
            $len = (int) substr($khqr, $i + 2, 2);
            $fields[$tag] = substr($khqr, $i + 4, $len);
            $i += 4 + $len;
        }

        return $fields;
    }

    /** CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF), 4 uppercase hex digits. */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);

        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($data[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    private static function tlv(string $tag, string $value): string
    {
        $length = strlen($value);

        if ($length < 1 || $length > 99) {
            throw new InvalidArgumentException("KHQR field {$tag} must be 1 to 99 characters.");
        }

        return $tag.str_pad((string) $length, 2, '0', STR_PAD_LEFT).$value;
    }

    /** Bank apps expect plain ASCII: drop anything else, trim to the field's limit. */
    private static function latin(string $value, int $max, string $fallback): string
    {
        $clean = trim((string) preg_replace('/[^\x20-\x7E]/', '', $value));

        return substr($clean !== '' ? $clean : $fallback, 0, $max);
    }

    private static function millis(CarbonInterface $time): string
    {
        return (string) ($time->getTimestamp() * 1000 + (int) $time->format('v'));
    }
}
