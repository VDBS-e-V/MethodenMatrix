<?php

namespace App\Http\Controllers\Installer;

use App\Http\Controllers\Controller;
use App\Support\Installer\EnvFileWriter;
use App\Support\Installer\EnvironmentBootstrapper;
use App\Support\Installer\EnvironmentChecker;
use App\Support\Installer\InstallerLock;
use Database\Seeders\DefaultReferenceDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;
use PDO;
use PDOException;
use Throwable;

/**
 * Browser-Installer (M01.4): Setup-Geheimnis, technische Systempruefung,
 * Anwendungs-/DB-Konfiguration mit Verbindungstest, Migrationen samt
 * Standard-Phasen/-Sozialformen (ohne Beispieldaten), optionale
 * Vereinsportal-Grundkonfiguration, danach Sperre (InstallerGate).
 *
 * Siehe docs/ROADMAP.md (M01), docs/PROJECT_SPEC.md Abschnitt 14,
 * docs/ACCEPTANCE_TESTS.md M01-A01 bis M01-A04.
 */
class InstallerController extends Controller
{
    public function showSecretForm(Request $request): Response|RedirectResponse
    {
        if ($request->session()->get('installer.verified') === true) {
            return redirect()->route('installer.requirements');
        }

        return Inertia::render('Installer/Secret', [
            'error' => $request->session()->get('installer.secret_error'),
        ]);
    }

    public function verifySecret(Request $request): RedirectResponse
    {
        $request->validate(['secret' => ['required', 'string']]);

        $expected = EnvironmentBootstrapper::ensureInstallSecret(base_path());

        if ($expected === null || ! hash_equals($expected, (string) $request->input('secret'))) {
            return redirect()
                ->route('installer.start')
                ->with('installer.secret_error', 'Das eingegebene Setup-Geheimnis ist ungültig.');
        }

        $request->session()->put('installer.verified', true);

        return redirect()->route('installer.requirements');
    }

