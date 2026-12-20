<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-03 Schlagwörter: freie Mehrfachwerte je Methodenstand (M10,
 * docs/DECISIONS.md 2026-12-21 "Metadaten-Erweiterung Methoden"). Anders
 * als Phase/Sozialform/Methodentyp gibt es bewusst **keine** eigene
 * Verwaltungsseite - Schlagwörter werden frei beim Bearbeiten/Importieren
 * vergeben und bei Bedarf automatisch angelegt (gleiches Prinzip wie
 * Workshop-Reihen beim Import, siehe ImportBatchService). Löschen eines
 * Tags ist daher unkritisch und entfernt ihn einfach von allen
 * Methodenständen (cascadeOnDelete auf der Pivot-Tabelle), anders als bei
 * Phase/Sozialform (dort restrictOnDelete, da verpflichtende Zuordnung).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
