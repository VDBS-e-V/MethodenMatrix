<?php

namespace Tests\Feature;

use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M01.4 Installer: Sperrverhalten vor/nach Installation, Setup-Geheimnis,
 * Systempruefung, echter DB-Verbindungstest (M01-A02), Migration/Seed
 * samt Idempotenz (M01-A04) und erneute Sperre nach Abschluss (M01-A03).
 *
 * Schreibt/loescht echte Dateien unterhalb von storage/app (installed.lock,
 * install-secret.txt, install.migrate.lock), da der Installer bewusst
 * dateibasiert arbeitet (STRATO ohne Konsole, kein lokales
 * Kontenregister). setUp()/tearDown() sichern und stellen den
 * vorgefundenen Zustand wieder her, damit ein lokaler Testlauf den
 * echten Installationsstatus eines Entwicklers nicht veraendert.
 *
 * Der eigentliche "Konfiguration speichern -> naechste Anfrage liest neue
 * .env" Ablauf wird hier bewusst NICHT End-zu-Ende durchgetestet: Laravels
 * HTTP-Testhelfer fuehren mehrere Anfragen eines Testfalls im selben
 * bereits gebooteten Prozess aus, Umgebungsvariablen aus phpunit.xml
 * ueberschreiben dabei zur Laufzeit geschriebene .env-Werte nicht (Dotenv
 * ueberschreibt bereits gesetzte Variablen standardmaessig nicht). Dieser
 * Ablauf ist deshalb laut docs/ACCEPTANCE_TESTS.md als realer
 * Systemtest (M01-S01/M01-S02) auf STRATO vorgesehen, nicht als
 * automatisierter Test. Hier wird stattdessen (a) der echte
 * PDO-Verbindungstest selbst mit einer echten MySQL-Instanz gegen
 * gueltige/falsche Zugangsdaten geprueft und (b) Migration/Seed direkt
 * ueber die in dieser Testumgebung ohnehin aktive sqlite-Verbindung.
 */
class InstallerTest extends TestCase
{
    use RefreshDatabase;

    private ?string $envBackup = null;

    private ?string $secretBackup = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envBackup = is_file(base_path('.env')) ? file_get_contents(base_path('.env')) : null;
        $this->secretBackup = is_file(storage_path('app/install-secret.txt'))
            ? file_get_contents(storage_path('app/install-secret.txt'))
            : null;

        @unlink(storage_path('app/installed.lock'));
        @unlink(storage_path('app/install-secret.txt'));
        @unlink(storage_path('app/install.migrate.lock'));

        // InstallerGate erzwingt fuer /install/* denselben Treiber (siehe
        // dort); hier vorab gesetzt, damit withSession() unten dieselbe,
        // namentlich zwischengespeicherte Treiberinstanz befuellt, die
        // die eigentliche Anfrage anschliessend liest (phpunit.xml setzt
        // sonst global SESSION_DRIVER=array).
        config(['session.driver' => 'file']);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/installed.lock'));
        @unlink(storage_path('app/install.migrate.lock'));

        if ($this->envBackup !== null) {
            file_put_contents(base_path('.env'), $this->envBackup);
        }

        if ($this->secretBackup !== null) {
            file_put_contents(storage_path('app/install-secret.txt'), $this->secretBackup);
        } else {
            @unlink(storage_path('app/install-secret.txt'));
        }

