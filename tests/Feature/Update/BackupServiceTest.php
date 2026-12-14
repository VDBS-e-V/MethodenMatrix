<?php

namespace Tests\Feature\Update;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Support\Backup\BackupService;
use App\Support\Backup\RestoreFailed;
use App\Support\Update\MaintenanceMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * App\Support\Backup\BackupService (M08, manuelle Datensicherung und
 * Wiederherstellung). Lenkt das Anhangsverzeichnis über
 * config('backup.protected_disk_root') auf ein temporäres Verzeichnis
 * um - niemals auf den echten storage_path('app/protected') der
 * Testumgebung.
 */
class BackupServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir().'/mm-backup-test-'.uniqid();
        File::ensureDirectoryExists($this->workDir.'/anhaenge');
        config(['backup.protected_disk_root' => $this->workDir.'/anhaenge']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDir);
        @unlink(storage_path('framework/down'));

        parent::tearDown();
    }

    public function test_create_contains_all_rows_and_attachments_then_restore_reproduces_them(): void
    {
        $phase = Phase::factory()->create(['name' => 'Einstieg']);
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create(['phase_id' => $phase->id, 'title' => 'Blitzlichtrunde']);
        file_put_contents($this->workDir.'/anhaenge/beispiel.pdf', 'fake-pdf-inhalt');

        $service = new BackupService($this->workDir.'/anhaenge');
        $zipPath = $service->create();

        $this->assertFileExists($zipPath);

        $zip = new ZipArchive;
        $zip->open($zipPath);
        $this->assertNotFalse($zip->locateName('manifest.json'));
        $this->assertNotFalse($zip->locateName('database.json'));
        $this->assertNotFalse($zip->locateName('attachments/beispiel.pdf'));
        $zip->close();

        // Daten verändern, um die Wiederherstellung sichtbar zu machen.
        MethodVersion::query()->update(['title' => 'MANIPULIERT']);
        unlink($this->workDir.'/anhaenge/beispiel.pdf');

        $service->restore($zipPath);

        $this->assertSame('Blitzlichtrunde', MethodVersion::query()->first()->title);
        $this->assertFileExists($this->workDir.'/anhaenge/beispiel.pdf');
        $this->assertSame('fake-pdf-inhalt', file_get_contents($this->workDir.'/anhaenge/beispiel.pdf'));
        $this->assertFalse(MaintenanceMode::isActive());

        @unlink($zipPath);
    }

    public function test_backup_includes_historical_method_versions(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->expiredHistorical()->for($method)->create(['title' => 'Alter Stand']);

        $zipPath = (new BackupService($this->workDir.'/anhaenge'))->create();

        $zip = new ZipArchive;
        $zip->open($zipPath);
        $database = json_decode($zip->getFromName('database.json'), true);
        $zip->close();

        $titles = array_column($database['method_versions'], 'title');
        $this->assertContains('Alter Stand', $titles, 'Historische Stände müssen Teil der Sicherung sein.');

        @unlink($zipPath);
    }

    public function test_restoring_an_invalid_zip_fails_and_keeps_maintenance_mode_active(): void
    {
        $invalidZip = $this->workDir.'/kaputt.zip';
        file_put_contents($invalidZip, 'kein echtes ZIP');

        $this->expectException(RestoreFailed::class);

        try {
            (new BackupService($this->workDir.'/anhaenge'))->restore($invalidZip);
        } finally {
            $this->assertTrue(MaintenanceMode::isActive());
        }
    }

    public function test_restoring_a_zip_without_database_json_fails(): void
    {
        $zipPath = $this->workDir.'/unvollstaendig.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);
        $zip->addFromString('manifest.json', json_encode(['version' => 'x', 'created_at' => 'x', 'tables' => []]));
        $zip->close();

        $this->expectException(RestoreFailed::class);
        $this->expectExceptionMessage('database.json');

        (new BackupService($this->workDir.'/anhaenge'))->restore($zipPath);
    }

    public function test_sessions_and_migrations_tables_are_never_part_of_the_backup(): void
    {
        $zipPath = (new BackupService($this->workDir.'/anhaenge'))->create();

        $zip = new ZipArchive;
        $zip->open($zipPath);
        $database = json_decode($zip->getFromName('database.json'), true);
        $zip->close();

        $this->assertArrayNotHasKey('sessions', $database);
        $this->assertArrayNotHasKey('migrations', $database);

        @unlink($zipPath);
    }

    public function test_restore_does_not_leave_duplicate_rows_behind(): void
    {
        Phase::factory()->create(['name' => 'Phase A']);

        $zipPath = (new BackupService($this->workDir.'/anhaenge'))->create();
        $countBefore = DB::table('phases')->count();

        (new BackupService($this->workDir.'/anhaenge'))->restore($zipPath);

        $this->assertSame($countBefore, DB::table('phases')->count(), 'Wiederherstellung darf Zeilen nicht duplizieren (TRUNCATE vor erneutem Einfügen).');

        @unlink($zipPath);
    }
}
