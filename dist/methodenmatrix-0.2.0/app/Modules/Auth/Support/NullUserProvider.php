<?php

namespace App\Modules\Auth\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/**
 * Provider, der absichtlich nie einen Benutzer liefert (PROJECT_SPEC.md
 * Abschnitt 1: keine lokale Benutzerverwaltung). Identitaet kommt
 * ausschliesslich vom Vereinsportal per OIDC ueber eine eigene
 * Middleware (app/Modules/Auth), nicht ueber Laravels Auth-Guards.
 *
 * Wird nur benoetigt, weil Illuminate\Session\DatabaseSessionHandler bei
 * SESSION_DRIVER=database intern ueber Auth::guard() die aktuelle
 * Nutzer-ID abfragt (siehe config/auth.php) - Illuminate\Auth\SessionGuard
 * verlangt dafuer zwingend einen echten UserProvider (kein null erlaubt).
 * Da in dieser Anwendung nie ueber den 'web'-Guard eingeloggt wird, liefert
 * dieser Provider konsequent "kein Benutzer gefunden" bzw. "Zugangsdaten
 * ungueltig".
 */
final class NullUserProvider implements UserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        return null;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        // Kein Remember-Me-Mechanismus moeglich ohne echten Provider.
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        return null;
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        return false;
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        // Kein Passwort-Rehashing moeglich ohne echten Provider.
    }
}
