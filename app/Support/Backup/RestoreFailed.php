<?php

namespace App\Support\Backup;

use RuntimeException;

/**
 * Wird geworfen, wenn eine Wiederherstellung (Restore, M08) in einer
 * ihrer Phasen fehlschlägt. Siehe BackupService::restore() für das
 * dokumentierte Wiederanlauf-Verhalten (kein automatischer Rollback,
 * Wartungsmodus bleibt aktiv).
 */
final class RestoreFailed extends RuntimeException
{
    public function __construct(public readonly string $stage, string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
