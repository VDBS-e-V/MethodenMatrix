<?php

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // Geschuetzte Anhaenge/Historie (F-07/F-03): ausserhalb des
        // Webroots, serverseitiger Download statt direktem Dateizugriff
        // (siehe PROJECT_SPEC.md Abschnitt 13/15).
        'protected' => [
            'driver' => 'local',
            'root' => storage_path('app/protected'),
            'visibility' => 'private',
            'throw' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
