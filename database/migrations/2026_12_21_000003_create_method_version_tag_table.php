<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Siehe Migrations-Docblock von tags.php: cascadeOnDelete auf beiden
 * Seiten, da Schlagwörter (anders als Phase/Sozialform) keine
 * verpflichtende Zuordnung sind.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('method_version_tag', function (Blueprint $table) {
            $table->foreignId('method_version_id')->constrained('method_versions')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->primary(['method_version_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('method_version_tag');
    }
};
