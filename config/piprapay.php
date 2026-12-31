<?php

return [
    'enabled' => env('PIPRAPAY_ENABLED', true),
    'sandbox' => env('PIPRAPAY_SANDBOX', true),

    'api_key' => env('PIPRAPAY_API_KEY', ''),
    'api_secret' => env('PIPRAPAY_API_SECRET', ''),

    'base_url' => env('PIPRAPAY_BASE_URL', 'https://api.piprapay.com/api/v1'),
    'sandbox_url' => env('PIPRAPAY_SANDBOX_URL', 'https://sandbox.piprapay.com/api/v1'),

    'callback_url' => env('PIPRAPAY_CALLBACK_URL', ''),
    'webhook_url' => env('PIPRAPAY_WEBHOOK_URL', ''),

    'timeout' => env('PIPRAPAY_TIMEOUT', 30),
];
