<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may ever reach a real external API (RechargeGames etc.). Tests must fake what they call.
        Http::preventStrayRequests();

        // Payments are ready in every test, through the fake Bakong gateway (no network).
        config([
            'bakong.account_id' => 'topup@test',
            'bakong.token' => '',
            'bakong.merchant_name' => 'Test Shop',
            'bakong.merchant_city' => 'Phnom Penh',
            'bakong.qr_minutes' => 5,
            'bakong.fake' => true,
        ]);
    }
}