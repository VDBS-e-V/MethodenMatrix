<?php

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

(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
