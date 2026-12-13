<?php

namespace App\Http\Controllers\Update;

use App\Http\Controllers\Controller;
use App\Support\SystemLog\SystemLogger;
use App\Support\Update\PendingMigrationsInspector;
use App\Support\Update\UpdateSecret;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Browser-Update-Assistent (M08, ROADMAP.md): ausstehende Migrationen
 * ohne Konsolenzugriff nachziehen, Wartungsmodus, technische
 * Kurzübersicht. Zugangsgeheimnis analog zum Installer (App\Http\
 * Controllers\Installer\InstallerController), aber wiederverwendbar
 * statt nach einmaliger Nutzung gesperrt (siehe App\Support\Update\
 * UpdateSecret).
 *
 * Das Einspielen signierter Release-Pakete (ZIP-Upload, Ed25519-
 * Signaturprüfung, Dateiaustausch) folgt als eigener, in sich
 * abgeschlossener Unterschritt (siehe docs/PROGRESS.md M08).
 */
class UpdateController extends Controller
{
    public function showSecretForm(Request $request): Response
    {
        return Inertia::render('Update/Secret', [
            'error' => $request->session()->get('update.secret_error'),
        ]);
    }

    public function verifySecret(Request $request): RedirectResponse
    {
        $request->validate(['secret' => ['required', 'string']]);

        if (! UpdateSecret::verify((string) $request->input('secret'))) {
            return redirect()
                ->route('update.start')
                ->with('update.secret_error', 'Das eingegebene Update-Geheimnis ist ungültig.');
        }

        $request->session()->put('update.verified', true);

        return redirect()->route('update.dashboard');
    }

    public function showDashboard(Request $request): Response|RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        return Inertia::render('Update/Dashboard', [
            'version' => $this->currentVersion(),
            'phpVersion' => PHP_VERSION,
            'maintenanceMode' => app()->isDownForMaintenance(),
            'migrateError' => $request->session()->get('update.migrate_error'),
            'pendingMigrations' => PendingMigrationsInspector::pending(),
            'diskFreeBytes' => @disk_free_space(base_path()) ?: null,
            'recentLog' => DB::table('system_log_entries')
                ->orderByDesc('created_at')
                ->limit(20)
                ->get(['level', 'action', 'message', 'created_at'])
                ->map(fn ($row) => [
                    'level' => $row->level,
                    'action' => $row->action,
                    'message' => $row->message,
                    'createdAt' => $row->created_at,
                ]),
        ]);
    }

    public function runPendingMigrations(Request $request): RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        $pendingBefore = PendingMigrationsInspector::pending();

        if ($pendingBefore === []) {
            return redirect()->route('update.dashboard');
        }

        try {
            Artisan::call('migrate', ['--force' => true]);

            SystemLogger::info(
                'migrations.run',
                sprintf('%d ausstehende Migration(en) über den Update-Assistenten ausgeführt.', count($pendingBefore)),
                ['migrations' => $pendingBefore]
            );
        } catch (Throwable $exception) {
            SystemLogger::error(
                'migrations.run.failed',
                'Ausführung ausstehender Migrationen fehlgeschlagen: '.$exception->getMessage(),
                ['migrations' => $pendingBefore]
            );

            return redirect()
                ->route('update.dashboard')
                ->with('update.migrate_error', 'Migration fehlgeschlagen: '.$exception->getMessage());
        }

        return redirect()->route('update.dashboard');
    }

    /**
     * Aktiviert den Wartungsmodus mit Laravels dokumentiertem
     * Secret-Bypass (`php artisan down --secret=...`, siehe Laravel-Doku
     * "Maintenance Mode"): das Update-Geheimnis selbst dient als
     * Bypass-Token, damit /update/* während der Wartung erreichbar
     * bleibt. Der Aufruf der Bypass-URL setzt ein Cookie und leitet laut
     * Laravels eigener Middleware anschließend auf "/" weiter - von dort
     * muss /update/dashboard einmalig erneut aufgerufen werden (das
     * Cookie ist dann bereits gesetzt). Eine selbst nachgebaute
     * Ausnahmeliste für /update/* wäre fragiler als dieser offizielle,
     * stabile Mechanismus.
     */
    public function enableMaintenanceMode(Request $request): RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        if (! app()->isDownForMaintenance()) {
            Artisan::call('down', ['--secret' => UpdateSecret::ensure(), '--retry' => 60]);
            SystemLogger::info('maintenance.enabled', 'Wartungsmodus über den Update-Assistenten aktiviert.');
        }

        return redirect('/'.UpdateSecret::ensure());
    }

    public function disableMaintenanceMode(Request $request): RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
            SystemLogger::info('maintenance.disabled', 'Wartungsmodus über den Update-Assistenten deaktiviert.');
        }

        return redirect()->route('update.dashboard');
    }

    private function verified(Request $request): bool
    {
        return $request->session()->get('update.verified') === true;
    }

    private function currentVersion(): string
    {
        $path = base_path('VERSION');

        return is_file($path) ? trim((string) file_get_contents($path)) : 'unbekannt';
    }
}
