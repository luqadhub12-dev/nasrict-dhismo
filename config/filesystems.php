<?php

return [
    'default' => env('FILESYSTEM_DISK', 'local'),
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
        ],
        // Keep private registration photos on a mounted persistent path in production.
        // Render can set NASRICT_PRIVATE_STORAGE_PATH=/var/data/nasrict-private.
        'private' => [
            'driver' => 'local',
            'root' => env('NASRICT_PRIVATE_STORAGE_PATH', storage_path('app/private')),
            'serve' => true,
            'throw' => false,
        ],
        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/') . '/storage',
            'visibility' => 'public',
            'throw' => false,
        ],
    ],
    'links' => [public_path('storage') => storage_path('app/public')],
];
