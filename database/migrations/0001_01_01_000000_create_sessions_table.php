<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sitzungsspeicher (database-Treiber). Enthaelt bewusst keine
     * lokale Benutzertabelle/Passwoerter – Identitaet kommt ausschliesslich
     * vom Vereinsportal (siehe SSO_CONTRACT.md, PROJECT_SPEC.md Abschnitt 15:
     * "Nur Portal-UUID, Praeferenzen, notwendige Bearbeitungsreferenzen
     * lokal").
     */
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            // Standard-Laravel-Spalte; bleibt leer, da es keine lokale
            // Benutzertabelle gibt (kein App\Models\User, kein
            // 'auth.providers.users.model'). Die eigentliche Identitaet
            // (Portal-UUID, Rollen, Qualifikationen) wird ab M02 nicht
            // hier, sondern pro Anfrage frisch vom Portal abgerufen
            // (SSO_CONTRACT.md: kein anfrageuebergreifender Cache).
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
