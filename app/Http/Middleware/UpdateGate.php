<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Erzwingt für /update/*-Routen den dateibasierten Session-Treiber (M08
 * Browser-Update-Assistent), analog zu App\Http\Middleware\
 * InstallerGate: während eines laufenden Updates (Dateiaustausch,
 * Migrationen) kann die Datenbank-Sitzungstabelle kurzzeitig nicht
 * verfügbar sein. Anders als InstallerGate leitet diese Middleware KEINE
 * anderen Routen um - die Anwendung ist bereits installiert und soll
 * normal weiterlaufen, solange kein Update läuft.
 *
 * Muss wie InstallerGate VOR Illuminate\Session\Middleware\StartSession
 * laufen, damit die Konfigurationsänderung noch greift - deshalb in
 * bootstrap/app.php global per prepend() registriert statt als reines
 * Routen-Middleware (Routen-Middleware läuft erst nach den
 * Gruppen-Middleware der 'web'-Gruppe, zu der StartSession gehört).
 * Prüft den Pfad daher selbst, um nur /update/*-Anfragen zu betreffen.
 */
class UpdateGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('update') || $request->is('update/*')) {
            config(['session.driver' => 'file']);
        }

        return $next($request);
    }
}
