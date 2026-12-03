<?php

use Spatie\Health\ResultStores\JsonFileHealthResultStore;

return [
    /*
     * Store health check results as JSON in storage/app/private/health.json so
     * no extra database table migration is required on dbispconfig.
     */
    'result_stores' => [
        JsonFileHealthResultStore::class => [
            'disk' => 'local',
            'path' => 'health.json',
        ],
    ],

    'notifications' => [
        'enabled' => env('HEALTH_NOTIFICATIONS_ENABLED', false),
        'notifications' => [],
        'throttle_notifications_for_minutes' => 60,
        'throttle_notifications_key' => 'health:latestNotificationSentAt:',
        'only_on_failure' => true,
        'mail' => [
            'to' => env('HEALTH_TO_ADDRESS', ''),
            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'noreply@rivocp.local'),
                'name' => env('MAIL_FROM_NAME', 'RivoCP'),
            ],
        ],
    ],

    'oh_dear_endpoint' => [
        'enabled' => false,
    ],

    'theme' => 'light',
];
