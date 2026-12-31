<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Git Deployment Control Plane Settings
    |--------------------------------------------------------------------------
    |
    | Supports both Shared Hosting / Webuzo (in-place pull, minimal steps) and
    | Dedicated Linux VPS (full build, maintenance mode, composer, queue reload).
    | All values are driven strictly from environment variables.
    |
    */
    'enabled' => (bool) env('GIT_MANAGEMENT_ENABLED', true),

    'hosting_profile' => (string) env('GIT_DEPLOY_HOSTING_PROFILE', 'shared_hosting'),

    'require_auth' => (bool) env('GIT_DEPLOY_REQUIRE_AUTH', true),

    'auth_lease_minutes' => (int) env('GIT_DEPLOY_AUTH_LEASE_MINUTES', 10),

    'lock_ttl_seconds' => (int) env('GIT_DEPLOY_LOCK_TTL_SECONDS', 1200),

    /*
    |--------------------------------------------------------------------------
    | Signed GitHub Webhook Auto-Deploy
    |--------------------------------------------------------------------------
    */
    'webhook_enabled' => (bool) env('GIT_DEPLOY_WEBHOOK_ENABLED', false),

    'webhook_secret' => (string) env('GIT_DEPLOY_WEBHOOK_SECRET', ''),

    'webhook_branch' => (string) env('GIT_DEPLOY_WEBHOOK_BRANCH', 'main'),

    'webhook_remote' => (string) env('GIT_DEPLOY_WEBHOOK_REMOTE', 'origin'),

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Secret (if empty, a CSPRNG token is generated at runtime)
    |--------------------------------------------------------------------------
    */
    'maintenance_secret' => (string) env('GIT_DEPLOY_MAINTENANCE_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Optional Custom Binary Paths (auto-detected via PATH when empty)
    |--------------------------------------------------------------------------
    */
    'binaries' => [
        'php' => (string) env('GIT_DEPLOY_PHP_BIN', ''),
        'composer' => (string) env('GIT_DEPLOY_COMPOSER_BIN', ''),
        'npm' => (string) env('GIT_DEPLOY_NPM_BIN', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hosting Profile Pipeline Defaults
    |--------------------------------------------------------------------------
    */
    'profiles' => [
        'shared_hosting' => [
            'auto_stash' => true,
            'maintenance_mode' => false,
            'run_composer' => false,
            'run_migrations' => false,
            'run_tenant_migrations' => true,
            'build_assets' => false,
            'optimize_cache' => true,
            'restart_queue' => false,
        ],
        'vps' => [
            'auto_stash' => true,
            'maintenance_mode' => true,
            'run_composer' => true,
            'run_migrations' => true,
            'run_tenant_migrations' => true,
            'build_assets' => true,
            'optimize_cache' => true,
            'restart_queue' => true,
        ],
    ],
];
