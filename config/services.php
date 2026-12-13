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

    'blogger' => [
        'key' => env('BLOGGER_API_KEY'),
        'blog_id' => env('BLOGGER_BLOG_ID'),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'aicoding'),
        'timeout' => (int) env('AI_TIMEOUT', env('OPENROUTER_TIMEOUT', 25)),
    ],

    'aicoding' => [
        'api_key' => env('AICODING_API_KEY'),
        'model' => env('AICODING_MODEL', 'sonnet-55'),
        'base_url' => env('AICODING_BASE_URL', 'https://partner.api-github.com/v1'),
    ],

    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'site_url' => env('OPENROUTER_SITE_URL', env('APP_URL', 'http://localhost')),
        'app_name' => env('OPENROUTER_APP_NAME', 'Andrew.DevLog Studio'),
        'timeout' => (int) env('OPENROUTER_TIMEOUT', 25),
    ],

];
