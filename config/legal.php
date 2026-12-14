<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Datenschutzerklärung (M08, ROADMAP.md: "Datenschutzverweise")
    |--------------------------------------------------------------------------
    |
    | URL zur echten Datenschutzerklärung des VDBS e. V. (z. B. auf der
    | Vereins-Website oder im Vereinsportal). Die Anwendung selbst verfasst
    | keinen Datenschutztext - das ist eine fachliche/rechtliche
    | Entscheidung des Projektverantwortlichen, keine technische.
    |
    | Solange hier keine URL hinterlegt ist (leer/null), wird der Link in
    | Navigation/Footer nicht angezeigt, statt auf eine nicht existierende
    | Seite zu verweisen. Vor der 1.0.0-Freigabe muss diese Umgebungsvariable
    | gesetzt sein (siehe docs/DECISIONS.md, 2026-12-14).
    |
    */
    'privacy_policy_url' => env('PRIVACY_POLICY_URL'),

];
