<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDOException;
use Tests\TestCase;

/**
 * Verifiziert das manuell erstellte SQL-Nachtragsskript für die
 * Produktivdatenbank (database/manual-patches/2026_12_13_production-
 * nachmigration-m03-m06.php, siehe
 * docs/DECISIONS.md "M04 (Produktivfehler, Migration)") gegen eine echte
 * MySQL-Instanz, statt nur den Migrationscode gegenzulesen.
 *
 * Nutzt denselben mysql-Service wie tests/Feature/InstallerTest.php
 * (.github/workflows/ci.yml, INSTALLER_TEST_DB_* in phpunit.xml).
 * phpunit.xml setzt die Standardverbindung global auf SQLite - dort
 * gelten MySQLs Bezeichnergrenzen, FK-Durchsetzung und JSON-Spalten
 * nicht, weshalb der in PR #30 behobene überlange Indexname dort nie
 * auffiel. Diese Klasse öffnet bewusst eine eigene, zusätzliche
 * MySQL-Verbindung statt der sqlite-Standardverbindung.
 *
 * Ablauf je Testfall: (1) alle betroffenen Tabellen auf der
 * MySQL-Testdatenbank droppen und einen Produktiv-ähnlichen
 * Ausgangszustand herstellen (nur `phases`/`social_forms`/`migrations`,
 * wie auf methodenmatrix.de vor dem Nachtrag), (2) das Skript ausführen,
 * (3) Schema, Fremdschlüssel-Durchsetzung und `php artisan migrate`s
 * Buchführung prüfen.
 */
class ProductionCatchupSqlTest extends TestCase
{
    private const CONNECTION = 'mysql_catchup_verification';

