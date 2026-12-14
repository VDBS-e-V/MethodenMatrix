<?php

namespace Tests\Feature\Update;

use App\Support\Installer\InstallerLock;
use App\Support\Update\MaintenanceMode;
use App\Support\Update\UpdateSecret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * POST /update/paket (M08, signierte Release-Pakete einspielen) auf
 * Controller-/Routen-Ebene. Zielverzeichnis wird über
 * config('update.install_target_path') auf ein temporäres Verzeichnis
 * umgelenkt - niemals auf den echten base_path() der Testumgebung
 * (das wäre der CI-Checkout selbst).
 */
class PackageUploadTest extends TestCase
{
    use RefreshDatabase;

    private string $workDir;

    private string $publicKey;

    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        config(['session.driver' => 'file']);

        $this->workDir = sys_get_temp_dir().'/mm-package-upload-test-'.uniqid();
        File::ensureDirectoryExists($this->workDir.'/ziel');
        config(['update.install_target_path' => $this->workDir.'/ziel']);

        $keyPair = sodium_crypto_sign_keypair();
        $this->publicKey = base64_encode(sodium_crypto_sign_publickey($keyPair));
        $this->secretKey = sodium_crypto_sign_secretkey($keyPair);
        config(['update.signing_public_key' => $this->publicKey]);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));
        @unlink(storage_path('app/'.UpdateSecret::SECRET_FILE));
        @unlink(storage_path('framework/down'));
        File::deleteDirectory($this->workDir);

        parent::tearDown();
    }

    public function test_upload_requires_verified_session(): void
    {
        [$zip, $signature] = $this->buildSignedPackage('0.2.0', ['VERSION' => '0.2.0']);

        $this->post('/update/paket', ['package' => $zip, 'signature' => $signature])
            ->assertRedirect('/update');
    }

    public function test_package_with_invalid_signature_is_rejected_and_nothing_is_installed(): void
    {
        [$zip] = $this->buildSignedPackage('0.2.0', ['VERSION' => '0.2.0']);
        $forgedSignature = UploadedFile::fake()->createWithContent('paket.zip.sig', base64_encode(str_repeat('x', 64)));

        $this->withSession(['update.verified' => true])
            ->post('/update/paket', ['package' => $zip, 'signature' => $forgedSignature])
            ->assertRedirect('/update/dashboard');

        $this->assertFileDoesNotExist($this->workDir.'/ziel/VERSION');
        $this->assertSame(
            1,
            DB::table('system_log_entries')->where('action', 'update.package_upload.invalid_signature')->count()
        );
    }

    public function test_package_with_valid_signature_is_installed(): void
    {
        file_put_contents($this->workDir.'/ziel/VERSION', '0.1.0');

        [$zip, $signature] = $this->buildSignedPackage('0.2.0', [
            'VERSION' => '0.2.0',
            'app/marker.txt' => 'aus dem Paket',
        ]);

        $this->withSession(['update.verified' => true])
            ->post('/update/paket', ['package' => $zip, 'signature' => $signature])
            ->assertRedirect('/update/dashboard');

        $this->assertSame('0.2.0', trim((string) file_get_contents($this->workDir.'/ziel/VERSION')));
        $this->assertSame('aus dem Paket', file_get_contents($this->workDir.'/ziel/app/marker.txt'));
        $this->assertFalse(MaintenanceMode::isActive());
        $this->assertSame(
            1,
            DB::table('system_log_entries')->where('action', 'update.package_install.succeeded')->count()
        );
    }

    /**
     * @param  array<string, string>  $files
     * @return array{0: UploadedFile, 1: UploadedFile}
     */
    private function buildSignedPackage(string $version, array $files): array
    {
        $zipPath = $this->workDir.'/methodenmatrix-'.$version.'.zip';
        File::ensureDirectoryExists($this->workDir);
        $root = 'methodenmatrix-'.$version;

        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE);

        foreach ($files as $relativePath => $contents) {
            $zip->addFromString($root.'/'.$relativePath, $contents);
        }

        $zip->close();

        $contents = file_get_contents($zipPath);
        $signatureBase64 = base64_encode(sodium_crypto_sign_detached($contents, $this->secretKey));

        return [
            UploadedFile::fake()->createWithContent(basename($zipPath), $contents),
            UploadedFile::fake()->createWithContent(basename($zipPath).'.sig', $signatureBase64),
        ];
    }
}
