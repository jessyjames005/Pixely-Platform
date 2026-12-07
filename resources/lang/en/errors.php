<?php

declare(strict_types=1);

// Copy for standalone server-rendered HTTP errors, including the SPA fallback.
return [
    'code_label' => 'HTTP :code',
    'visual_caption' => 'A clearer route back to your Pixely workspace.',
    'actions_label' => 'Error page actions',
    'back_home' => 'Back to website',
    'sign_in' => 'Sign in',
    '403' => [
        'title' => 'Access denied',
        'message' => 'You are authenticated, but you do not have the permission required to access this resource.',
    ],
    '404' => [
        'title' => 'Page not found',
        'message' => 'The requested resource could not be found.',
    ],
    '405' => [
        'title' => 'Method not allowed',
        'message' => 'This address does not accept that action. Return to the website and try another route.',
    ],
    '419' => [
        'title' => 'Page expired',
        'message' => 'This page or session has expired. Return to the website and try again.',
    ],
    '429' => [
        'title' => 'Too many requests',
        'message' => 'Please wait a moment before trying this again.',
    ],
    '500' => [
        'title' => 'Something went wrong',
        'message' => 'The server could not complete your request. Please try again later.',
    ],
    '503' => [
        'title' => 'Service unavailable',
        'message' => 'Pixely is temporarily unavailable. Please try again shortly.',
    ],
];
