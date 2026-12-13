<?php

return [

    'name' => env('APP_NAME', 'MethodenMatrix'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'timezone' => 'Europe/Berlin',

    'locale' => 'de',

    'fallback_locale' => 'de',

    'faker_locale' => 'de_DE',

    // Installer generiert diesen Schluessel einmalig (M01.4); keine
    // Secrets im Repository.
    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    'maintenance' => [
        'driver' => 'file',
    ],

];
