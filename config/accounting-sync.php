<?php

return [
    'quickbooks' => [
        'client_id' => env('QUICKBOOKS_CLIENT_ID'),
        'client_secret' => env('QUICKBOOKS_CLIENT_SECRET'),
        'redirect_uri' => env('QUICKBOOKS_REDIRECT_URI', env('APP_URL').'/accounting-sync/quickbooks/callback'),
        'environment' => env('QUICKBOOKS_ENVIRONMENT', 'production'),
        'auth_url' => env('QUICKBOOKS_ENVIRONMENT', 'production') === 'sandbox'
            ? 'https://appcenter.intuit.com/connect/oauth2'
            : 'https://appcenter.intuit.com/connect/oauth2',
        'token_url' => env('QUICKBOOKS_ENVIRONMENT', 'production') === 'sandbox'
            ? 'https://sandbox-oauth.platform.intuit.com/oauth2/v1/tokens/bearer'
            : 'https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer',
    ],
    'xero' => [
        'client_id' => env('XERO_CLIENT_ID'),
        'client_secret' => env('XERO_CLIENT_SECRET'),
        'redirect_uri' => env('XERO_REDIRECT_URI', env('APP_URL').'/accounting-sync/xero/callback'),
        'auth_url' => 'https://login.xero.com/identity/connect/authorize',
        'token_url' => 'https://identity.xero.com/connect/token',
        'connections_url' => 'https://api.xero.com/connections',
    ],
];