    private const TARGET_TABLES = [
        'attachment_settings',
        'method_version_attachments',
        'homepage_preferences',
        'search_preferences',
        'workshop_series_qualifications',
        'method_workshop_series',
        'workshop_series',
        'phase_preferences',
        'method_version_social_form',
        'method_versions',
        'methods',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.'.self::CONNECTION => [
            'driver' => 'mysql',
            'host' => env('INSTALLER_TEST_DB_HOST', '127.0.0.1'),
            'port' => env('INSTALLER_TEST_DB_PORT', 3306),
            'database' => env('INSTALLER_TEST_DB_DATABASE', 'methodenmatrix_test'),
            'username' => env('INSTALLER_TEST_DB_USERNAME', 'root'),
            'password' => env('INSTALLER_TEST_DB_PASSWORD', 'root'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'engine' => 'InnoDB',
        ]]);

        try {
            DB::connection(self::CONNECTION)->getPdo();
        } catch (PDOException $e) {
            $this->markTestSkipped(
                'Keine echte MySQL-Instanz erreichbar ('.$e->getMessage().'). '.
                'Dieser Test verifiziert das Nachtragsskript (database/manual-patches/...) '.
                'ausschließlich gegen echtes MySQL (wie in CI per mysql-Service); '.
                'eine übersprungene Ausführung ist KEINE bestandene Verifikation '.
                '(AGENTS.md: ein blockierter/nicht ausgeführter Test gilt nicht als bestanden).'
            );
        }

        $this->resetMysqlSchema();
    }

    protected function tearDown(): void
    {
        $connection = DB::connection(self::CONNECTION);
        $connection->statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (self::TARGET_TABLES as $table) {
            $connection->statement("DROP TABLE IF EXISTS `{$table}`");
        }
        $connection->statement('DROP TABLE IF EXISTS `phases`');
        $connection->statement('DROP TABLE IF EXISTS `social_forms`');
        $connection->statement('DROP TABLE IF EXISTS `sessions`');
        $connection->statement('DROP TABLE IF EXISTS `system_log_entries`');
        $connection->statement('DROP TABLE IF EXISTS `migrations`');
        $connection->statement('SET FOREIGN_KEY_CHECKS=1');

        DB::purge(self::CONNECTION);

        parent::tearDown();
    }

    public function test_catchup_script_runs_cleanly_and_creates_expected_schema(): void
    {
        $this->runCatchupScript();

        $schema = Schema::connection(self::CONNECTION);

        foreach (self::TARGET_TABLES as $table) {
            $this->assertTrue($schema->hasTable($table), "Tabelle {$table} wurde nicht angelegt.");
        }

        $this->assertTrue($schema->hasColumn('method_versions', 'search_text'));

        $connection = DB::connection(self::CONNECTION);

        $this->assertSame(
            1,
            $connection->table('attachment_settings')->count(),
            'Standarddaten-Zeile aus Migration 000012 fehlt.'
        );
        $this->assertSame(10485760, (int) $connection->table('attachment_settings')->value('max_size_bytes'));

        $migrationNames = $connection->table('migrations')
            ->where('migration', 'like', '2026_12_13_0000%')
            ->pluck('migration')
            ->all();
        $this->assertCount(12, $migrationNames, 'Es müssen genau 12 migrations-Einträge nachgetragen werden.');
    }

    public function test_catchup_script_produces_schema_laravel_considers_fully_migrated(): void
    {
        $this->runCatchupScript();

        $connection = DB::connection(self::CONNECTION);
        $catchupMigrations = $connection->table('migrations')
            ->where('migration', 'like', '2026_12_13_0000%')
            ->pluck('migration')
            ->all();
        $this->assertCount(12, $catchupMigrations);

        // Laravel soll diese 12 nachgetragenen Migrationen danach als
        // bereits angewendet betrachten und NICHT erneut versuchen
        // auszuführen (das würde mit "table already exists"/Fehler 1050
        // fehlschlagen). Seit M08 (nach diesem Nachtragsskript entstanden)
        // gibt es echte, bislang offene Migrationen jenseits der
        // nachgetragenen zwölf - das ist kein Fehler des Nachtragsskripts,
        // sondern der normale, spätere Fortschritt des Projekts; "Nothing
        // to migrate" global zu erwarten wäre daher nur zum Zeitpunkt von
        // PR #31 richtig gewesen, nicht mehr danach.
        $exitCode = Artisan::call('migrate', [
            '--database' => self::CONNECTION,
            '--path' => 'database/migrations',
            '--force' => true,
        ]);

        $output = Artisan::output();
        $this->assertSame(0, $exitCode, $output);

        foreach ($catchupMigrations as $migration) {
            $this->assertStringNotContainsString(
                $migration,
                $output,
                "Migration {$migration} wurde erneut ausgeführt, obwohl sie laut Nachtragsskript bereits als angewendet galt."
            );
        }
    }

    public function test_foreign_keys_and_json_columns_behave_as_the_migrations_define_them(): void
    {
        $this->runCatchupScript();
        $connection = DB::connection(self::CONNECTION);

        $phaseId = $connection->table('phases')->value('id');
        $socialFormId = $connection->table('social_forms')->value('id');

        $methodId = $connection->table('methods')->insertGetId([
            'created_by' => 'tester', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $versionId = $connection->table('method_versions')->insertGetId([
            'method_id' => $methodId,
            'status' => 'draft',
            'phase_id' => $phaseId,
            'created_by' => 'tester',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $connection->table('method_version_social_form')->insert([
            'method_version_id' => $versionId,
            'social_form_id' => $socialFormId,
        ]);

        $seriesId = $connection->table('workshop_series')->insertGetId([
            'name' => 'Testreihe', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $connection->table('method_workshop_series')->insert([
            'method_id' => $methodId,
            'workshop_series_id' => $seriesId,
        ]);

        $connection->table('homepage_preferences')->insert([
            'portal_sub' => 'test-sub',
            'visible_phase_ids' => json_encode([$phaseId]),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertSame(
            [$phaseId],
            json_decode($connection->table('homepage_preferences')->value('visible_phase_ids'), true)
        );

        // CASCADE: 2026_12_13_000002 definiert method_id als
        // cascadeOnDelete() - Löschen der Methode muss die
        // method_versions-/method_workshop_series-Zeilen mitlöschen.
        $connection->table('methods')->where('id', $methodId)->delete();
        $this->assertSame(0, $connection->table('method_versions')->where('id', $versionId)->count());
        $this->assertSame(0, $connection->table('method_workshop_series')->where('method_id', $methodId)->count());

        // RESTRICT: 2026_12_13_000002 definiert phase_id als
        // restrictOnDelete() - eine referenzierte Phase darf nicht
        // gelöscht werden können.
        $methodId2 = $connection->table('methods')->insertGetId(['created_by' => 'tester', 'created_at' => now(), 'updated_at' => now()]);
        $connection->table('method_versions')->insert([
            'method_id' => $methodId2, 'status' => 'draft', 'phase_id' => $phaseId,
            'created_by' => 'tester', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        $connection->table('phases')->where('id', $phaseId)->delete();
    }

    private function runCatchupScript(): void
    {
        $path = base_path('database/manual-patches/2026_12_13_production-nachmigration-m03-m06.php');
        $this->assertFileExists($path, 'Nachtragsskript (database/manual-patches/...) fehlt.');

        $sql = require $path;
        $this->assertIsString($sql);

        $connection = DB::connection(self::CONNECTION);

        foreach ($this->splitIntoStatements($sql) as $statement) {
            $connection->unprepared($statement);
        }
    }

    /**
     * Zerlegt die SQL-Datei in einzelne Anweisungen. PDOs MySQL-Treiber
     * unterstützt standardmäßig keine zuverlässige Mehrfach-Statement-
     * Ausführung in einem exec()-Aufruf; da die Datei bewusst einfach
     * gehalten ist (keine Strings mit Semikolon, keine gespeicherten
     * Prozeduren), genügt ein simples Entfernen der Kommentarzeilen
     * gefolgt von einer Aufteilung an jedem Semikolon.
     *
     * @return list<string>
     */
    private function splitIntoStatements(string $sql): array
    {
        $withoutComments = implode("\n", array_filter(
            explode("\n", $sql),
            static fn (string $line): bool => ! str_starts_with(ltrim($line), '--')
        ));

        return array_values(array_filter(
            array_map('trim', explode(';', $withoutComments)),
            static fn (string $statement): bool => $statement !== ''
        ));
    }

    /**
     * Baut die Ausgangslage nach, wie sie auf der Produktivinstanz
     * vorgefunden wurde: NUR die drei Basismigrationen (sessions, phases,
     * social_forms, siehe database/migrations/0001_01_01_* und
     * 2026_12_08_*) als bereits via `php artisan migrate` angewendet
     * - keine der zwoelf M03-M06-Zieltabellen. Diese dedizierte
     * MySQL-Datenbank (methodenmatrix_test) wird auch von
     * tests/Feature/InstallerTest.php genutzt, dort aber ausschliesslich
     * fuer einen reinen PDO-Verbindungstest ohne jede Schemaaenderung
     * (siehe dessen Klassendoc) - daher ist ein vollstaendiges
     * Drop-and-recreate hier pro Testlauf unproblematisch.
     */
    private function resetMysqlSchema(): void
    {
        $connection = DB::connection(self::CONNECTION);

        $connection->statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ([...self::TARGET_TABLES, 'migrations', 'sessions', 'system_log_entries', 'phases', 'social_forms'] as $table) {
            $connection->statement("DROP TABLE IF EXISTS `{$table}`");
        }
        $connection->statement('SET FOREIGN_KEY_CHECKS=1');

        $connection->statement(
            'CREATE TABLE `migrations` ('.
            '`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, '.
            '`migration` VARCHAR(255) NOT NULL, '.
            '`batch` INT NOT NULL, '.
            'PRIMARY KEY (`id`)'.
            ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        // 0001_01_01_000000_create_sessions_table.php
        $connection->statement(
            'CREATE TABLE `sessions` ('.
            '`id` VARCHAR(255) NOT NULL, '.
            '`user_id` BIGINT UNSIGNED NULL DEFAULT NULL, '.
            '`ip_address` VARCHAR(45) NULL DEFAULT NULL, '.
            '`user_agent` TEXT NULL, '.
            '`payload` LONGTEXT NOT NULL, '.
            '`last_activity` INT NOT NULL, '.
            'PRIMARY KEY (`id`), '.
            'KEY `sessions_user_id_index` (`user_id`), '.
            'KEY `sessions_last_activity_index` (`last_activity`)'.
            ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $connection->statement(
            'CREATE TABLE `phases` ('.
            '`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, '.
            '`name` VARCHAR(255) NOT NULL, '.
            '`sort_order` INT UNSIGNED NOT NULL DEFAULT 0, '.
            '`created_at` TIMESTAMP NULL DEFAULT NULL, '.
            '`updated_at` TIMESTAMP NULL DEFAULT NULL, '.
            'PRIMARY KEY (`id`), UNIQUE KEY `phases_name_unique` (`name`)'.
            ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $connection->statement(
            'CREATE TABLE `social_forms` ('.
            '`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, '.
            '`name` VARCHAR(255) NOT NULL, '.
            '`created_at` TIMESTAMP NULL DEFAULT NULL, '.
            '`updated_at` TIMESTAMP NULL DEFAULT NULL, '.
            'PRIMARY KEY (`id`), UNIQUE KEY `social_forms_name_unique` (`name`)'.
            ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $connection->table('phases')->insert(['name' => 'Testphase', 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $connection->table('social_forms')->insert(['name' => 'Testform', 'created_at' => now(), 'updated_at' => now()]);

        // Diese drei Basismigrationen gelten als bereits angewendet
        // (Batch 1) - genau der Zustand, den die Produktivinstanz laut
        // Fehlerbericht vor dem Nachtrag hatte.
        $connection->table('migrations')->insert([
            ['migration' => '0001_01_01_000000_create_sessions_table', 'batch' => 1],
            ['migration' => '2026_12_08_120001_create_phases_table', 'batch' => 1],
            ['migration' => '2026_12_08_120002_create_social_forms_table', 'batch' => 1],
        ]);
    }
}
