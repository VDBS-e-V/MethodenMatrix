<?php

namespace App\Support\SystemLog;

use Illuminate\Support\Facades\DB;

/**
 * Systemprotokoll (M08, ROADMAP.md: "Systemprotokoll mit 90 Tagen
 * Aufbewahrung") fuer sicherheits-/betriebsrelevante Vorgaenge, die in
 * der technischen Systemuebersicht im Browser sichtbar sein sollen
 * (anders als storage/logs/laravel.log, das nur per SFTP einsehbar ist).
 *
 * Aufbewahrung ohne Scheduler/Cron (kein dauerhafter Worker, AGENTS.md):
 * jeder Schreibvorgang loescht zugleich alle eigenen Eintraege, die
 * aelter als 90 Tage sind ("purge-on-write"). Bei der erwarteten
 * Schreibhaeufigkeit (Update-/Migrations-/Backup-Vorgaenge, nicht jede
 * HTTP-Anfrage) ist das ausreichend guenstig.
 */
final class SystemLogger
{
    public const RETENTION_DAYS = 90;

    /**
     * @param  array<string, mixed>  $context
     */
    public static function info(string $action, string $message, array $context = []): void
    {
        self::write('info', $action, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function warning(string $action, string $message, array $context = []): void
    {
        self::write('warning', $action, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function error(string $action, string $message, array $context = []): void
    {
        self::write('error', $action, $message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private static function write(string $level, string $action, string $message, array $context): void
    {
        DB::table('system_log_entries')->insert([
            'level' => $level,
            'action' => $action,
            'message' => $message,
            'context' => $context === [] ? null : json_encode($context),
            'created_at' => now(),
        ]);

        DB::table('system_log_entries')
            ->where('created_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->delete();
    }
}
