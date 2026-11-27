<?php

return [
    'session' => [
        'table' => 'platform_sessions',
        'connection' => null,
        'cookie' => 'mb_barber_platform_session',
        'path' => '/sistema',
        'domain' => env('PLATFORM_SESSION_DOMAIN'),
        'secure' => env('PLATFORM_SESSION_SECURE', str_starts_with((string) env('APP_URL', ''), 'https://')),
        'http_only' => true,
        'same_site' => 'lax',
        'partitioned' => false,
        'lifetime' => (int) env('PLATFORM_SESSION_LIFETIME', 60),
        'lottery' => [2, 100],
        'serialization' => 'json',
    ],
];