    public function showRequirements(Request $request): Response|RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.verified')) {
            return redirect()->route('installer.start');
        }

        $checker = new EnvironmentChecker;

        return Inertia::render('Installer/Requirements', [
            'checks' => $checker->run(),
            'allCriticalPassed' => $checker->allCriticalPassed(),
        ]);
    }

    public function confirmRequirements(Request $request): RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.verified')) {
            return redirect()->route('installer.start');
        }

        if (! (new EnvironmentChecker)->allCriticalPassed()) {
            return redirect()->route('installer.requirements');
        }

        $request->session()->put('installer.requirements_confirmed', true);

        return redirect()->route('installer.configuration');
    }

    public function showConfigurationForm(Request $request): Response|RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.requirements_confirmed')) {
            return redirect()->route('installer.requirements');
        }

        return Inertia::render('Installer/Configuration', [
            'defaults' => [
                'app_url' => config('app.url'),
                'db_host' => config('database.connections.mysql.host'),
                'db_port' => (string) config('database.connections.mysql.port'),
                'db_database' => config('database.connections.mysql.database'),
                'db_username' => config('database.connections.mysql.username'),
            ],
            'error' => $request->session()->get('installer.configuration_error'),
        ]);
    }

    public function testAndSaveConfiguration(Request $request): RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.requirements_confirmed')) {
            return redirect()->route('installer.requirements');
        }

        $data = $request->validate([
            'app_url' => ['required', 'url'],
            'production' => ['boolean'],
            'db_host' => ['required', 'string', 'max:255'],
            'db_port' => ['required', 'integer', 'between:1,65535'],
            'db_database' => ['required', 'string', 'max:64'],
            'db_username' => ['required', 'string', 'max:255'],
            'db_password' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $data['db_host'],
                (int) $data['db_port'],
                $data['db_database']
            );

            new PDO($dsn, $data['db_username'], (string) ($data['db_password'] ?? ''), [
                PDO::ATTR_TIMEOUT => 5,
            ]);
        } catch (PDOException $exception) {
            return redirect()
                ->route('installer.configuration')
                ->withInput($request->except('db_password'))
                ->with('installer.configuration_error', $this->friendlyDatabaseError($exception));
        }

        $production = (bool) ($data['production'] ?? false);

        EnvFileWriter::update(base_path('.env'), [
            'APP_URL' => rtrim($data['app_url'], '/'),
            'APP_ENV' => $production ? 'production' : 'local',
            'APP_DEBUG' => $production ? 'false' : 'true',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $data['db_host'],
            'DB_PORT' => (string) $data['db_port'],
            'DB_DATABASE' => $data['db_database'],
            'DB_USERNAME' => $data['db_username'],
            'DB_PASSWORD' => (string) ($data['db_password'] ?? ''),
        ]);

        Artisan::call('config:clear');

        $request->session()->put('installer.configured', true);

        return redirect()->route('installer.migrate');
    }

    public function showMigrate(Request $request): Response|RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.configured')) {
            return redirect()->route('installer.configuration');
        }

        return Inertia::render('Installer/Migrate', [
            'done' => $request->session()->get('installer.migrated', false),
            'error' => $request->session()->get('installer.migrate_error'),
        ]);
    }

    public function runMigrate(Request $request): RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.configured')) {
            return redirect()->route('installer.configuration');
        }

        // Datei-Lock gegen parallele Installationsversuche (M01-A03:
        // "parallele Initialisierung ... keine doppelten Migrationen").
        // migrate selbst ist bereits idempotent; der eindeutige
        // name-Index in phases/social_forms verhindert zusaetzlich
        // Duplikate durch den Seeder (M01-A04: "Standardwerte einmalig").
        $lockHandle = fopen(storage_path('app/install.migrate.lock'), 'c');

        if ($lockHandle === false || ! flock($lockHandle, LOCK_EX)) {
            return redirect()
                ->route('installer.migrate')
                ->with('installer.migrate_error', 'Migration ist bereits durch einen anderen Vorgang gesperrt. Bitte kurz warten und erneut versuchen.');
        }

        try {
            // Kein DB::purge() hier: die DB-Konfiguration wurde im
            // vorigen Schritt in einer EIGENEN HTTP-Anfrage in .env
            // geschrieben, diese Anfrage liest sie beim eigenen Boot
            // bereits frisch (siehe DECISIONS.md M01.4). Ein Purge
            // waere nicht nur unnoetig, sondern zerstoert in Tests die
            // von RefreshDatabase verwaltete sqlite-:memory:-Verbindung.
            Artisan::call('migrate', ['--force' => true]);
            (new DefaultReferenceDataSeeder)->run();
        } catch (Throwable $exception) {
            return redirect()
                ->route('installer.migrate')
                ->with('installer.migrate_error', 'Migration fehlgeschlagen: '.$exception->getMessage());
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }

        $request->session()->put('installer.migrated', true);

        return redirect()->route('installer.portal');
    }

    public function showPortalForm(Request $request): Response|RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.migrated')) {
            return redirect()->route('installer.migrate');
        }

        return Inertia::render('Installer/Portal', [
            'defaults' => [
                'base_url' => config('services.vereinsportal.base_url'),
                'client_id' => config('services.vereinsportal.client_id'),
                'redirect_uri' => config('services.vereinsportal.redirect_uri'),
            ],
        ]);
    }

    public function savePortalConfiguration(Request $request): RedirectResponse
    {
        if (! $this->requireStep($request, 'installer.migrated')) {
            return redirect()->route('installer.migrate');
        }

        $data = $request->validate([
            'base_url' => ['nullable', 'url'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'redirect_uri' => ['nullable', 'url'],
        ]);

        EnvFileWriter::update(base_path('.env'), [
            'VEREINSPORTAL_BASE_URL' => $data['base_url'] ?? '',
            'VEREINSPORTAL_CLIENT_ID' => $data['client_id'] ?? '',
            'VEREINSPORTAL_CLIENT_SECRET' => $data['client_secret'] ?? '',
            'VEREINSPORTAL_REDIRECT_URI' => $data['redirect_uri'] ?? '',
        ]);

        Artisan::call('config:clear');

        return $this->finishInstallation($request);
    }

    public function showFinish(): Response
    {
        return Inertia::render('Installer/Finish', [
            'homeUrl' => route('home'),
        ]);
    }

    private function finishInstallation(Request $request): RedirectResponse
    {
        InstallerLock::markInstalled();
        EnvironmentBootstrapper::invalidateInstallSecret(base_path());

        $request->session()->forget([
            'installer.verified',
            'installer.requirements_confirmed',
            'installer.configured',
            'installer.migrated',
        ]);

        Artisan::call('config:clear');
        Artisan::call('view:clear');

        return redirect()->route('installer.finish');
    }

    private function requireStep(Request $request, string $flag): bool
    {
        return $request->session()->get($flag) === true;
    }

    private function friendlyDatabaseError(PDOException $exception): string
    {
        // Keine Rohausgabe der PDO-Meldung: kann je nach Treiber
        // Verbindungsdetails enthalten (docs/ACCEPTANCE_TESTS.md M01-A02:
        // "verstaendliche Fehler ohne Passwortausgabe").
        return match ((string) $exception->getCode()) {
            '1045' => 'Zugriff verweigert – Benutzername oder Passwort ist falsch.',
            '1049' => 'Die angegebene Datenbank existiert nicht.',
            '2002' => 'Datenbankserver unter Host/Port nicht erreichbar.',
            default => 'Verbindung zur Datenbank fehlgeschlagen. Bitte Zugangsdaten prüfen.',
        };
    }
}
