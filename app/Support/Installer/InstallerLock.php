<?php

namespace App\Support\Installer;

/**
 * Markiert eine abgeschlossene Installation (M01.4). Nach Anlage dieser
 * Sperrdatei darf der Installer keine erneute Initialisierung mehr
 * zulassen (docs/ACCEPTANCE_TESTS.md M01-A03). Die Pruefmethoden sind
 * bewusst ohne Illuminate-Abhaengigkeit nutzbar (reine Dateipruefung),
 * damit sie auch vor dem vollstaendigen Framework-Boot aufgerufen werden
 * koennen (siehe EnvironmentBootstrapper).
 */
final class InstallerLock
{
    public const LOCK_FILE = 'installed.lock';

    public static function isInstalled(): bool
    {
        return self::isInstalledAt(base_path());
    }

    public static function isInstalledAt(string $basePath): bool
    {
        return is_file(rtrim($basePath, '/').'/storage/app/'.self::LOCK_FILE);
    }

    public static function markInstalled(): void
    {
        $path = storage_path('app/'.self::LOCK_FILE);

        file_put_contents($path, 'Installiert: '.date('c').PHP_EOL, LOCK_EX);
        @chmod($path, 0600);
    }
}
