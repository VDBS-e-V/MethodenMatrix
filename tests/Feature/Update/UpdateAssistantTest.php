<?php

namespace Tests\Feature\Update;

use App\Support\Installer\InstallerLock;
use App\Support\SystemLog\SystemLogger;
use App\Support\Update\UpdateSecret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Browser-Update-Assistent (M08, ROADMAP.md): Zugangsgeheimnis,
 * ausstehende Migrationen ausführen, Wartungsmodus, Systemprotokoll.
 * Deckt bewusst NICHT das Einspielen signierter Release-Pakete ab (eigener
 * Unterschritt, siehe docs/PROGRESS.md).
 */
class UpdateAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        config(['session.driver' => 'file']);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));
        @unlink(storage_path('app/'.UpdateSecret::SECRET_FILE));
        @unlink(storage_path('framework/down'));

        parent::tearDown();
    }

    public function test_secret_form_rejects_wrong_secret_and_accepts_correct_one(): void
    {
        $this->get('/update')->assertOk();

        $secret = $this->currentUpdateSecret();

        $this->post('/update/secret', ['secret' => 'falsches-geheimnis'])
            ->assertRedirect('/update');
        $this->get('/update')->assertSee('Update-Geheimnis ist');

        $this->post('/update/secret', ['secret' => $secret])
            ->assertRedirect('/update/dashboard');
    }

    public function test_update_secret_stays_valid_after_use_unlike_install_secret(): void
    {
        $secret = $this->currentUpdateSecret();

        $this->post('/update/secret', ['secret' => $secret])->assertRedirect('/update/dashboard');

        // Zweite Verwendung desselben Geheimnisses muss weiterhin
        // funktionieren (im Unterschied zum Installer-Setup-Geheimnis).
        $this->post('/update/secret', ['secret' => $secret])->assertRedirect('/update/dashboard');
    }

    public function test_dashboard_requires_verified_session(): void
    {
        $this->get('/update/dashboard')->assertRedirect('/update');
    }

    public function test_dashboard_lists_pending_migrations_and_running_them_clears_the_list(): void
    {
        // RefreshDatabase hat bereits ALLE echten Migrationen inkl.
        // attachment_settings ausgeführt. Um "ausstehend" realistisch zu
        // simulieren (physische Tabelle UND migrations-Eintrag fehlen,
        // wie auf der Produktivinstanz), wird hier gezielt die letzte,
        // abhängigkeitsfreie Migration (attachment_settings - keine
        // andere Tabelle referenziert sie per Fremdschlüssel) wieder
        // entfernt.
        DB::table('migrations')->where('migration', '2026_12_13_000012_create_attachment_settings_table')->delete();
        Schema::dropIfExists('attachment_settings');

        $session = ['update.verified' => true];

        $response = $this->withSession($session)->get('/update/dashboard');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->where('pendingMigrations', ['2026_12_13_000012_create_attachment_settings_table'])
        );

        $this->withSession($session)->post('/update/migrations/run')->assertRedirect('/update/dashboard');

        $this->assertTrue(Schema::hasTable('attachment_settings'));
        $this->assertSame(1, DB::table('attachment_settings')->count(), 'Standarddatenzeile der Migration muss erneut angelegt werden.');

        $afterResponse = $this->withSession($session)->get('/update/dashboard');
        $afterResponse->assertInertia(fn ($page) => $page->where('pendingMigrations', []));

        $this->assertSame(
            1,
            DB::table('system_log_entries')->where('action', 'migrations.run')->count(),
            'Die ausgeführte Migration muss im Systemprotokoll vermerkt werden.'
        );
    }

    /**
     * M08 (erweiterte technische Systemübersicht): Datenbankstatus,
     * dieselbe Umgebungsprüfung wie der Installer (inkl. der für
     * Paketsignaturen benötigten sodium-Erweiterung) und Zeitpunkt der
     * letzten Datensicherung (noch keine vorhanden -> null).
     */
    public function test_dashboard_exposes_database_status_environment_checks_and_last_backup(): void
    {
        $session = ['update.verified' => true];

        $response = $this->withSession($session)->get('/update/dashboard');

        $response->assertInertia(fn ($page) => $page
            ->where('databaseOk', true)
            ->where('lastBackupAt', null)
            ->has('environmentChecks')
        );

        $checks = collect($response->viewData('page')['props']['environmentChecks']);
        $this->assertTrue(
            $checks->contains(fn ($check) => $check['id'] === 'ext_sodium'),
            'Die für Paketsignaturen benötigte sodium-Erweiterung muss geprüft werden.'
        );
        $this->assertTrue(
            $checks->every(fn ($check) => array_key_exists('passed', $check) && array_key_exists('critical', $check)),
            'Jeder Prüfpunkt muss passed/critical liefern.'
        );
    }

    public function test_dashboard_reports_timestamp_of_most_recent_backup_file(): void
    {
        $backupDir = storage_path('app/backups');
        @mkdir($backupDir, 0755, true);
        file_put_contents($backupDir.'/methodenmatrix-backup-alt.zip', 'alt');
        touch($backupDir.'/methodenmatrix-backup-alt.zip', time() - 3600);
        file_put_contents($backupDir.'/methodenmatrix-backup-neu.zip', 'neu');
        touch($backupDir.'/methodenmatrix-backup-neu.zip', time() - 60);

        try {
            $response = $this->withSession(['update.verified' => true])->get('/update/dashboard');

            $lastBackupAt = $response->viewData('page')['props']['lastBackupAt'];
            $this->assertNotNull($lastBackupAt);
            $this->assertEqualsWithDelta(time() - 60, strtotime($lastBackupAt), 2);
        } finally {
            @unlink($backupDir.'/methodenmatrix-backup-alt.zip');
            @unlink($backupDir.'/methodenmatrix-backup-neu.zip');
        }
    }

    public function test_maintenance_mode_can_be_enabled_and_disabled(): void
    {
        $session = ['update.verified' => true];

        $this->assertFalse(app()->isDownForMaintenance());

        $this->withSession($session)->post('/update/maintenance/enable')->assertRedirect();
        $this->assertTrue(app()->isDownForMaintenance());

        // Mit aktivem Wartungsmodus blockiert Laravels eigene
        // PreventRequestsDuringMaintenance-Middleware JEDE Anfrage ohne
        // den Bypass-Cookie (503), auch /update/*. Genau wie ein echter
        // Browser zuerst den in UpdateController::enableMaintenanceMode()
        // dokumentierten Geheimnis-Bypass aufrufen muss, holt der Test
        // sich hier den von Laravel gesetzten Cookie und sendet ihn mit
        // der eigentlichen Anfrage mit - statt den Cookie-Namen/-Wert
        // selbst nachzubauen.
        $bypassResponse = $this->get('/'.UpdateSecret::ensure());
        $bypassResponse->assertRedirect('/');
        $bypassCookie = $bypassResponse->headers->getCookies()[0] ?? null;
        $this->assertNotNull($bypassCookie, 'Laravel hat beim Geheimnis-Bypass keinen Cookie gesetzt.');

        $this->withUnencryptedCookie($bypassCookie->getName(), (string) $bypassCookie->getValue())
            ->withSession($session)
            ->post('/update/maintenance/disable')
            ->assertRedirect('/update/dashboard');
        $this->assertFalse(app()->isDownForMaintenance());

        $this->assertSame(1, DB::table('system_log_entries')->where('action', 'maintenance.enabled')->count());
        $this->assertSame(1, DB::table('system_log_entries')->where('action', 'maintenance.disabled')->count());
    }

    public function test_system_log_purges_entries_older_than_ninety_days(): void
    {
        DB::table('system_log_entries')->insert([
            'level' => 'info',
            'action' => 'test.old',
            'message' => 'Alter Eintrag',
            'context' => null,
            'created_at' => now()->subDays(91),
        ]);

        SystemLogger::info('test.new', 'Neuer Eintrag');

        $this->assertSame(0, DB::table('system_log_entries')->where('action', 'test.old')->count());
        $this->assertSame(1, DB::table('system_log_entries')->where('action', 'test.new')->count());
    }

    private function currentUpdateSecret(): string
    {
        return UpdateSecret::ensure();
    }
}
