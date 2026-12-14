<?php

namespace App\Support\Update;

use App\Support\SystemLog\SystemLogger;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Throwable;
use ZipArchive;

/**
 * Spielt ein bereits signaturgeprüftes Release-Paket ein (M08,
 * ROADMAP.md: "signierte Pakete ... Dateiaustausch über den laufenden
 * Webroot"). Entpackt das Paket in ein Staging-Verzeichnis, übernimmt
 * anschließend gezielt dieselben Verzeichnisse/Dateien, die
 * scripts/release/build-release.sh in ein Paket aufnimmt (app/,
 * bootstrap/, config/, database/, public/, resources/, routes/,
 * vendor/, artisan, composer.json, composer.lock, VERSION), und führt
 * danach ausstehende Migrationen aus.
 *
 * Bewusst NICHT übernommen: storage/ (enthält Anhänge, Sitzungen,
 * .env-unabhängige Laufzeitdaten der konkreten Installation - keine
 * Beispiel- oder Build-Inhalte überschreiben echte Daten) und .env
 * (umgebungsspezifisch, nie im Paket enthalten).
 *
 * Wiederanlauf-Entscheidung (O15, da noch offen): kein automatischer
 * Rollback bereits kopierter Dateien bei einem Fehler - auf STRATO
 * Shared Hosting ohne Konsole lässt sich ein atomarer Dateitausch nicht
 * zuverlässig nachbilden. Stattdessen: Wartungsmodus bleibt bei jedem
 * Fehler aktiv (verhindert, dass Besucher einen inkonsistenten
 * Zwischenstand sehen), der Fehler wird mit der genauen Phase im
 * Systemprotokoll vermerkt, und das Staging-Verzeichnis bleibt für eine
 * manuelle Prüfung erhalten. Der Administrator wird im Assistenten auf
 * die zuletzt erstellte Datensicherung verwiesen.
 */
final class PackageInstaller
{
    /**
     * Relativ zum Paket-/Zielverzeichnis zu übernehmende Einträge.
     *
     * @var list<string>
     */
    private const TRANSFERRED_ENTRIES = [
        'app',
        'bootstrap',
        'config',
        'database',
        'public',
        'resources',
        'routes',
        'vendor',
        'artisan',
        'composer.json',
        'composer.lock',
        'VERSION',
    ];

    public function __construct(private readonly string $targetBasePath = '')
    {
    }

    /**
     * @throws PackageInstallationFailed
     */
    public function install(string $packageZipPath, string $stagingDirectory): void
    {
        $target = $this->targetBasePath !== '' ? $this->targetBasePath : base_path();

        // Wartungsmodus bereits vor dem Entpacken aktivieren: jeder
        // Fehlschlag ab hier (auch beim Entpacken selbst) lässt die
        // Anwendung bewusst im Wartungsmodus, statt zwischen einzelnen
        // Phasen zu unterscheiden (einfacher nachvollziehbares, sichereres
        // Verhalten, siehe docs/DECISIONS.md O15).
        MaintenanceMode::enable();

        $extractedRoot = $this->extract($packageZipPath, $stagingDirectory);

        try {
            $this->transferFiles($extractedRoot, $target);
        } catch (Throwable $exception) {
            $this->fail('dateien_uebernehmen', $exception);
        }

        try {
            Artisan::call('migrate', ['--force' => true]);
        } catch (Throwable $exception) {
            $this->fail('migration', $exception);
        }

        MaintenanceMode::disable();
        File::deleteDirectory($stagingDirectory);
    }

    /**
     * Entpackt das Paket und liefert den Pfad zu dessen einzigem
     * Wurzelverzeichnis (methodenmatrix-<Version>/, siehe
     * build-release.sh) zurück. Prüft vor dem Entpacken jeden
     * Eintragsnamen gegen Pfadausbrüche (Zip-Slip) - defensiv, da die
     * Signaturprüfung bereits vor Aufruf dieser Methode erfolgt sein
     * muss.
     *
     * @throws PackageInstallationFailed
     */
    private function extract(string $packageZipPath, string $stagingDirectory): string
    {
        $zip = new ZipArchive;

        if ($zip->open($packageZipPath) !== true) {
            $this->fail('entpacken', new \RuntimeException('Paket-ZIP konnte nicht geöffnet werden.'));
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || str_contains($name, '..') || str_starts_with($name, '/')) {
                $zip->close();
                $this->fail('entpacken', new \RuntimeException('Paket enthält einen unzulässigen Pfad: '.($name ?: '(unbekannt)')));
            }
        }

        File::ensureDirectoryExists($stagingDirectory);

        if (! $zip->extractTo($stagingDirectory)) {
            $zip->close();
            $this->fail('entpacken', new \RuntimeException('Entpacken des Paket-ZIP ist fehlgeschlagen.'));
        }

        $zip->close();

        $topLevelEntries = array_values(array_diff(scandir($stagingDirectory) ?: [], ['.', '..']));
        $directories = array_filter($topLevelEntries, fn ($entry) => is_dir($stagingDirectory.'/'.$entry));

        if (count($directories) !== 1) {
            $this->fail('entpacken', new \RuntimeException('Paket hat nicht genau ein Wurzelverzeichnis.'));
        }

        return $stagingDirectory.'/'.array_values($directories)[0];
    }

    private function transferFiles(string $extractedRoot, string $target): void
    {
        foreach (self::TRANSFERRED_ENTRIES as $entry) {
            $source = $extractedRoot.'/'.$entry;

            if (! file_exists($source)) {
                continue;
            }

            $destination = $target.'/'.$entry;

            if (is_dir($source)) {
                File::copyDirectory($source, $destination);
            } else {
                File::ensureDirectoryExists(dirname($destination));
                File::copy($source, $destination);
            }
        }
    }

    /**
     * @throws PackageInstallationFailed
     */
    private function fail(string $stage, Throwable $exception): never
    {
        SystemLogger::error(
            'update.package_install.failed',
            sprintf('Einspielen des Release-Pakets in Phase "%s" fehlgeschlagen: %s', $stage, $exception->getMessage()),
            ['stage' => $stage]
        );

        throw new PackageInstallationFailed($stage, $exception->getMessage(), $exception);
    }
}
