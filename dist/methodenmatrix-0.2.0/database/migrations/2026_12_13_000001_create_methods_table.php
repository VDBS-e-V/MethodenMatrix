<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-03/F-04 Methoden (M03, siehe docs/PROJECT_SPEC.md Abschnitt 4/5 und
 * docs/OPEN_QUESTIONS.md O09/O10). Stabile Identitaet je Methode; der
 * eigentliche Inhalt (Entwurf, veroeffentlichter Stand, Historie) liegt in
 * method_versions. `archived_at` betrifft die gesamte Methode (F-05:
 * Archivieren/Wiederherstellen, endgueltiges Loeschen erst danach).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('methods', function (Blueprint $table) {
            $table->id();
            // Portal-`sub` der erstellenden Person (keine lokale
            // Benutzerverwaltung, AGENTS.md-Leitplanke) – rein informativ,
            // keine Fremdschluessel-Beziehung zu einer lokalen Nutzertabelle.
            $table->string('created_by');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('archived_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('methods');
    }
};
