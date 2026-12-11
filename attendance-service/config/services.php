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

    // Jana's Auth & Placements service. Every protected route calls its
    // GET /api/me to verify the bearer token and find out who's asking.
    'auth_placements' => [
        'url' => env('AUTH_SERVICE_URL', 'http://localhost:8001'),
    ],

    // Raneem's Reports & Evaluation service. Used only for the sidebar
    // hand-off links (same token pattern as the login flow), never called
    // from our own backend.
    'reports_evaluation' => [
        'url' => env('REPORTS_SERVICE_URL', 'http://localhost:8003'),
    ],

    // Shahad's Dashboard & Integrations service. Same hand-off-link use.
    'dashboard' => [
        'url' => env('DASHBOARD_SERVICE_URL', 'http://localhost:8000'),
    ],

];
