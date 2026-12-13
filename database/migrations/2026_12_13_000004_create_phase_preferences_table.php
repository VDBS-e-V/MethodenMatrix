<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-09 persönliche Phasenreihenfolge (M04, PROJECT_SPEC.md Abschnitt 10,
 * Testfall M04-A06). Keine lokale Benutzerverwaltung (AGENTS.md) – daher
 * Zuordnung über den stabilen Portal-`sub` als String statt einer
 * Fremdschlüsselbeziehung auf eine (nicht existierende) Nutzertabelle.
 *
 * `phase_order` speichert die vom Nutzer zuletzt gespeicherte Reihenfolge
 * als JSON-Array von Phasen-IDs. Dies ist bewusst **kein**
 * Berechtigungs-/Zugriffscache im Sinne von SSO_CONTRACT.md (keine
 * Rollen-/Zugriffsentscheidung, reine Anzeigepräferenz ohne
 * Sicherheitsrelevanz) und widerspricht daher nicht der dortigen Vorgabe
 * "kein anfrageübergreifender Berechtigungs-Cache".
 *
 * Fehlende Zeile für einen `sub` bedeutet "keine persönliche Einstellung,
 * zentraler Standard gilt" (PhasePreferenceService::resolveOrder()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phase_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('portal_sub')->unique();
            $table->json('phase_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phase_preferences');
    }
};
