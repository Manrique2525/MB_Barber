<?php

return [
    'expiry' => [
        'scheduler' => [
            'enabled' => env('LOYALTY_EXPIRY_SCHEDULER_ENABLED', true),
            'expression' => env('LOYALTY_EXPIRY_CRON', '0 0 * * *'),
            'timezone' => env('LOYALTY_EXPIRY_SCHEDULER_TIMEZONE'),
            'overlap_ttl' => (int) env('LOYALTY_EXPIRY_OVERLAP_TTL', 120),
            'distributed_lock' => env('LOYALTY_EXPIRY_ON_ONE_SERVER', false),
            'chunk_size' => (int) env('LOYALTY_EXPIRY_CHUNK_SIZE', 100),
            'tenant_limit' => (int) env('LOYALTY_EXPIRY_TENANT_LIMIT', 0),
            'log_channel' => env('LOYALTY_EXPIRY_LOG_CHANNEL'),
        ],
    ],
];
