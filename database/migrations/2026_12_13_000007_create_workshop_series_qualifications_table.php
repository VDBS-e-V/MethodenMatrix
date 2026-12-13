<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-09 manuelles Mapping Workshop-Reihe -> Portal-Qualifikations-IDs
 * (M04, PROJECT_SPEC.md Abschnitt 10, docs/OPEN_QUESTIONS.md O11).
 * `qualification_id` ist die externe, stabile Portal-ID (UUID als
 * String) - MethodenMatrix validiert sie nicht gegen einen Live-Katalog
 * (das würde den bei M02 bewusst nicht angefragten Scope
 * `qualifications.catalog.read` benötigen, siehe DECISIONS.md). Mehrere
 * Qualifikationen pro Reihe moeglich (SSO_CONTRACT.md), daher eigene
 * Tabelle statt einer einzelnen Spalte.
 *
 * Keine Zugriffsbeschraenkung durch diese Zuordnung (PROJECT_SPEC.md
 * Abschnitt 10: "keine Zugriffsbeschränkung durch Qualifikation") - rein
 * informativ/empfehlend.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshop_series_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_series_id')->constrained('workshop_series')->cascadeOnDelete();
            $table->string('qualification_id');
            $table->string('qualification_label')->nullable();
            $table->timestamps();

            // Expliziter, verkürzter Indexname: Laravels automatisch aus
            // Tabellen- und Spaltennamen generierter Name
            // ("workshop_series_qualifications_workshop_series_id_
            // qualification_id_unique", 73 Zeichen) überschreitet MySQLs
            // Bezeichnergrenze von 64 Zeichen (Fehler 1059) - von der
            // Testsuite nie bemerkt, da phpunit.xml gegen SQLite statt
            // MySQL testet (siehe docs/DECISIONS.md).
            $table->unique(
                ['workshop_series_id', 'qualification_id'],
                'workshop_series_qualifications_series_qualification_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_series_qualifications');
    }
};
