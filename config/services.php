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

    // Local AI on Ollama (Stage 8). See App\Services\LocalAi.
    // Sign-in page for the Mailpit test inbox (development only, see docker/mailpit-gate).
    'mailpit' => [
        'user' => env('MAILPIT_USER', 'admin'),
        'password' => env('MAILPIT_PASSWORD'),
    ],

    'ollama' => [
        'enabled' => (bool) env('AI_ENABLED', false),
        'url' => env('OLLAMA_URL', 'http://host.docker.internal:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen3:8b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 90),
        'bridge_key' => env('OLLAMA_BRIDGE_KEY'), // sent as X-Bridge-Key when using the Linux bridge
    ],

];
