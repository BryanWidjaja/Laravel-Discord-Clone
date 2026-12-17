<?php

return [
    'go_home' => 'Go home',
    '403' => [
        'heading' => 'Access denied',
        'message' => "You don't have access to this page."
    ],
    '404' => [
        'heading' => 'Page not found',
        'message' => "This page doesn't exist."
    ],
    '419' => [
        'heading' => 'Page expired',
        'message' => 'This page has expired. Refresh and try again.'
    ],
    '429' => [
        'heading' => 'Too many requests',
        'message' => "You're doing that too fast. Wait a moment and try again."
    ],
    '500' => [
        'heading' => 'Server error',
        'message' => 'Something went wrong on our end. Try again in a moment.'
    ],
    'api' => [
        'unauthenticated' => 'Authentication is required.',
        'forbidden' => 'You are not authorized to perform this action.',
        'not_found' => 'The requested resource was not found.',
        'too_many_requests' => 'Too many requests. Please slow down and try again.',
        'request_failed' => 'Request failed.'
    ]
];
