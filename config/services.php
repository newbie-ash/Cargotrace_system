<?php

return [

//use for third party services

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

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
    ],

    'exchange_rate' => [
        'frankfurter_url' => env('FX_FRANKFURTER_URL', 'https://api.frankfurter.app/latest'),
        'open_er_url' => env('FX_OPEN_ER_URL', 'https://open.er-api.com/v6/latest/USD'),
        'cache_ttl_seconds' => (int) env('FX_CACHE_TTL_SECONDS', 21600),
        'timeout_seconds' => (int) env('FX_TIMEOUT_SECONDS', 3),
    ],

];
