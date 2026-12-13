<?php

namespace App\Modules\Methods\Exceptions;

/**
 * Bearbeitungssperre durch eine andere, noch aktive Sitzung belegt, oder
 * der vorgelegte Sperr-Token ist nicht mehr der aktuelle (serverseitiger
 * Konfliktschutz auch nach abgelaufener Sperre, PROJECT_SPEC.md
 * Abschnitt 5). Fuehrt im Controller zu HTTP 409.
 */
final class LockConflictException extends \RuntimeException
{
    public function __construct(string $message = 'Der Entwurf wurde zwischenzeitlich von einer anderen Sitzung uebernommen.')
    {
        parent::__construct($message);
    }
}
