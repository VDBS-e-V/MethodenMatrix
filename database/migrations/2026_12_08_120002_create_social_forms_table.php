<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-09 Sozialformen: verwaltbare Liste (PROJECT_SPEC.md Abschnitt 10).
 * Schema und Standardwerte entstehen mit dem M01-Installer;
 * Verwaltungsoberflaeche folgt in M03/M04
 * (app/Modules/ReferenceData/README.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_forms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_forms');
    }
};
