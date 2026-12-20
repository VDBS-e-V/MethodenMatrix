<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-03/F-09 Methodentyp: neue, optionale Metadaten-Referenzliste (analog
 * zu Phasen/Sozialformen), auf ausdrücklichen Wunsch des
 * Projektverantwortlichen ergänzt (siehe docs/DECISIONS.md, 2026-12-21
 * "Metadaten-Erweiterung Methoden"; ursprünglich als "Methodentyp" in
 * PROJECT_SPEC.md Abschnitt 18 als langfristige Erweiterung vorgemerkt,
 * jetzt vorgezogen). Anders als Phase ist der Methodentyp **nicht**
 * verpflichtend (kein Pflichtfeld bei Veröffentlichung) - daher keine
 * `sort_order`-Spalte wie bei Phase, da keine feste Durchlaufreihenfolge
 * benötigt wird; Verwaltungsliste wird alphabetisch sortiert (analog zu
 * SocialForm).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('method_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('method_types');
    }
};
