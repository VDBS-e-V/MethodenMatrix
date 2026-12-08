<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-09 Phasen: globale, von Workshop-Reihen unabhaengige Liste
 * (PROJECT_SPEC.md Abschnitt 10). Schema und Standardwerte entstehen mit
 * dem M01-Installer; Verwaltungsoberflaeche und persoenliche Reihenfolge
 * folgen in M03/M04 (app/Modules/ReferenceData/README.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phases', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phases');
    }
};
