<?php

namespace App\Modules\Methods\Exceptions;

/**
 * Ein bereits vorhandener Entwurf gehoert einer anderen Person und die
 * aufrufende Person hat keine Administrationsrechte. Der Controller
 * antwortet darauf wie bei einer nicht vorhandenen Ressource (404) -
 * "ohne Offenlegung seiner Inhalte" (PROJECT_SPEC.md Abschnitt 5): die
 * Existenz und erst recht der Inhalt des fremden Entwurfs duerfen nicht
 * erkennbar werden.
 */
final class ForeignDraftException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Entwurf nicht gefunden oder keine Berechtigung.');
    }
}
