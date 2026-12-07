<?php

return [
    'currency' => 'USD',

    'deposit' => [
        'min' => env('DEPOSIT_MIN', '1.00'),
        'max' => env('DEPOSIT_MAX', '500.00'),
        'expire_minutes' => (int) env('DEPOSIT_EXPIRE_MINUTES', 30),
    ],

    /* Used only by StaffSeeder. Never put real production passwords in code. */
    'seed' => [
        'password' => env('SEED_STAFF_PASSWORD'),
        'super_admin_email' => env('SEED_SUPER_ADMIN_EMAIL'),
        'admin_email' => env('SEED_ADMIN_EMAIL'),
        'support_email' => env('SEED_SUPPORT_EMAIL'),
    ],

    /* E-mail notifications; website notifications are always enabled. */
    'notifications' => [
        'mail' => (bool) env('NOTIFY_BY_MAIL', false),
    ],

    // The supplier games are linked to in Admin > Provider. G2Bulk is the only one.
    'provider' => env('TOPUP_PROVIDER', 'g2bulk'),

    // Local/testing only: a built-in fake supplier, so orders can be tried without spending money.
    // It is ignored in production whatever this says.
    'fake_provider' => (bool) env('TOPUP_FAKE_PROVIDER', false),

    // Pause between catalogue requests during a sync, so the supplier is not flooded.
    'sync_delay_ms' => (int) env('TOPUP_SYNC_DELAY_MS', 700),
];
