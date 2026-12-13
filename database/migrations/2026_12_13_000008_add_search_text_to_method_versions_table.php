<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-02 Volltextsuche (M05, PROJECT_SPEC.md Abschnitt 3): "Volltextsuche
 * über Titel, Material und Durchführung (bereinigter Klartext)". Statt
 * bei jeder Suche HTML aus `material_html`/`durchfuehrung_html`
 * herauszufiltern, wird ein bereits bereinigter Klartext-Schnappschuss
 * bei jedem Speichern vorberechnet (siehe
 * MethodVersion::booted()/buildSearchText()) - einfacher und portabler
 * als eine MySQL-FULLTEXT-Lösung, und bei der laut PROJECT_SPEC.md
 * Abschnitt 1 erwarteten Datenmenge ("unter 100" Methoden) performant
 * genug mit einem einfachen LIKE (siehe docs/DECISIONS.md M05).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('method_versions', function (Blueprint $table) {
            $table->text('search_text')->nullable()->after('durchfuehrung_html');
        });
    }

    public function down(): void
    {
        Schema::table('method_versions', function (Blueprint $table) {
            $table->dropColumn('search_text');
        });
    }
};
