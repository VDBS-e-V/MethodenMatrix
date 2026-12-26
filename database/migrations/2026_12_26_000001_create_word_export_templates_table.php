<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F-11 Export, Word-Platzhalter-Vorlage (auf ausdrücklichen Wunsch des
 * Projektverantwortlichen im Chat ergänzt, 2026-12-26, siehe
 * docs/DECISIONS.md): einzeilige Einstellungstabelle (immer `id=1`),
 * exakt analog zu `pdf_templates` (Migration 2026_12_18_000001) - auch
 * hier genau eine global gültige, optionale Datei statt eines generischen
 * Schlüssel-Wert-Speichers. Anders als die PDF-Deckblatt-Vorlage wird
 * diese Datei nicht unverändert vorangestellt, sondern dient als
 * Platzhalter-Vorlage für {@see MethodWordTemplateService} - die
 * eigentlichen Methodenfelder werden beim Export in die vom
 * Projektverantwortlichen frei positionierten Platzhalter (`${titel}`
 * usw.) eingesetzt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('word_export_templates', function (Blueprint $table) {
            $table->id();
            $table->string('stored_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('uploaded_by')->nullable();
            $table->timestamps();
        });

        DB::table('word_export_templates')->insert([
            'id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('word_export_templates');
    }
};
