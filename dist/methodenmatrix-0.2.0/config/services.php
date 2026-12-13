<?php

return [

    // Vereinsportal-SSO (OIDC Authorization Code + PKCE S256), M02, siehe
    // SSO_CONTRACT.md fuer den vollstaendigen Vertrag. Basis-URL und
    // Client-Daten sind noch nicht real verfuegbar (O06) und duerfen nicht
    // erfunden werden; der Client muss im Portal (Admins > Anbindungen)
    // erst angelegt werden, bevor diese Werte eingetragen werden koennen.
    'vereinsportal' => [
        'base_url' => env('VEREINSPORTAL_BASE_URL'),
        'client_id' => env('VEREINSPORTAL_CLIENT_ID'),
        'client_secret' => env('VEREINSPORTAL_CLIENT_SECRET'),
        'redirect_uri' => env('VEREINSPORTAL_REDIRECT_URI'),
        // Minimale Scopes beim Login (SSO_CONTRACT.md, "Client und
        // Authentifizierung"); qualifications.catalog.read wird separat
        // nur fuer den Katalogabruf (M04) angefordert, nicht bei jedem
        // Login.
        'scopes' => 'openid profile roles qualifications',
    ],

];
