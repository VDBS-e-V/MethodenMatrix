<?php

namespace Tests\Unit\Installer;

use App\Support\Installer\EnvFileWriter;
use PHPUnit\Framework\TestCase;

/**
 * Reiner Dateizugriffstest ohne Laravel-Boot: EnvFileWriter arbeitet
 * ausschliesslich mit uebergebenen Pfaden (siehe Klassendoc), daher genuegt
 * PHPUnit\Framework\TestCase statt der Anwendungs-TestCase.
 */
class EnvFileWriterTest extends TestCase
{
    private string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = sys_get_temp_dir().'/methodenmatrix-env-writer-test-'.bin2hex(random_bytes(4)).'.env';
    }

    protected function tearDown(): void
    {
        // EnvFileWriter::update() benennt die .tmp-Datei bereits bei
        // Erfolg um (siehe dort); ein zusaetzlicher unlink() darauf wuerde
        // nur eine (von PHPUnit trotz @ als Risky-Test-Warnung gewertete)
        // "file not found"-Meldung erzeugen.
        if (is_file($this->envPath)) {
            unlink($this->envPath);
        }

        parent::tearDown();
    }

    public function test_it_creates_file_with_given_values_when_missing(): void
    {
        EnvFileWriter::update($this->envPath, ['APP_KEY' => 'base64:abc', 'DB_HOST' => '127.0.0.1']);

        $contents = file_get_contents($this->envPath);

        $this->assertStringContainsString('APP_KEY=base64:abc', $contents);
        $this->assertStringContainsString('DB_HOST=127.0.0.1', $contents);
    }

    public function test_it_replaces_existing_key_without_touching_other_lines(): void
    {
        file_put_contents($this->envPath, "APP_NAME=MethodenMatrix\nDB_HOST=old-host\n# Kommentar\n");

        EnvFileWriter::update($this->envPath, ['DB_HOST' => 'new-host']);

        $contents = file_get_contents($this->envPath);

        $this->assertStringContainsString('APP_NAME=MethodenMatrix', $contents);
        $this->assertStringContainsString('DB_HOST=new-host', $contents);
        $this->assertStringContainsString('# Kommentar', $contents);
        $this->assertStringNotContainsString('old-host', $contents);
    }

    public function test_it_quotes_values_containing_whitespace(): void
    {
        EnvFileWriter::update($this->envPath, ['APP_NAME' => 'Methoden Matrix']);

        $this->assertStringContainsString('APP_NAME="Methoden Matrix"', file_get_contents($this->envPath));
    }

    public function test_it_writes_empty_value_for_empty_string(): void
    {
        EnvFileWriter::update($this->envPath, ['VEREINSPORTAL_CLIENT_SECRET' => '']);

        $contents = file_get_contents($this->envPath);

        $this->assertStringContainsString('VEREINSPORTAL_CLIENT_SECRET=', $contents);
        $this->assertStringNotContainsString('VEREINSPORTAL_CLIENT_SECRET=""', $contents);
    }
}
