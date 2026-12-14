<?php

namespace App\Support\Backup;

use App\Support\SystemLog\SystemLogger;
use App\Support\Update\MaintenanceMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Manuelle Datensicherung und Wiederherstellung (M08, ROADMAP.md:
 * "Manuelle Backups einschließlich aller noch vorhandenen historischen
 * Stände und browserbasierte Wiederherstellung"). Eine Sicherung ist
 * eine einzelne ZIP-Datei aus:
 *
 * - `database.json`: alle Zeilen der in BackupTables::ORDERED
 *   gelisteten Tabellen (schließt automatisch auch historische
 *   MethodVersion-Stände ein, da die gesamte Tabelle gesichert wird,
 *   nicht nur veröffentlichte Stände).
 * - `manifest.json`: Anwendungsversion und Erstellungszeitpunkt, zur
 *   Information im Assistenten - kein hartes Kompatibilitätsgate.
 * - `attachments/`: 1:1-Kopie von storage/app/protected (Anhänge).
 *
 * Bewusst KEIN SQL-Dump/`mysqldump`: STRATO Shared Hosting ohne Konsole
 * kann keinen Shell-Befehl ausführen, und ein reiner Zeilen-Export über
 * Laravels eigenen Query Builder funktioniert identisch gegen MySQL
 * (Produktion) und SQLite (Tests), ohne auf ein externes Programm
 * angewiesen zu sein. Da eine Wiederherstellung immer auf einer bereits
 * migrierten Zielinstallation passiert, genügt TRUNCATE + erneutes
 * Einfügen der Zeilen - ein CREATE-TABLE-Export wäre überflüssig und
 * würde zusätzlich beliebiges SQL aus einer Sicherungsdatei ausführen
 * (unnötige Angriffsfläche).
 */
final class BackupService
{
    public function __construct(private readonly string $protectedDiskRoot = '') {}

    public function create(): string
    {
        $tables = [];

        foreach (BackupTables::ORDERED as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $tables[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
        }

        $manifest = [
            'version' => $this->currentVersion(),
            'created_at' => now()->toIso8601String(),
            'tables' => array_keys($tables),
        ];

        $workDir = storage_path('app/backup-staging/'.uniqid('', true));
        File::ensureDirectoryExists($workDir);

        try {
            file_put_contents($workDir.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            file_put_contents($workDir.'/database.json', json_encode($tables, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            $zipPath = storage_path('app/backups/methodenmatrix-backup-'.now()->format('Y-m-d_His').'.zip');
            File::ensureDirectoryExists(dirname($zipPath));

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Sicherungs-ZIP konnte nicht angelegt werden.');
            }

            $zip->addFile($workDir.'/manifest.json', 'manifest.json');
            $zip->addFile($workDir.'/database.json', 'database.json');
            $this->addDirectoryToZip($zip, $this->protectedRoot(), 'attachments');

            $zip->close();

            SystemLogger::info('backup.created', sprintf('Datensicherung mit %d Tabelle(n) erstellt.', count($tables)), ['tables' => array_keys($tables)]);

            return $zipPath;
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * @throws RestoreFailed
     */
    public function restore(string $backupZipPath): void
    {
        $workDir = storage_path('app/backup-staging/'.uniqid('', true));

        // Wartungsmodus bereits vor dem Entpacken aktivieren und bei
        // JEDEM Fehlschlag NICHT automatisch deaktivieren - dieselbe,
        // bereits für signierte Release-Pakete getroffene
        // Wiederanlauf-Entscheidung (siehe App\Support\Update\
        // PackageInstaller, docs/DECISIONS.md O15): kein automatischer
        // Rollback auf Shared Hosting ohne Konsole.
        MaintenanceMode::enable();

        try {
            $this->extract($backupZipPath, $workDir);

            $manifestPath = $workDir.'/manifest.json';
            $databasePath = $workDir.'/database.json';

            if (! is_file($manifestPath) || ! is_file($databasePath)) {
                $this->fail('entpacken', 'Sicherungsdatei enthält kein gültiges manifest.json/database.json.');
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            $tables = json_decode((string) file_get_contents($databasePath), true);

            if (! is_array($tables)) {
                $this->fail('entpacken', 'database.json ist ungültig.');
            }

            if (($manifest['version'] ?? null) !== $this->currentVersion()) {
                SystemLogger::warning(
                    'backup.restore.version_mismatch',
                    sprintf(
                        'Sicherung stammt von Version "%s", aktuelle Version ist "%s" - Wiederherstellung wird dennoch versucht.',
                        $manifest['version'] ?? 'unbekannt',
                        $this->currentVersion()
                    )
                );
            }

            try {
                $this->restoreDatabase($tables);
            } catch (Throwable $exception) {
                $this->fail('datenbank', $exception->getMessage(), $exception);
            }

            try {
                $this->restoreAttachments($workDir.'/attachments');
            } catch (Throwable $exception) {
                $this->fail('anhaenge', $exception->getMessage(), $exception);
            }

            SystemLogger::info('backup.restored', sprintf('Wiederherstellung aus Sicherung vom %s abgeschlossen.', $manifest['created_at'] ?? 'unbekannt'));

            MaintenanceMode::disable();
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $tables
     */
    private function restoreDatabase(array $tables): void
    {
        $driver = DB::getDriverName();

        DB::transaction(function () use ($tables, $driver): void {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=0');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = OFF');
            }

            foreach (array_reverse(BackupTables::ORDERED) as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                }
            }

            foreach (BackupTables::ORDERED as $table) {
                if (! Schema::hasTable($table) || empty($tables[$table])) {
                    continue;
                }

                foreach (array_chunk($tables[$table], 500) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }

            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        });
    }

    private function restoreAttachments(string $extractedAttachmentsDir): void
    {
        $target = $this->protectedRoot();

        File::deleteDirectory($target);
        File::ensureDirectoryExists($target);

        if (is_dir($extractedAttachmentsDir)) {
            File::copyDirectory($extractedAttachmentsDir, $target);
        }
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $zipPrefix): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relative = $zipPrefix.'/'.substr($item->getPathname(), strlen($directory) + 1);

            if ($item->isDir()) {
                $zip->addEmptyDir($relative);
            } else {
                $zip->addFile($item->getPathname(), $relative);
            }
        }
    }

    /**
     * @throws RestoreFailed
     */
    private function extract(string $zipPath, string $destination): void
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true) {
            $this->fail('entpacken', 'Sicherungs-ZIP konnte nicht geöffnet werden.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || str_contains($name, '..') || str_starts_with($name, '/')) {
                $zip->close();
                $this->fail('entpacken', 'Sicherungsdatei enthält einen unzulässigen Pfad: '.($name ?: '(unbekannt)'));
            }
        }

        File::ensureDirectoryExists($destination);

        if (! $zip->extractTo($destination)) {
            $zip->close();
            $this->fail('entpacken', 'Entpacken der Sicherungsdatei ist fehlgeschlagen.');
        }

        $zip->close();
    }

    private function protectedRoot(): string
    {
        return $this->protectedDiskRoot !== '' ? $this->protectedDiskRoot : storage_path('app/protected');
    }

    private function currentVersion(): string
    {
        $path = base_path('VERSION');

        return is_file($path) ? trim((string) file_get_contents($path)) : 'unbekannt';
    }

    /**
     * @throws RestoreFailed
     */
    private function fail(string $stage, string $message, ?Throwable $previous = null): never
    {
        SystemLogger::error('backup.restore.failed', sprintf('Wiederherstellung in Phase "%s" fehlgeschlagen: %s', $stage, $message), ['stage' => $stage]);

        throw new RestoreFailed($stage, $message, $previous);
    }
}
