<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-02 bevorzugte Ansicht (M05, PROJECT_SPEC.md Abschnitt 3: "Umschaltbar
 * ohne Verlust der Suche und Filter; bevorzugte Ansicht speichern").
 * Dasselbe Muster wie `phase_preferences` (M04): Zuordnung über den
 * stabilen Portal-`sub` statt einer Nutzer-Fremdschlüsselbeziehung
 * (keine lokale Benutzerverwaltung, AGENTS.md), reine Anzeigepräferenz
 * ohne Sicherheitsrelevanz (kein Berechtigungscache im Sinne von
 * SSO_CONTRACT.md). Fehlende Zeile bedeutet "kein gespeicherter
 * Wunsch, Standardansicht (Tabelle) gilt".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('portal_sub')->unique();
            $table->string('view'); // 'table' | 'cards'
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_preferences');
    }
};
