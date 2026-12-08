<?php

use App\Support\Installer\EnvironmentBootstrapper;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Wartungsmodus (M08: automatischer Wartungsmodus waehrend Updates).
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Composer-Autoloader. Auf STRATO wird nur das fertige Paket inkl.
// vendor/ hochgeladen; composer install laeuft ausschliesslich lokal/CI
// (siehe AGENTS.md, ROADMAP.md M01.5).
require __DIR__.'/../vendor/autoload.php';

// Frischer STRATO-Upload ohne Konsole: legt .env mit generiertem APP_KEY
// an, falls noch keine existiert. Laeuft bewusst vor dem eigentlichen
// Laravel-Boot, da ohne gueltigen APP_KEY keine Anfrage (Session-/
// Cookie-Verschluesselung) sicher verarbeitet werden kann (M01.4, siehe
// app/Support/Installer/EnvironmentBootstrapper.php).
EnvironmentBootstrapper::ensureEnvironmentFile(dirname(__DIR__));

(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
