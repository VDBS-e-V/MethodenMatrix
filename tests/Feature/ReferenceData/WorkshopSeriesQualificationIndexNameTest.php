<?php

namespace Tests\Feature\ReferenceData;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regressionstest für einen realen Bug in der Migration
 * `2026_12_13_000007_create_workshop_series_qualifications_table.php`
 * (siehe docs/DECISIONS.md): Laravels automatisch aus Tabellen- und
 * Spaltennamen generierter Unique-Indexname
 * ("workshop_series_qualifications_workshop_series_id_qualification_id_unique",
 * 73 Zeichen) überschreitet MySQLs Bezeichnergrenze von 64 Zeichen
 * (Fehler 1059: "Identifier name ... is too long") - die Testsuite läuft
 * gegen SQLite (phpunit.xml), das diese Grenze nicht kennt, daher wurde
 * der Fehler nie durch CI entdeckt und wäre erst beim echten Migrieren
 * gegen MySQL/MariaDB aufgetreten. Behoben durch einen expliziten,
 * verkürzten Indexnamen in der Migration selbst - dieser Test prüft den
 * tatsächlich von der Migration angelegten Indexnamen (treiberunabhängig,
 * da Laravel den Namen vor dem eigentlichen SQL-Aufruf generiert) statt
 * nur den Code zu lesen, damit eine künftige Änderung der Migration
 * nicht erneut unbemerkt einen zu langen Namen erzeugen kann.
 */
class WorkshopSeriesQualificationIndexNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_qualification_unique_index_name_is_short_and_matches_expected_name(): void
    {
        $indexes = Schema::getIndexes('workshop_series_qualifications');
        $unique = collect($indexes)->firstWhere('name', 'workshop_series_qualifications_series_qualification_unique');

        $this->assertNotNull($unique, 'Erwarteter, verkürzter Unique-Indexname wurde nicht gefunden.');
        $this->assertTrue($unique['unique']);
        $this->assertSame(['workshop_series_id', 'qualification_id'], $unique['columns']);

        foreach ($indexes as $index) {
            $this->assertLessThanOrEqual(
                64,
                strlen($index['name']),
                "Indexname '{$index['name']}' überschreitet MySQLs Bezeichnergrenze von 64 Zeichen."
            );
        }
    }
}
