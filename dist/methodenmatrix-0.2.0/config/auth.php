<?php

return [

    // Keine lokale Benutzerverwaltung (PROJECT_SPEC.md Abschnitt 1): kein
    // Guard/Provider fuer ein App\Models\User-Modell. Identitaet, Rollen
    // und Qualifikationen kommen ausschliesslich vom Vereinsportal per
    // OIDC (siehe SSO_CONTRACT.md); die Authentifizierung ab M02 laeuft
    // ueber eine eigene Middleware im Modul app/Modules/Auth, nicht ueber
    // Laravels Auth-Guards.
    //
    // Ein voellig leerer Guard-Satz (urspruenglich 'guards' => [],
    // 'defaults.guard' => null) fuehrte bei echtem Produktivbetrieb mit
    // SESSION_DRIVER=database zu einem realen 500er: Illuminate\Session\
    // DatabaseSessionHandler fragt bei jedem Sitzungsschreibvorgang intern
    // ueber Auth::guard() die aktuelle Nutzer-ID ab (fuer die optionale
    // user_id-Spalte der sessions-Tabelle) - ganz unabhaengig davon, ob
    // die Anwendung Laravels Auth ueberhaupt benutzt. Ohne definierten
    // Default-Guard wirft das eine InvalidArgumentException ("Auth guard
    // [] is not defined."). In den Tests ist das nicht aufgefallen, da
    // phpunit.xml dort bewusst SESSION_DRIVER=array setzt (dieser
    // Codepfad wird dort nie erreicht) - siehe DECISIONS.md, Fund beim
    // ersten echten STRATO-Deployment von M02.
    //
    // Fix: ein minimaler 'web'-Guard. Illuminate\Auth\SessionGuard
    // verlangt zwingend einen echten UserProvider (provider => null ist
    // in dieser Laravel-Version kein gueltiger Wert mehr - ein erster
    // Versuch mit provider => null warf beim CI-Lauf einen TypeError),
    // daher App\Modules\Auth\Support\NullUserProvider: liefert
    // konsequent "kein Benutzer" und "ungueltige Zugangsdaten", wird von
    // der Anwendung nirgends aktiv zum Einloggen benutzt (kein
    // Auth::login() o. Ae. im Code). Dient ausschliesslich dazu, dass
    // Laravels interne Auth::guard()-Aufrufe (wie der obige) nicht mehr
    // gegen eine leere Konfiguration laufen. Registriert als Custom-
    // Provider-Treiber 'null' in App\Modules\Auth\AuthServiceProvider.
    // Es bleibt weiterhin keine lokale Benutzerverwaltung vorhanden.
    'defaults' => [
        'guard' => 'web',
        'passwords' => null,
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'none',
        ],
    ],

    'providers' => [
        'none' => [
            'driver' => 'null',
        ],
    ],

    'passwords' => [],

    'password_timeout' => 10800,

];
