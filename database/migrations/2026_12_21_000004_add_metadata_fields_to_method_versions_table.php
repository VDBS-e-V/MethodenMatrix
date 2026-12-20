<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-03 Metadaten-Erweiterung (M10, docs/DECISIONS.md 2026-12-21): drei
 * neue, bewusst **optionale** Felder je Methodenstand - keines davon ist
 * Teil der sechs fachlichen Pflichtfelder aus PROJECT_SPEC.md Abschnitt 4
 * und wird daher auch nicht in MethodLifecycleService::validateForPublication()
 * geprüft.
 *
 * - `short_description`: Klartext (kein Rich Text wie Material/
 *   Durchführung - "ein bis zwei Sätze" als Suchergebnis-Teaser, siehe
 *   docs/DECISIONS.md), daher `string` statt `text`.
 * - `method_type_id`: siehe method_types.php - restrictOnDelete wie
 *   phase_id, da eine Verwaltungsrolle einen noch verwendeten
 *   Methodentyp nicht versehentlich löschen können soll (siehe
 *   ReferenceDataService::deleteMethodType()).
 * - `location`: einfacher String statt DB-Enum (MySQL/MariaDB- und
 *   SQLite-Portabilität, konsistent mit `status` auf dieser Tabelle),
 *   erlaubte Werte (`indoor`/`outdoor`/`both`) werden ausschließlich
 *   anwendungsseitig geprüft (MethodController::update()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('method_versions', function (Blueprint $table) {
            $table->string('short_description')->nullable()->after('title');
            $table->foreignId('method_type_id')->nullable()->after('phase_id')->constrained('method_types')->restrictOnDelete();
            $table->string('location')->nullable()->after('method_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('method_versions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('method_type_id');
            $table->dropColumn(['short_description', 'location']);
        });
    }
};
