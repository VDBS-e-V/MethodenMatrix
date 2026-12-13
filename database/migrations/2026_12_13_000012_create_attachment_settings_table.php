<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F-07 Anhänge (M06, PROJECT_SPEC.md Abschnitt 8): "Größenlimit durch
 * Administration konfigurierbar, begrenzt durch Hosting." Bewusst eine
 * einzeilige Einstellungstabelle (immer `id=1`) statt eines generischen
 * Schlüssel-Wert-Speichers, da dies die einzige im MVP benötigte
 * administrierbare Einstellung ist - eine vollständige
 * "Systemübersicht/technische Einstellungen"-Oberfläche ist laut
 * ROADMAP.md ausdrücklich erst M08 (F-05, "Administration zusätzlich:
 * ... technische Einstellungen"), nicht M06. Siehe
 * AttachmentSettingsService für Lese-/Schreibzugriff inkl. Vorgabewert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachment_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('max_size_bytes');
            $table->timestamps();
        });

        // Literal statt Verweis auf AttachmentSettingsService::DEFAULT_MAX_SIZE_BYTES
        // (keine App-Klassen-Importe in Migrationen, analog zu den
        // übrigen Migrationen dieses Projekts); beide Stellen halten
        // denselben Wert (10 MiB), siehe dortiger Code-Kommentar.
        DB::table('attachment_settings')->insert([
            'id' => 1,
            'max_size_bytes' => 10 * 1024 * 1024,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('attachment_settings');
    }
};
