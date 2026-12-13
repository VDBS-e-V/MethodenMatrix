<?php

return [

    // Zentrale Inaktivitaets-/Sitzungsvorgaben kommen vom Vereinsportal
    // (VP-04); keine eigene abweichende Inaktivitaetsvorgabe in
    // MethodenMatrix (siehe SSO_CONTRACT.md). 'lifetime' ist hier nur das
    // lokale Cookie-Housekeeping, nicht die massgebliche Sitzungsdauer.
    'driver' => env('SESSION_DRIVER', 'database'),

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => false,

    'encrypt' => env('SESSION_ENCRYPT', true),

    'files' => storage_path('framework/sessions'),

    'connection' => env('SESSION_CONNECTION'),

    'table' => env('SESSION_TABLE', 'sessions'),

    'store' => env('SESSION_STORE'),

    'lottery' => [2, 100],

    // Session-ID nach Login erneuern (SSO_CONTRACT.md: "Session-ID nach
    // Login erneuern"); Laravel regeneriert serverseitig bei
    // Authentifizierungsereignissen.
    'cookie' => env(
        'SESSION_COOKIE',
        'methodenmatrix_session'
    ),

    'path' => '/',

    'domain' => env('SESSION_DOMAIN'),

    // HTTPS verbindlich (PROJECT_SPEC.md Abschnitt 15).
    'secure' => env('SESSION_SECURE_COOKIE', true),

    'http_only' => true,

    'same_site' => 'lax',

    'partitioned' => false,

];
