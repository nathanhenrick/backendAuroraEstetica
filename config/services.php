<?php

return [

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

    // Integrações do site. Sem as variáveis no .env, cada uma fica desligada. O que falta está nos Services.
    'google_perfil' => [
        'client_id' => env('GOOGLE_PERFIL_CLIENT_ID'),
        'client_secret' => env('GOOGLE_PERFIL_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_PERFIL_REFRESH_TOKEN'),
        'account_id' => env('GOOGLE_PERFIL_ACCOUNT_ID'),
        'location_id' => env('GOOGLE_PERFIL_LOCATION_ID'),
    ],

    'google_analytics' => [
        'property_id' => env('GOOGLE_ANALYTICS_PROPERTY_ID'),
        'credentials' => env('GOOGLE_ANALYTICS_CREDENTIALS', storage_path('app/private/google-analytics.json')),
    ],

    'instagram' => [
        'token' => env('INSTAGRAM_ACCESS_TOKEN'),
    ],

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
