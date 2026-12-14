<?php

namespace Tests\Feature\Update;

use App\Modules\ReferenceData\Models\Phase;
use App\Support\Installer\InstallerLock;
use App\Support\Update\MaintenanceMode;
use App\Support\Update\UpdateSecret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * GET /update/sicherung und POST /update/wiederherstellung (M08) auf
 * Controller-/Routen-Ebene. Anhangsverzeichnis wird über
 * config('backup.protected_disk_root') auf ein temporäres Verzeichnis
 * umgelenkt.
 */
class BackupRestoreUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        config(['session.driver' => 'file']);

        $this->workDir = sys_get_temp_dir().'/mm-backup-upload-test-'.uniqid();
        File::ensureDirectoryExists($this->workDir.'/anhaenge');
        config(['backup.protected_disk_root' => $this->workDir.'/anhaenge']);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));
        @unlink(storage_path('app/'.UpdateSecret::SECRET_FILE));
        @unlink(storage_path('framework/down'));
        File::deleteDirectory($this->workDir);
        File::deleteDirectory(storage_path('app/backups'));

        parent::tearDown();
    }

    public function test_download_requires_verified_session(): void
    {
        $this->get('/update/sicherung')->assertRedirect('/update');
    }

    public function test_download_returns_a_zip_file(): void
    {
        $response = $this->withSession(['update.verified' => true])->get('/update/sicherung');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');
    }

    public function test_restore_requires_verified_session(): void
    {
        $zip = UploadedFile::fake()->createWithContent('sicherung.zip', 'irrelevant');

        $this->post('/update/wiederherstellung', ['backup' => $zip])->assertRedirect('/update');
    }

    public function test_restore_replaces_existing_data_and_shows_success(): void
    {
        Phase::factory()->create(['name' => 'Vor der Sicherung']);

        $this->withSession(['update.verified' => true])->get('/update/sicherung')->assertOk();

        // response()->download(...)->deleteFileAfterSend(true) löscht die
        // Datei erst beim tatsächlichen Senden des Response-Inhalts
        // (Symfony BinaryFileResponse::sendContent()); der Testclient
        // ruft das nicht auf, daher liegt die ZIP-Datei hier noch vor.
        $backupFiles = glob(storage_path('app/backups/*.zip'));
        $this->assertNotEmpty($backupFiles, 'Download muss eine ZIP-Datei in storage/app/backups erzeugen.');

        $zipPath = $backupFiles[0];
        $uploadedBackup = UploadedFile::fake()->createWithContent('sicherung.zip', file_get_contents($zipPath));
        @unlink($zipPath);

        Phase::query()->delete();
        Phase::factory()->create(['name' => 'Nach der Sicherung - wird ueberschrieben']);

        $this->withSession(['update.verified' => true])
            ->post('/update/wiederherstellung', ['backup' => $uploadedBackup])
            ->assertRedirect('/update/dashboard');

        $this->assertSame(1, DB::table('phases')->count());
        $this->assertSame('Vor der Sicherung', DB::table('phases')->first()->name);
        $this->assertFalse(MaintenanceMode::isActive());
        $this->assertSame(1, DB::table('system_log_entries')->where('action', 'backup.restored')->count());
    }
}
