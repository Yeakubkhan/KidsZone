<?php

return [
    /*
    |--------------------------------------------------------------------------
    | bKash Tokenized Checkout
    |--------------------------------------------------------------------------
    |
    | Demo/sandbox mode is ON by default so the gateway can be tested right
    | after pulling the code. When BKASH_SANDBOX=true and no credentials are
    | set in .env, the public bKash sandbox demo credentials below are used
    | as a fallback (published sample credentials for the sandbox only -
    | they cannot receive real money).
    |
    | For LIVE payments: get a bKash Merchant account, put the merchant
    | credentials in .env (BKASH_APP_KEY, BKASH_APP_SECRET, BKASH_USERNAME,
    | BKASH_PASSWORD), set BKASH_SANDBOX=false and serve the site over
    | HTTPS. Demo credentials are NEVER used in live mode; if live
    | credentials are missing the gateway simply stays unavailable.
    |
    | Admin -> Settings can toggle the gateway on/off and sandbox/live;
    | those toggles override the defaults below.
    */

    'enabled' => env('BKASH_ENABLED', true),
    'sandbox' => env('BKASH_SANDBOX', true),

    'app_key' => env('BKASH_APP_KEY'),
    'app_secret' => env('BKASH_APP_SECRET'),
    'username' => env('BKASH_USERNAME'),
    'password' => env('BKASH_PASSWORD'),

    'sandbox_base_url' => env('BKASH_SANDBOX_BASE_URL', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'),
    'live_base_url' => env('BKASH_LIVE_BASE_URL', 'https://tokenized.pay.bka.sh/v1.2.0-beta'),

    // Public bKash tokenized-checkout sandbox demo credentials
    // (published by bKash for sandbox testing; sandbox fallback only).
    'demo_credentials' => [
        'app_key' => '4f6o0cjiki2rfm34kfdadl1eqq',
        'app_secret' => '2is7hdktrekvrbljjh44ll3d9l1dtjo4pasmjvs5vl5qr3fug4b',
        'username' => 'sandboxTokenizedUser02',
        'password' => 'sandboxTokenizedUser02@12345',
    ],
];
