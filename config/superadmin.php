<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Impersonation Duration (minutes)
    |--------------------------------------------------------------------------
    |
    | How long a super-admin impersonation token is valid before it expires.
    | Default: 30 minutes. Valid range: 5-120 minutes.
    |
    */
    'impersonation_duration_minutes' => (int) env('SUPERADMIN_IMPERSONATION_DURATION', 30),

    /*
    |--------------------------------------------------------------------------
    | Max Concurrent Impersonation Sessions
    |--------------------------------------------------------------------------
    |
    | Maximum number of simultaneous impersonation sessions a super-admin
    | can have active. 0 = unlimited.
    |
    */
    'max_concurrent_impersonations' => (int) env('SUPERADMIN_MAX_CONCURRENT_IMPERSONATIONS', 5),

    /*
    |--------------------------------------------------------------------------
    | Master Password Required for Impersonation
    |--------------------------------------------------------------------------
    |
    | When true, the super-admin must re-enter the master password before
    | impersonating a tenant (defense-in-depth).
    |
    */
    'require_master_password_for_impersonation' => (bool) env('SUPERADMIN_REQUIRE_MASTER_PASSWORD', true),

    /*
    |--------------------------------------------------------------------------
    | Audit All Read Operations
    |--------------------------------------------------------------------------
    |
    | When true, GET requests to super-admin routes are also logged.
    | Default: false (only writes are audited).
    |
    */
    'audit_reads' => (bool) env('SUPERADMIN_AUDIT_READS', false),

    /*
    |--------------------------------------------------------------------------
    | Auto-Expire Subscriptions
    |--------------------------------------------------------------------------
    |
    | When true, a scheduled command will automatically mark subscriptions
    | as expired when their end date has passed.
    |
    */
    'auto_expire_subscriptions' => (bool) env('SUPERADMIN_AUTO_EXPIRE_SUBSCRIPTIONS', true),

    /*
    |--------------------------------------------------------------------------
    | Subscription & Trial Grace Period (Days)
    |--------------------------------------------------------------------------
    |
    | Number of days an expired tenant stays in Read-Only Grace Period
    | before complete Hard Lockout occurs.
    |
    */
    'subscription_grace_period_days' => (int) env('SUBSCRIPTION_GRACE_PERIOD_DAYS', 7),
    'trial_grace_period_days' => (int) env('TRIAL_GRACE_PERIOD_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Central Bank Transfer / Offline Payment Gateway
    |--------------------------------------------------------------------------
    |
    | Configuration for manual bank transfer and offline deposit payments.
    |
    */
    'bank_transfer_enabled' => (bool) env('BANK_TRANSFER_ENABLED', true),
    'bank_transfer_bank_name' => env('BANK_TRANSFER_BANK_NAME', ''),
    'bank_transfer_account_name' => env('BANK_TRANSFER_ACCOUNT_NAME', ''),
    'bank_transfer_account_no' => env('BANK_TRANSFER_ACCOUNT_NO', ''),
    'bank_transfer_branch' => env('BANK_TRANSFER_BRANCH', ''),
    'bank_transfer_instructions' => env('BANK_TRANSFER_INSTRUCTIONS', ''),

    /*
    |--------------------------------------------------------------------------
    | Git Management Configuration & Security
    |--------------------------------------------------------------------------
    |
    | Controls whether Git operations (Pull, Checkout, Discard, Branch creation)
    | can be executed via the web UI, and whether password re-authentication is
    | strictly enforced before executing any sensitive Git mutation.
    |
    */
    'git_management_enabled' => (bool) env('GIT_MANAGEMENT_ENABLED', true),
    'require_auth_for_git_operations' => (bool) env('GIT_REQUIRE_AUTH', true),

];
