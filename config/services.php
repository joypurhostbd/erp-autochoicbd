<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'sms' => [
        // Support common truthy strings like true/1/yes/on
        'enabled' => filter_var(env('SMS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'provider' => env('SMS_PROVIDER', 'platform'),
        'twilio' => [
            'account_sid' => env('TWILIO_ACCOUNT_SID'),
            'auth_token' => env('TWILIO_AUTH_TOKEN'),
            'from_number' => env('TWILIO_FROM_NUMBER'),
        ],
        'joypur' => [
            'api_key' => env('SMS_JOYPUR_API_KEY'),
            'sender_id' => env('SMS_JOYPUR_SENDER_ID'),
            'api_url' => env('SMS_JOYPUR_API_URL', 'http://sms.joypurhost.com/api/smsapi'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID', env('GOOGLE_DRIVE_CLIENT_ID')),
        'client_secret' => env('GOOGLE_CLIENT_SECRET', env('GOOGLE_DRIVE_CLIENT_SECRET')),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'github' => [
        'token' => (string) env('GITHUB_TOKEN', ''),
    ],

    'ai_image' => [
        'enabled' => filter_var(env('AI_REMBG_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'driver' => env('AI_REMBG_DRIVER', 'rembg'),
        'endpoint' => env('AI_REMBG_ENDPOINT', 'http://127.0.0.1:7000/api/remove'),
        'api_key' => env('AI_REMBG_API_KEY', ''),
        'api_mode' => env('AI_REMBG_API_MODE', 'openai_compatible'),
        'model' => env('AI_REMBG_MODEL', 'rembg'),
        'timeout' => (int) env('AI_REMBG_TIMEOUT', 15),
        'replicate_api_token' => env('REPLICATE_API_TOKEN', ''),
        'replicate_model' => env('REPLICATE_REMBG_MODEL', 'lucataco/remove-bg'),
        'cloudflare_account_id' => env('CLOUDFLARE_ACCOUNT_ID', ''),
        'cloudflare_api_token' => env('CLOUDFLARE_AI_TOKEN', ''),
        'cloudflare_model' => env('CLOUDFLARE_AI_MODEL', '@cf/briaai/birefnet'),
        'openai_api_key' => env('OPENAI_API_KEY', ''),
        'openai_model' => env('OPENAI_REMBG_MODEL', 'gpt-image-2.5-sunburst'),
        'openai_prompt' => env('OPENAI_REMBG_PROMPT', 'Remove the background completely and isolate the subject on a pure transparent background.'),
    ],

];
