<?php

return [

    // Vereinsportal-SSO (OIDC Authorization Code + PKCE S256). Wird in
    // M02 befuellt, siehe SSO_CONTRACT.md fuer den vollstaendigen
    // Vertrag. Basis-URL und Client-Daten sind noch nicht real
    // verfuegbar (O06) und duerfen nicht erfunden werden.
    'vereinsportal' => [
        'base_url' => env('VEREINSPORTAL_BASE_URL'),
        'client_id' => env('VEREINSPORTAL_CLIENT_ID'),
        'client_secret' => env('VEREINSPORTAL_CLIENT_SECRET'),
        'redirect_uri' => env('VEREINSPORTAL_REDIRECT_URI'),
    ],

];
