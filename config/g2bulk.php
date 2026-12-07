<?php

return [
    'base_url' => env('G2BULK_API_URL', 'https://api.g2bulk.com'),
    'api_key' => env('G2BULK_API_KEY'),
    'connect_timeout' => (int) env('G2BULK_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('G2BULK_TIMEOUT', 20),
    'low_balance' => env('G2BULK_LOW_BALANCE', '20.00'),
];
