<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F-11 Export, Deckblatt-Vorlage (M09, auf ausdrücklichen Wunsch des
 * Projektverantwortlichen im Chat ergänzt, siehe docs/DECISIONS.md):
 * einzeilige Einstellungstabelle (immer `id=1`), analog zu
 * `attachment_settings` (Migration 2026_12_13_000012) - auch hier die
 * einzige im Projekt benötigte administrierbare Einstellung dieser Art,
 * kein generischer Schlüssel-Wert-Speicher. Alle Felder nullable, da
 * zunächst (und im Normalfall dauerhaft) keine Vorlage hinterlegt ist;
 * siehe PdfTemplateService für Lese-/Schreibzugriff.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdf_templates', function (Blueprint $table) {
            $table->id();
            $table->string('stored_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('uploaded_by')->nullable();
            $table->timestamps();
        });

        DB::table('pdf_templates')->insert([
            'id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pdf_templates');
    }
};
