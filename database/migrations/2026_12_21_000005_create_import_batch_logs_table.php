<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-08 Import-Historie/Protokoll (M09 Baustein 6, ROADMAP.md: "neue, rein
 * additive Tabelle(n)"). Eine Zeile je **bestätigtem** Importlauf
 * (ImportBatchService::confirm()) - abgebrochene/verworfene Vorschauen
 * (ImportBatchService::discard() ohne vorherige Bestätigung) erzeugen
 * bewusst keinen Eintrag, da sie keine Methoden anlegen. Reine
 * Zusammenfassung je Lauf (keine Einzelzeilen-Protokollierung) - analog
 * zum Detailgrad des allgemeinen Systemprotokolls (M08, PROJECT_SPEC.md
 * Abschnitt 11), aber eine eigene Tabelle, da inhaltlich ein anderer
 * Gegenstand (konkrete Importläufe statt allgemeiner Systemereignisse)
 * und ohne die dortige 90-Tage-Aufbewahrungsgrenze - Einträge werden
 * bewusst **nicht** automatisch gelöscht (kein Löschschutz/keine
 * Fremdschlüssel auf andere Tabellen nötig, da rein informativ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batch_logs', function (Blueprint $table) {
            $table->id();
            $table->string('imported_by');
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('total_rows');
            $table->unsignedInteger('imported_count');
            $table->unsignedInteger('skipped_count');
            $table->unsignedInteger('created_workshop_series_count')->default(0);
            $table->unsignedInteger('created_tags_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batch_logs');
    }
};
