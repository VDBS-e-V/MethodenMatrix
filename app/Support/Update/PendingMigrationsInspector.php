<?php

namespace App\Support\Update;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ermittelt, welche Migrationsdateien unter database/migrations noch
 * nicht in der migrations-Tabelle vermerkt sind (M08 Browser-Update-
 * Assistent: "ausstehende Migrationen ausführen"). Rein lesend - führt
 * selbst keine Migration aus.
 */
final class PendingMigrationsInspector
{
    /**
     * @return list<string> Dateinamen ohne .php-Endung, aufsteigend sortiert.
     */
    public static function pending(): array
    {
        $available = self::availableMigrationNames();
        $applied = self::appliedMigrationNames();

        $pending = array_values(array_diff($available, $applied));
        sort($pending);

        return $pending;
    }

    /**
     * @return list<string>
     */
    private static function availableMigrationNames(): array
    {
        $path = database_path('migrations');

        if (! is_dir($path)) {
            return [];
        }

        $names = [];

        foreach (scandir($path) ?: [] as $file) {
            if (str_ends_with($file, '.php')) {
                $names[] = substr($file, 0, -4);
            }
        }

        return $names;
    }

    /**
     * @return list<string>
     */
    private static function appliedMigrationNames(): array
    {
        if (! Schema::hasTable('migrations')) {
            return [];
        }

        return DB::table('migrations')->pluck('migration')->all();
    }
}
