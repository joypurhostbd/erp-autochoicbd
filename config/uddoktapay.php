<?php

return [
    'enabled' => env('UDDOKTAPAY_ENABLED', true),
    'sandbox' => env('UDDOKTAPAY_SANDBOX', true),

    'api_key' => env('UDDOKTAPAY_API_KEY', ''),

    'base_url' => env('UDDOKTAPAY_BASE_URL', 'https://sandbox.uddoktapay.com/api'),
    'production_url' => env('UDDOKTAPAY_PRODUCTION_URL', 'https://uddoktapay.com/api'),

    'callback_url' => env('UDDOKTAPAY_CALLBACK_URL', ''),
    'webhook_url' => env('UDDOKTAPAY_WEBHOOK_URL', ''),

    'timeout' => env('UDDOKTAPAY_TIMEOUT', 30),
];
