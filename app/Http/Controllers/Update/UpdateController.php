<?php

namespace App\Http\Controllers\Update;

use App\Http\Controllers\Controller;
use App\Support\Backup\BackupService;
use App\Support\Backup\RestoreFailed;
use App\Support\Installer\EnvironmentChecker;
use App\Support\SystemLog\SystemLogger;
use App\Support\Update\MaintenanceMode;
use App\Support\Update\PackageInstallationFailed;
use App\Support\Update\PackageInstaller;
use App\Support\Update\PackageVerifier;
use App\Support\Update\PendingMigrationsInspector;
use App\Support\Update\UpdateSecret;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Browser-Update-Assistent (M08, ROADMAP.md): ausstehende Migrationen
 * ohne Konsolenzugriff nachziehen, Wartungsmodus, technische
 * Kurzübersicht, signierte Release-Pakete einspielen, manuelle
 * Datensicherung und Wiederherstellung. Zugangsgeheimnis analog zum
 * Installer (App\Http\Controllers\Installer\InstallerController), aber
 * wiederverwendbar statt nach einmaliger Nutzung gesperrt (siehe
 * App\Support\Update\UpdateSecret).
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
            'databaseOk' => $this->databaseReachable(),
            'environmentChecks' => (new EnvironmentChecker())->run(),
            'lastBackupAt' => $this->lastBackupAt(),
            'packageError' => $request->session()->get('update.package_error'),
            'packageSuccess' => $request->session()->get('update.package_success'),
            'restoreError' => $request->session()->get('update.restore_error'),
            'restoreSuccess' => $request->session()->get('update.restore_success'),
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

        if (! MaintenanceMode::isActive()) {
            MaintenanceMode::enable();
            SystemLogger::info('maintenance.enabled', 'Wartungsmodus über den Update-Assistenten aktiviert.');
        }

        return redirect('/'.UpdateSecret::ensure());
    }

    public function disableMaintenanceMode(Request $request): RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        if (MaintenanceMode::isActive()) {
            MaintenanceMode::disable();
            SystemLogger::info('maintenance.disabled', 'Wartungsmodus über den Update-Assistenten deaktiviert.');
        }

        return redirect()->route('update.dashboard');
    }

    /**
     * Nimmt ein signiertes Release-Paket entgegen (ZIP + separate,
     * Base64-kodierte Ed25519-Signaturdatei), prüft die Signatur gegen
     * config('update.signing_public_key') und spielt das Paket bei
     * gültiger Signatur sofort ein (App\Support\Update\PackageInstaller).
     * Bei ungültiger Signatur wird NICHTS entpackt oder verändert.
     */
    public function uploadPackage(Request $request): RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        $request->validate([
            'package' => ['required', 'file', 'mimes:zip', 'max:'.(int) (config('update.max_package_size_bytes') / 1024)],
            'signature' => ['required', 'file', 'max:10'],
        ]);

        $packageFile = $request->file('package');
        $signatureFile = $request->file('signature');

        $packageContents = file_get_contents($packageFile->getRealPath());
        $signature = file_get_contents($signatureFile->getRealPath());

        if (! PackageVerifier::verify($packageContents, $signature)) {
            SystemLogger::error('update.package_upload.invalid_signature', 'Hochgeladenes Release-Paket hat eine ungültige oder fehlende Signatur - NICHT eingespielt.');

            return redirect()->route('update.dashboard')
                ->with('update.package_error', 'Die Signatur des Pakets ist ungültig. Das Paket wurde NICHT eingespielt.');
        }

        $stagingDirectory = storage_path('app/update-staging/'.Str::random(16));
        $packagePath = $stagingDirectory.'.zip';
        File::ensureDirectoryExists(dirname($packagePath));
        file_put_contents($packagePath, $packageContents);

        try {
            (new PackageInstaller((string) config('update.install_target_path')))->install($packagePath, $stagingDirectory);
        } catch (PackageInstallationFailed $exception) {
            return redirect()->route('update.dashboard')->with(
                'update.package_error',
                sprintf(
                    'Einspielen in Phase "%s" fehlgeschlagen: %s Die Anwendung bleibt im Wartungsmodus. '
                    .'Bitte die zuletzt erstellte Datensicherung bereithalten und den Vorgang manuell prüfen.',
                    $exception->stage,
                    $exception->getMessage()
                )
            );
        } finally {
            @unlink($packagePath);
        }

        SystemLogger::info('update.package_install.succeeded', 'Release-Paket erfolgreich eingespielt und Migrationen ausgeführt.');

        return redirect()->route('update.dashboard')
            ->with('update.package_success', 'Release-Paket wurde erfolgreich eingespielt.');
    }

    /**
     * Erzeugt eine neue Datensicherung (DB-Zeilen aller fachlichen
     * Tabellen + Anhänge, siehe App\Support\Backup\BackupService) und
     * liefert sie direkt als Download aus.
     */
    public function downloadBackup(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        $zipPath = (new BackupService((string) config('backup.protected_disk_root')))->create();

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    /**
     * Spielt eine hochgeladene Datensicherung ein: ersetzt sämtliche
     * fachlichen Tabellen und alle Anhänge durch den Stand der
     * Sicherung. Destruktiv und bewusst nicht rückgängig zu machen -
     * der Assistent weist im Formular darauf hin, vor dem Hochladen
     * selbst eine aktuelle Sicherung zu ziehen.
     */
    public function restoreBackup(Request $request): RedirectResponse
    {
        if (! $this->verified($request)) {
            return redirect()->route('update.start');
        }

        $request->validate([
            'backup' => ['required', 'file', 'mimes:zip', 'max:'.(int) (config('backup.max_restore_size_bytes') / 1024)],
        ]);

        $backupFile = $request->file('backup');
        $backupPath = storage_path('app/backup-uploads/'.Str::random(16).'.zip');
        File::ensureDirectoryExists(dirname($backupPath));
        File::copy($backupFile->getRealPath(), $backupPath);

        try {
            (new BackupService((string) config('backup.protected_disk_root')))->restore($backupPath);
        } catch (RestoreFailed $exception) {
            return redirect()->route('update.dashboard')->with(
                'update.restore_error',
                sprintf(
                    'Wiederherstellung in Phase "%s" fehlgeschlagen: %s Die Anwendung bleibt im Wartungsmodus.',
                    $exception->stage,
                    $exception->getMessage()
                )
            );
        } finally {
            @unlink($backupPath);
        }

        return redirect()->route('update.dashboard')
            ->with('update.restore_success', 'Wiederherstellung abgeschlossen.');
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

    /**
     * Erweiterte technische Systemübersicht (M08, ROADMAP.md): prüft die
     * konfigurierte Datenbankverbindung mit einer echten Anfrage statt nur
     * die Konfiguration zu lesen - ein falsches Passwort oder ein
     * unerreichbarer DB-Host fallen so direkt im Dashboard auf, nicht erst
     * beim nächsten Seitenaufruf der Anwendung.
     */
    private function databaseReachable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Zeitpunkt der letzten Datensicherung (M08): liest nur das
     * Dateisystem (keine eigene Historie/Tabelle nötig), damit sich
     * Administration und Projektverantwortlicher auf einen Blick
     * vergewissern können, dass regelmäßig gesichert wird - ohne dafür ins
     * Systemprotokoll wechseln zu müssen.
     */
    private function lastBackupAt(): ?string
    {
        $files = glob(storage_path('app/backups/*.zip')) ?: [];

        if ($files === []) {
            return null;
        }

        $latest = max(array_map('filemtime', $files));

        return $latest === false ? null : date(DATE_ATOM, $latest);
    }
}
