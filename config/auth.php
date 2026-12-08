<?php

return [

    // Keine lokale Benutzerverwaltung (PROJECT_SPEC.md Abschnitt 1): kein
    // Guard/Provider fuer ein App\Models\User-Modell. Identitaet, Rollen
    // und Qualifikationen kommen ausschliesslich vom Vereinsportal per
    // OIDC (siehe SSO_CONTRACT.md); die Authentifizierung ab M02 laeuft
    // ueber eine eigene Middleware im Modul app/Modules/Auth, nicht ueber
    // Laravels Auth-Guards.
    'defaults' => [
        'guard' => null,
        'passwords' => null,
    ],

    'guards' => [],

    'providers' => [],

    'passwords' => [],

    'password_timeout' => 10800,

];
