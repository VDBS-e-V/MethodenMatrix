<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-09 Zuordnung Methode <-> Workshop-Reihe (M04). Auf `methods` (nicht
 * `method_versions`) bezogen, da die Zuordnung eine Eigenschaft der
 * Methode als Ganzes ist (Kategorisierung), unabhaengig vom aktuellen
 * Entwurfs-/Veroeffentlichungsstand (PROJECT_SPEC.md Abschnitt 10:
 * "Löschen der Reihe entfernt Verknüpfungen, nicht Methoden" - keine
 * Versionierung dieser Zuordnung vorgesehen). `cascadeOnDelete` auf
 * beiden Seiten: Löschen der Reihe oder der Methode entfernt nur die
 * Verknüpfung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('method_workshop_series', function (Blueprint $table) {
            $table->foreignId('method_id')->constrained('methods')->cascadeOnDelete();
            $table->foreignId('workshop_series_id')->constrained('workshop_series')->cascadeOnDelete();

            $table->primary(['method_id', 'workshop_series_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('method_workshop_series');
    }
};
