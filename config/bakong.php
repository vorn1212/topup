<?php

/*
| Bakong KHQR payments (National Bank of Cambodia).
|
| The site builds a KHQR code for the exact amount. The customer scans it with any Cambodian bank app,
| and the site asks the Bakong Open API whether a payment for that exact code arrived.
| Get the token at https://api-bakong.nbc.gov.kh (register, then "Get Token"). It expires: renew it in time,
| /admin/health warns two weeks ahead.
*/

return [
    // Receiving Bakong account, e.g. yourname@aclb. Every payment must go to this account.
    'account_id' => env('BAKONG_ACCOUNT_ID'),

    // Bakong Open API token (a JWT). Never shown to customers.
    'token' => env('BAKONG_TOKEN'),

    // Shown in the customer's bank app. Latin letters only, at most 25 and 15 characters.
    'merchant_name' => env('BAKONG_MERCHANT_NAME', env('APP_NAME', 'Top Up')),
    'merchant_city' => env('BAKONG_MERCHANT_CITY', 'Phnom Penh'),

    'api_url' => rtrim((string) env('BAKONG_API_URL', 'https://api-bakong.nbc.gov.kh'), '/'),

    // How long a payment QR can be paid.
    'qr_minutes' => (int) env('BAKONG_QR_MINUTES', 5),

    // Local testing only: no real Bakong calls; the QR page shows a "Simulate payment" button.
    // Refused in production.
    'fake' => filter_var(env('BAKONG_FAKE', false), FILTER_VALIDATE_BOOLEAN),
];
