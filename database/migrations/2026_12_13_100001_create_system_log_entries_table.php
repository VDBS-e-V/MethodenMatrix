<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M08 Systemprotokoll (ROADMAP.md: "Systemprotokoll mit 90 Tagen
 * Aufbewahrung"). Bewusst eine eigene, von Laravels Standard-Logdatei
 * (storage/logs/laravel.log) getrennte Tabelle: die Logdatei ist nur per
 * SFTP einsehbar (STRATO ohne Konsole), das Systemprotokoll soll aber in
 * der technischen Systemübersicht (M08) im Browser angezeigt werden.
 * Aufbewahrung wird nicht per Scheduler/Cron durchgesetzt (kein
 * dauerhafter Worker, AGENTS.md), sondern "purge-on-write" bei jedem
 * neuen Eintrag (siehe App\Support\SystemLog\SystemLogger).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_log_entries', function (Blueprint $table) {
            $table->id();
            $table->string('level');
            $table->string('action');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_log_entries');
    }
};