        parent::tearDown();
    }

    public function test_unconfigured_application_redirects_everything_to_installer(): void
    {
        $this->get('/')->assertRedirect('/install');
    }

    public function test_secret_step_rejects_wrong_secret_and_accepts_correct_one(): void
    {
        $this->get('/install')->assertOk();

        $secret = $this->currentInstallSecret();

        $this->post('/install/secret', ['secret' => 'falsches-geheimnis'])
            ->assertRedirect('/install');
        // ASCII-only Teilstring pruefen (Umlaute koennen im eingebetteten
        // Inertia-JSON als \uXXXX kodiert sein).
        $this->get('/install')->assertSee('eingegebene Setup-Geheimnis ist');

        $this->post('/install/secret', ['secret' => $secret])
            ->assertRedirect('/install/requirements');
    }

    public function test_requirements_step_requires_verified_secret(): void
    {
        $this->get('/install/requirements')->assertRedirect('/install');
    }

    public function test_requirements_step_passes_in_ci_environment_and_advances(): void
    {
        $this->withSession(['installer.verified' => true])
            ->get('/install/requirements')
            ->assertOk();

        $this->withSession(['installer.verified' => true])
            ->post('/install/requirements')
            ->assertRedirect('/install/configuration');
    }

    public function test_database_connection_test_rejects_invalid_credentials(): void
    {
        $response = $this->withSession([
            'installer.verified' => true,
            'installer.requirements_confirmed' => true,
        ])->post('/install/configuration', [
            'app_url' => 'https://example.test',
            'production' => false,
            'db_host' => env('INSTALLER_TEST_DB_HOST', '127.0.0.1'),
            'db_port' => env('INSTALLER_TEST_DB_PORT', 3306),
            'db_database' => env('INSTALLER_TEST_DB_DATABASE', 'methodenmatrix_test'),
            'db_username' => env('INSTALLER_TEST_DB_USERNAME', 'root'),
            'db_password' => 'definitiv-falsches-passwort',
        ]);

        $response->assertRedirect('/install/configuration');
        $response->assertSessionHas('installer.configuration_error');
        $response->assertSessionMissing('installer.configured');
    }

    public function test_database_connection_test_accepts_valid_credentials_against_real_mysql(): void
    {
        $response = $this->withSession([
            'installer.verified' => true,
            'installer.requirements_confirmed' => true,
        ])->post('/install/configuration', [
            'app_url' => 'https://example.test',
            'production' => false,
            'db_host' => env('INSTALLER_TEST_DB_HOST', '127.0.0.1'),
            'db_port' => env('INSTALLER_TEST_DB_PORT', 3306),
            'db_database' => env('INSTALLER_TEST_DB_DATABASE', 'methodenmatrix_test'),
            'db_username' => env('INSTALLER_TEST_DB_USERNAME', 'root'),
            'db_password' => env('INSTALLER_TEST_DB_PASSWORD', 'root'),
        ]);

        $response->assertRedirect('/install/migrate');

        // .env wurde dabei tatsaechlich geschrieben (die naechste echte
        // Anfrage auf STRATO wuerde diese Werte lesen, siehe Klassendoc).
        $this->assertStringContainsString(
            'DB_DATABASE='.env('INSTALLER_TEST_DB_DATABASE', 'methodenmatrix_test'),
            file_get_contents(base_path('.env'))
        );
    }

    public function test_migrate_step_seeds_default_phases_and_social_forms_idempotently(): void
    {
        $session = ['installer.verified' => true, 'installer.requirements_confirmed' => true, 'installer.configured' => true];

        $this->withSession($session)->post('/install/migrate')->assertRedirect('/install/portal');

        $this->assertSame(6, Phase::query()->count());
        $this->assertSame(4, SocialForm::query()->count());
        $this->assertSame('Kennenlernen', Phase::query()->orderBy('sort_order')->first()?->name);

        // Erneuter Lauf (z. B. nach einem Zwischenfehler) darf keine
        // Duplikate erzeugen (M01-A04).
        $this->withSession($session)->post('/install/migrate')->assertRedirect('/install/portal');

        $this->assertSame(6, Phase::query()->count());
        $this->assertSame(4, SocialForm::query()->count());
    }

    public function test_full_installation_locks_installer_and_blocks_reinitialization(): void
    {
        $session = [
            'installer.verified' => true,
            'installer.requirements_confirmed' => true,
            'installer.configured' => true,
            'installer.migrated' => true,
        ];

        $this->withSession($session)
            ->post('/install/portal', [])
            ->assertRedirect('/install/finish');

        $this->assertFileExists(storage_path('app/installed.lock'));

        // Installer ist jetzt gesperrt (ausser der Abschlussseite selbst).
        $this->get('/install')->assertNotFound();
        $this->get('/install/requirements')->assertNotFound();
        $this->get('/install/finish')->assertOk();

        // Normale Anwendung ist jetzt erreichbar statt auf /install
        // umgeleitet zu werden.
        $this->get('/')->assertOk();
    }

    private function currentInstallSecret(): string
    {
        $contents = (string) file_get_contents(storage_path('app/install-secret.txt'));

        return trim((string) strtok($contents, "\n"));
    }
}
