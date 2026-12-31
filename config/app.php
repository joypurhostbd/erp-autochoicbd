<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'MULTI ACCOUNTING PROGRAM'),
    'domain' => env('APP_DOMAIN', 'MACCPRO.COM'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),
    'central_domain' => env(
        'CENTRAL_DOMAIN',
        parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST) ?: 'localhost'
    ),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Security Notifications
    |--------------------------------------------------------------------------
    |
    | These options enable login notification emails for super-admin users.
    | You can enable alerts for successful and failed login attempts.
    |
    */

    'super_admin_login_notify_email' => (bool) env('SUPER_ADMIN_LOGIN_NOTIFY_EMAIL', false),
    'super_admin_failed_login_notify_email' => (bool) env('SUPER_ADMIN_FAILED_LOGIN_NOTIFY_EMAIL', false),
    'super_admin_login_notify_sms' => (bool) env('SUPER_ADMIN_LOGIN_NOTIFY_SMS', false),
    'super_admin_failed_login_notify_sms' => (bool) env('SUPER_ADMIN_FAILED_LOGIN_NOTIFY_SMS', false),
    'super_admin_notify_phone' => (string) env('SUPER_ADMIN_NOTIFY_PHONE', ''),
    'super_admin_read_only_compliance_mode' => (bool) env('SUPER_ADMIN_READ_ONLY_COMPLIANCE_MODE', false),
    'brand_tagline' => env('SUPER_ADMIN_BRAND_TAGLINE', 'Multi-tenant POS Platform'),
    'brand_primary_color' => env('SUPER_ADMIN_BRAND_PRIMARY_COLOR', '#f97316'),
    'maintenance_title' => env('SUPER_ADMIN_MAINTENANCE_TITLE', 'We’ll Be Back Shortly'),
    'super_admin_maintenance_message' => env('SUPER_ADMIN_MAINTENANCE_MESSAGE', 'We are improving performance and reliability. Please check back in a few minutes.'),
    'super_admin_support_email' => (string) env('SUPER_ADMIN_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', '')),
    'super_admin_support_phone' => (string) env('SUPER_ADMIN_SUPPORT_PHONE', ''),
    'super_admin_logo_path' => (string) env('SUPER_ADMIN_LOGO_PATH', ''),
    'super_admin_favicon_path' => (string) env('SUPER_ADMIN_FAVICON_PATH', ''),

    /*
    |--------------------------------------------------------------------------
    | Global Read-Only Compliance Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, write operations are blocked across tenant applications.
    | This is useful for audits, compliance windows, or maintenance periods.
    |
    */

    'read_only_compliance_mode' => (bool) env('READ_ONLY_COMPLIANCE_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Global Demo Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the entire application behaves as a demo: write operations
    | are blocked for both tenant and super-admin, while still allowing users
    | to explore all screens and data safely.
    |
    */

    'demo_mode' => (bool) env('DEMO_MODE', false),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "Asia/Dhaka" (Bangladesh) by default.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Asia/Dhaka'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maximum quantity per add
    |--------------------------------------------------------------------------
    | When adding stock (product create, edit, PO receive, adjustments), users
    | can add up to this many units at a time. Larger quantities must be added
    | in multiple steps (e.g. 1,000 at a time).
    */
    'max_quantity_per_add' => (int) env('MAX_QUANTITY_PER_ADD', 1000),

    /*
    |--------------------------------------------------------------------------
    | Purchase order receive (background processing)
    |--------------------------------------------------------------------------
    | When total received base quantity exceeds async_threshold, stock updates
    | run in a queue job and serial numbers are created in chunks of chunk_size.
    */
    'purchase_order_receive_chunk_size' => (int) env('PURCHASE_ORDER_RECEIVE_CHUNK_SIZE', 500),
    'purchase_order_receive_async_threshold' => (int) env('PURCHASE_ORDER_RECEIVE_ASYNC_THRESHOLD', 500),

    /*
    |--------------------------------------------------------------------------
    | Documentation access password
    |--------------------------------------------------------------------------
    | Optional shared password for /docs login (in addition to Super Admin).
    | Leave empty to allow Super Admin credentials only.
    */
    'docs_access_password' => env('DOCS_ACCESS_PASSWORD', ''),

];
