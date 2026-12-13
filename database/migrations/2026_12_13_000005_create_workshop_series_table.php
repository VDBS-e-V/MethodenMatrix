<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-09 Workshop-Reihen (M04, PROJECT_SPEC.md Abschnitt 10): lokal
 * angelegt, Name Pflicht, Beschreibung optional. Keine zeitliche
 * Ablaufplanung (bewusst kein start/end-Feld).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshop_series', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_series');
    }
};
