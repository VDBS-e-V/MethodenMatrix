<?php

namespace Tests\Feature\Update;

use App\Support\Update\MaintenanceMode;
use App\Support\Update\PackageInstallationFailed;
use App\Support\Update\PackageInstaller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * App\Support\Update\PackageInstaller (M08, signierte Release-Pakete
 * einspielen). Arbeitet bewusst NIE gegen base_path() der echten
 * Testumgebung (das wäre der CI-Checkout selbst!), sondern gegen ein
 * eigenes, temporäres Zielverzeichnis - siehe Konstruktorargument
 * $targetBasePath.
 */
class PackageInstallerTest extends TestCase
{
    use RefreshDatabase;

    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir().'/mm-package-installer-test-'.uniqid();
        File::ensureDirectoryExists($this->workDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDir);
        @unlink(storage_path('framework/down'));

        parent::tearDown();
    }

    public function test_installs_package_files_over_an_existing_target_and_runs_migrations(): void
    {
        $target = $this->workDir.'/ziel';
        File::ensureDirectoryExists($target.'/app');
        file_put_contents($target.'/app/alt.txt', 'alte Version');
        file_put_contents($target.'/VERSION', '0.1.0');

        $packageZip = $this->buildPackageZip('0.2.0', [
            'app/neu.txt' => 'neue Version',
            'VERSION' => '0.2.0',
        ]);

        $this->assertFalse(MaintenanceMode::isActive());

        (new PackageInstaller($target))->install($packageZip, $this->workDir.'/staging');

        $this->assertSame('neue Version', file_get_contents($target.'/app/neu.txt'));
        $this->assertSame('alte Version', file_get_contents($target.'/app/alt.txt'), 'Vorhandene, im Paket nicht enthaltene Dateien dürfen nicht gelöscht werden.');
        $this->assertSame('0.2.0', trim((string) file_get_contents($target.'/VERSION')));
        $this->assertFalse(MaintenanceMode::isActive(), 'Nach erfolgreichem Einspielen muss der Wartungsmodus wieder deaktiviert sein.');
        $this->assertDirectoryDoesNotExist($this->workDir.'/staging', 'Staging-Verzeichnis muss nach Erfolg aufgeräumt werden.');
    }

    public function test_package_without_exactly_one_root_directory_fails_and_keeps_maintenance_mode_active(): void
    {
        $packageZip = $this->workDir.'/kaputt.zip';
        $zip = new ZipArchive;
        $zip->open($packageZip, ZipArchive::CREATE);
        $zip->addFromString('ohne-wurzelverzeichnis.txt', 'ungueltiges Paketlayout');
        $zip->close();

        $target = $this->workDir.'/ziel';
        File::ensureDirectoryExists($target);

        $this->expectException(PackageInstallationFailed::class);

        try {
            (new PackageInstaller($target))->install($packageZip, $this->workDir.'/staging');
        } finally {
            $this->assertTrue(MaintenanceMode::isActive(), 'Bei einem Fehlschlag darf der Wartungsmodus NICHT automatisch deaktiviert werden (siehe docs/DECISIONS.md O15).');
        }
    }

    public function test_rejects_zip_slip_path_traversal_entries(): void
    {
        $packageZip = $this->workDir.'/bösartig.zip';
        $zip = new ZipArchive;
        $zip->open($packageZip, ZipArchive::CREATE);
        $zip->addFromString('methodenmatrix-0.2.0/../../ausserhalb.txt', 'Pfadausbruchsversuch');
        $zip->close();

        $target = $this->workDir.'/ziel';
        File::ensureDirectoryExists($target);

        $this->expectException(PackageInstallationFailed::class);
        $this->expectExceptionMessage('unzulässigen Pfad');

        (new PackageInstaller($target))->install($packageZip, $this->workDir.'/staging');
    }

    /**
     * @param  array<string, string>  $files  Pfad (relativ zum
     *                                        Wurzelverzeichnis) => Inhalt.
     */
    private function buildPackageZip(string $version, array $files): string
    {
        $zipPath = $this->workDir.'/methodenmatrix-'.$version.'.zip';
        $root = 'methodenmatrix-'.$version;

        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);

        foreach ($files as $relativePath => $contents) {
            $zip->addFromString($root.'/'.$relativePath, $contents);
        }

        $zip->close();

        return $zipPath;
    }
}
