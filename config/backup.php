<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Obergrenze für hochgeladene Sicherungsdateien (Wiederherstellung)
    |--------------------------------------------------------------------------
    */
    'max_restore_size_bytes' => 500 * 1024 * 1024,

    /*
    |--------------------------------------------------------------------------
    | Anhangsverzeichnis für Sicherung/Wiederherstellung
    |--------------------------------------------------------------------------
    |
    | Nur zu Testzwecken überschreibbar (App\Support\Backup\BackupService
    | verwendet in echtem Betrieb immer storage_path('app/protected'));
    | NICHT per .env setzen.
    |
    */
    'protected_disk_root' => null,

];
