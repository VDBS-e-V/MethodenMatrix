<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-03 Sozialform: mindestens eine aus verwaltbarer Liste je
 * veroeffentlichtem Stand (M03). Sozialformen duerfen nur geloescht
 * werden, wenn kein Stand mehr darauf verweist (PROJECT_SPEC.md
 * Abschnitt 6) – daher restrictOnDelete statt cascade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('method_version_social_form', function (Blueprint $table) {
            $table->foreignId('method_version_id')->constrained('method_versions')->cascadeOnDelete();
            $table->foreignId('social_form_id')->constrained('social_forms')->restrictOnDelete();

            $table->primary(['method_version_id', 'social_form_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('method_version_social_form');
    }
};
