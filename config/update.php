<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Öffentlicher Signaturschlüssel (Ed25519)
    |--------------------------------------------------------------------------
    |
    | M08 Browser-Update-Assistent: jedes über /update hochgeladene
    | Release-Paket muss mit dem passenden privaten Schlüssel signiert
    | sein (siehe .github/workflows/release.yml, Schritt
    | "Release-Paket signieren"). Der private Schlüssel liegt NICHT in
    | diesem Repository (AGENTS.md: keine Secrets in Git) - er wurde dem
    | Projektverantwortlichen einmalig übergeben und liegt als
    | GitHub-Actions-Secret UPDATE_SIGNING_PRIVATE_KEY.
    |
    | Der öffentliche Schlüssel ist bewusst fest im Code hinterlegt (nicht
    | per .env konfigurierbar): er ist Teil der Vertrauensbasis selbst -
    | würde er aus einer zur Laufzeit veränderbaren Konfigurationsquelle
    | gelesen, könnte ein Angreifer mit Dateizugriff ihn durch seinen
    | eigenen ersetzen und damit die Signaturprüfung aushebeln.
    |
    */
    'signing_public_key' => '8KI5n7md0HMrGyGTvqiLow1hzBUKOba+1spaSzWlcRo=',

    /*
    |--------------------------------------------------------------------------
    | Obergrenzen für den Paket-Upload
    |--------------------------------------------------------------------------
    */
    'max_package_size_bytes' => 200 * 1024 * 1024,

    /*
    |--------------------------------------------------------------------------
    | Zielverzeichnis für eingespielte Release-Pakete
    |--------------------------------------------------------------------------
    |
    | Nur zu Testzwecken überschreibbar (App\Support\Update\PackageInstaller
    | in echtem Betrieb immer base_path()); NICHT per .env setzen.
    |
    */
    'install_target_path' => null,

];
