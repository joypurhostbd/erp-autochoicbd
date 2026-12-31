<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Central API Base URL
    |--------------------------------------------------------------------------
    |
    | When running in standalone mode on a dedicated VPS, the tenant connects
    | to the Central Platform API using this base URL.
    |
    */
    'api_url' => env('CENTRAL_API_URL')
        ?: (env('CENTRAL_DOMAIN') ? 'https://'.rtrim(env('CENTRAL_DOMAIN'), '/') : (env('APP_URL') ? rtrim(env('APP_URL'), '/') : null)),
    'verify_ssl' => filter_var(env('CENTRAL_API_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Tenant Identity & Authentication Token
    |--------------------------------------------------------------------------
    |
    | Credentials used by this dedicated tenant instance when communicating
    | with Central Master API endpoints.
    |
    */
    'tenant_id' => env('CENTRAL_TENANT_ID', env('TENANCY_STANDALONE_TENANT_ID')),
    'api_token' => env('CENTRAL_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Driver & Mode Configuration
    |--------------------------------------------------------------------------
    |
    | 'driver' can be:
    |   - 'auto': automatically selects 'http' if TENANCY_STANDALONE_MODE is true or CENTRAL_API_URL is set, otherwise 'local'
    |   - 'http': forces HTTP API client
    |   - 'local': directly invokes local internal Actions (when in multi-tenant central cluster)
    |
    */
    'driver' => env('CENTRAL_PLATFORM_DRIVER', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Client Timeout & Retry Configuration
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('CENTRAL_API_TIMEOUT', 15),
    'connect_timeout' => (int) env('CENTRAL_API_CONNECT_TIMEOUT', 5),
    'retry_attempts' => (int) env('CENTRAL_API_RETRY_ATTEMPTS', 2),
    'retry_delay_ms' => (int) env('CENTRAL_API_RETRY_DELAY_MS', 100),

    /*
    |--------------------------------------------------------------------------
    | Local Cache Resilience TTL (Seconds)
    |--------------------------------------------------------------------------
    |
    | If Central API is temporarily unreachable, the tenant serves stale cached
    | wallet and quota balances instead of throwing 500 errors.
    |
    */
    'cache_ttl' => (int) env('CENTRAL_API_CACHE_TTL', 300),
];
