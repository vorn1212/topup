<?php

namespace Tests\Unit;

use App\Support\Khqr;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class KhqrTest extends TestCase
{
    private function make(string $amount = '1.5', string $currency = 'USD', string $name = 'Keo Topup'): string
    {
        $created = CarbonImmutable::createFromTimestampMs(1765000000000);

        return Khqr::individual('keo_shop@aclb', $name, 'Phnom Penh', $amount, $currency, 'DEP-20261207-ABC123', $created, $created->addMinutes(5));
    }

    public function test_the_crc_matches_the_ccitt_false_check_value(): void
    {
        // The published check value of CRC-16/CCITT-FALSE for "123456789".
        $this->assertSame('29B1', Khqr::crc16('123456789'));
    }

    public function test_a_dynamic_usd_khqr_has_every_field_bank_apps_need(): void
    {
        $qr = $this->make();
        $f = Khqr::parse($qr);

        $this->assertSame('01', $f['00']);
        $this->assertSame('12', $f['01'], 'dynamic: one payment, fixed amount');
        $this->assertSame('0013keo_shop@aclb', $f['29']);
        $this->assertSame('5999', $f['52']);
        $this->assertSame('840', $f['53']);
        $this->assertSame('1.50', $f['54']);
        $this->assertSame('KH', $f['58']);
        $this->assertSame('Keo Topup', $f['59']);
        $this->assertSame('Phnom Penh', $f['60']);
        $this->assertSame('0119DEP-20261207-ABC123', $f['62']);
        $this->assertSame('00131765000000000'.'01131765000300000', $f['99']);
        $this->assertTrue(Khqr::hasValidCrc($qr));
        $this->assertSame(32, strlen(Khqr::md5($qr)));
    }

    public function test_a_changed_character_breaks_the_crc(): void
    {
        $qr = $this->make();

        $this->assertFalse(Khqr::hasValidCrc(str_replace('1.50', '9.50', $qr)));
    }

    public function test_riel_amounts_are_whole_numbers(): void
    {
        $f = Khqr::parse($this->make('4000', 'KHR'));

        $this->assertSame('116', $f['53']);
        $this->assertSame('4000', $f['54']);
    }

    public function test_names_are_made_safe_for_bank_apps(): void
    {
        $f = Khqr::parse($this->make('1', 'USD', 'ហាង Keo Top Up Super Long Shop Name'));

        $this->assertSame('Keo Top Up Super Long Sho', $f['59']); // Khmer letters dropped, cut to 25
    }

    public function test_bad_input_is_refused(): void
    {
        $created = CarbonImmutable::now();

        foreach ([
            fn () => Khqr::individual('no-at-sign', 'Shop', 'PP', '1', 'USD', 'B', $created, $created->addMinute()),
            fn () => Khqr::individual('a@b', 'Shop', 'PP', '0', 'USD', 'B', $created, $created->addMinute()),
            fn () => Khqr::individual('a@b', 'Shop', 'PP', '-1', 'USD', 'B', $created, $created->addMinute()),
            fn () => Khqr::individual('a@b', 'Shop', 'PP', '1', 'EUR', 'B', $created, $created->addMinute()),
            fn () => Khqr::individual('a@b', 'Shop', 'PP', '1', 'USD', 'B', $created, $created),
        ] as $i => $call) {
            try {
                $call();
                $this->fail("case {$i} must be refused");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }
}
