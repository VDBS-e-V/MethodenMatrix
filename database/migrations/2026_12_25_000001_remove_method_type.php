<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Methodentyp (M10, 2026-12-21: `2026_12_21_000001_create_method_types_table`
 * + `method_type_id` aus `2026_12_21_000004_add_metadata_fields_to_method_versions_table`)
 * vollständig entfernt - Rückmeldung des Projektverantwortlichen am
 * 2026-12-25: "Entferne, das bitte überall. Es ist sinnlos und wird nie
 * verwendet." (siehe docs/DECISIONS.md). Zum Zeitpunkt dieser Migration
 * war die `method_types`-Tabelle auf der Produktivinstanz nachweislich
 * leer (0 Zeilen, nie über den Installer-Seeder hinaus befüllt), die
 * Fremdschlüsselspalte löscht daher keine vorhandenen Zuordnungen.
 *
 * `short_description`/`location` aus derselben M10-Migration bleiben
 * unverändert bestehen - nur `method_type_id` und die `method_types`-
 * Tabelle selbst werden entfernt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('method_versions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('method_type_id');
        });

        Schema::dropIfExists('method_types');
    }

    public function down(): void
    {
        Schema::create('method_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('method_versions', function (Blueprint $table) {
            $table->foreignId('method_type_id')->nullable()->after('phase_id')->constrained('method_types')->restrictOnDelete();
        });
    }
};
