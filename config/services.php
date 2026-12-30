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

    'ga4' => [
        'enabled' => env('GA4_ENABLED', false),
        'tag_enabled' => env('GA4_TAG_ENABLED', true),
        'measurement_id' => env('GA4_MEASUREMENT_ID') ?: 'G-W4KXGJNQJ4',
        'api_secret' => env('GA4_API_SECRET'),
    ],

    'ollama' => [
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', ''),
        'api_key' => env('OLLAMA_API_KEY', ''),
    ],

    'pagespeed' => ['key' => env('PAGESPEED_API_KEY')],
    'crux' => ['key' => env('CRUX_API_KEY')],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'hostname' => env('TURNSTILE_HOSTNAME', 'ografi.com'),
    ],

    'contact_spam' => [
        'blocked_ips' => env('CONTACT_BLOCKED_IPS', ''),
        'blocked_emails' => env('CONTACT_BLOCKED_EMAILS', ''),
    ],

    'giphy' => ['key' => env('GIPHY_API_KEY', env('GIF_API_KEY'))],

    'facebook' => [
        'app_id' => env('FACEBOOK_APP_ID', env('FACEBOOK_CLIENT_ID')),
        'graph_version' => env('FACEBOOK_GRAPH_VERSION', 'v27.0'),
        'access_token' => env('FACEBOOK_GRAPH_ACCESS_TOKEN'),
        // Meta Business > Marka güvenliği > Alan adları > "Meta etiketi" yöntemindeki content değeri.
        'domain_verification' => env('FACEBOOK_DOMAIN_VERIFICATION'),
    ],

    // Yeni yazıların otomatik paylaşımı (social:share). Anahtarı boş olan ağ kapalıdır.
    'social' => [
        'users' => array_values(array_filter(array_map('trim', explode(',', (string) env('SOCIAL_SHARE_USERS', 'ografi-ai'))))),
        'facebook' => [
            'page_id' => env('FACEBOOK_PAGE_ID'),
            'page_token' => env('FACEBOOK_PAGE_ACCESS_TOKEN'),
        ],
        'x' => [
            'key' => env('X_API_KEY'),
            'secret' => env('X_API_SECRET'),
            'token' => env('X_ACCESS_TOKEN'),
            'token_secret' => env('X_ACCESS_TOKEN_SECRET'),
        ],
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
