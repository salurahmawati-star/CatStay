<?php

return [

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

    // CatStay Microservices

    'rust' => [
        'url' => env(
            'RUST_SERVICE_URL',
            'http://rust:8001'
        ),
    ],

    'go' => [
        'url' => env(
            'GO_SERVICE_URL',
            'http://go:8002'
        ),
    ],

    'microservices' => [
        'enabled' => env(
            'MICROSERVICE_ENABLED',
            false
        ),

        'timeout' => (int) env(
            'MICROSERVICE_TIMEOUT',
            3
        ),
    ],

];
