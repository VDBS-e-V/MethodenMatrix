<?php

namespace App\Modules\Auth\Support;

use Illuminate\Http\Request;

/**
 * Gemeinsame Hilfsmethoden zum Lesen der von RequiresPortalSession
 * geprueften Portal-Angaben (`$request->attributes->get('portal_user')`)
 * sowie zur Durchsetzung von ACCESS_MANAGE. Bis M04 lag diese Logik
 * privat und dupliziert in MethodController; mit dem ReferenceData-Modul
 * (Phasen-/Sozialform-Verwaltung) kommt eine zweite Verwendungsstelle
 * hinzu, daher Extraktion in diesen Trait (reines Refactoring, keine
 * Verhaltensaenderung fuer M03).
 */
trait InteractsWithPortalUser
{
    /** @return list<string> */
    private function roles(Request $request): array
    {
        $portalUser = $request->attributes->get('portal_user', []);

        return array_values(array_filter((array) ($portalUser['roles'] ?? []), 'is_string'));
    }

    private function sub(Request $request): string
    {
        $portalUser = $request->attributes->get('portal_user', []);

        return (string) ($portalUser['sub'] ?? '');
    }

    /** @param  list<string>  $roles */
    private function ensureManager(array $roles): void
    {
        if (RoleAuthorizer::contentAccess($roles) !== RoleAuthorizer::ACCESS_MANAGE) {
            abort(403);
        }
    }
}
