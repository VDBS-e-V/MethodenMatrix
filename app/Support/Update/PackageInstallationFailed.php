<?php

namespace App\Support\Update;

use RuntimeException;

/**
 * Wird geworfen, wenn das Einspielen eines signierten Release-Pakets in
 * einem der Schritte (Entpacken, Dateien übernehmen, Migration)
 * fehlschlägt. Trägt bewusst die genaue Phase im Namen des Vorgangs mit,
 * damit das Systemprotokoll und eine spätere, manuelle Fehlerbehebung
 * nachvollziehen können, wie weit der Vorgang kam - siehe
 * PackageInstaller::install() und die dort dokumentierte
 * Wiederanlauf-Entscheidung (kein automatischer Rollback auf Shared
 * Hosting ohne Konsole, docs/DECISIONS.md M08/O15).
 */
final class PackageInstallationFailed extends RuntimeException
{
    public function __construct(public readonly string $stage, string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
