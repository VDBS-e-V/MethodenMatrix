<?php

namespace App\Http\Middleware;

use App\Support\Installer\EnvironmentBootstrapper;
use App\Support\Installer\InstallerLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Leitet die gesamte Anwendung auf den Installer um, solange noch keine
 * storage/app/installed.lock existiert (M01.4); sperrt umgekehrt den
 * Installer selbst, sobald installiert wurde – keine erneute
 * Initialisierung (docs/ACCEPTANCE_TESTS.md M01-A03). "/install/finish"
 * bleibt als rein informative Abschlussseite ausgenommen.
 *
 * Erzwingt fuer Installer-Routen zusaetzlich den dateibasierten
 * Session-Treiber: vor Abschluss der Installation steht keine Datenbank
 * zur Verfuegung, der Standardtreiber ist aber 'database' (siehe
 * config/session.php).
 */
class InstallerGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $isInstallerRoute = $request->is('install') || $request->is('install/*');

        if ($isInstallerRoute) {
            $isFinishRoute = $request->is('install/finish');

            if (InstallerLock::isInstalled()) {
                if (! $isFinishRoute) {
                    abort(404);
                }

                return $next($request);
            }

            EnvironmentBootstrapper::ensureInstallSecret(base_path());
            config(['session.driver' => 'file']);

            return $next($request);
        }

        if (! InstallerLock::isInstalled()) {
            return redirect()->route('installer.start');
        }

        return $next($request);
    }
}
