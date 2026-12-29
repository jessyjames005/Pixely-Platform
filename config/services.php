<?php

declare(strict_types=1);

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

    'tuleap' => [
        // Base URL of the Tuleap instance (e.g. https://tuleap.example.com).
        // The access token itself is never stored here: it lives in the
        // tuleap_app_configs table, set from the System Settings screen.
        'url' => env('TULEAP_URL'),
    ],

    'tmdb' => [
        'key' => env('TMDB_API_KEY'),
    ],

    'youtube' => [
        'key' => env('YOUTUBE_API_KEY'),
    ],

    'lastfm' => [
        'key' => env('LASTFM_API_KEY'),
    ],

    'libretranslate' => [
        'url' => env('LIBRETRANSLATE_URL'),
        'key' => env('LIBRETRANSLATE_API_KEY'),
    ],

    'mymemory' => [
        'email' => env('MYMEMORY_EMAIL'),
    ],

    'lyrics_translation' => [
        'allow_paid' => (bool) env('LYRICS_TRANSLATION_ALLOW_PAID', false),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('LYRICS_TRANSLATION_MODEL', 'claude-haiku-5-5'),
    ],

    'google_translate' => [
        'key' => env('GOOGLE_TRANSLATE_API_KEY'),
    ],

    'lrclib' => [
        'user_agent' => env('LRCLIB_USER_AGENT', 'Pixely Platform lyrics integration/1.0'),
    ],

];
