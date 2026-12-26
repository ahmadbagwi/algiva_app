<?php

return [
    'midtrans' => [
        'production' => env('MIDTRANS_IS_PRODUCTION', false),
        'server' => env('MIDTRANS_SERVER_KEY'),
        'client' => env('MIDTRANS_CLIENT_KEY'),
        'signing_mode' => env('MIDTRANS_SIGNING_MODE', 'server'),
        'signature_secret' => env('MIDTRANS_SIGNATURE_SECRET_KEY'),
        'link_minutes' => (int) env('PSB_LINK_MINUTES', 1440),
        'snap_minutes' => (int) env('PSB_SNAP_MINUTES', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

];
