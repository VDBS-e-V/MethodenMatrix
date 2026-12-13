<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-01 Startseite (M05, PROJECT_SPEC.md Abschnitt 2): "Nutzer*innen
 * können Reihen und Phasen ein-/ausblenden und individuell sortieren;
 * Einstellungen pro Portal-UUID speichern. Andere Reihen bleiben
 * zugänglich." Dasselbe `portal_sub`-Muster wie `phase_preferences`
 * (M04) - aber anders als dort wird hier bewusst **keine** vollständige
 * Permutation verlangt: die gespeicherte Liste ist die sichtbare
 * Teilmenge in gewünschter Reihenfolge, alles andere ist auf der
 * Startseite ausgeblendet (nicht gelöscht/gesperrt, siehe
 * HomepagePreferenceService).
 *
 * Getrennt von `phase_preferences`: jene Tabelle ist laut
 * PROJECT_SPEC.md Abschnitt 10 die globale "persönliche
 * Anzeigereihenfolge" der Phasen (keine Ausblendoption, volle
 * Permutation verpflichtend, Testfall M04-A06) und wird an anderer
 * Stelle verwendet; diese Tabelle ist eine reine
 * Startseiten-Darstellungspräferenz mit Ausblendoption für Phasen UND
 * Workshop-Reihen.
 *
 * Fehlende Zeile bedeutet "keine persönliche Einstellung": alle Phasen/
 * Workshop-Reihen sichtbar, Standardreihenfolge gilt (siehe
 * HomepagePreferenceService::resolvePhases()/resolveWorkshopSeries()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('portal_sub')->unique();
            $table->json('visible_phase_ids')->nullable();
            $table->json('visible_workshop_series_ids')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_preferences');
    }
};
