<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Exceptions\OidcException;

/**
 * Bestmögliche, NICHT fail-closed Ermittlung des angemeldeten
 * Vereinsportal-Benutzers für reine Anzeigezwecke (Header auf der
 * allgemeinen Fehlerseite, siehe bootstrap/app.php und
 * HandleInertiaRequests::share()).
 *
 * Anders als RequiresPortalSession (die bei jeder Störung die Sitzung
 * sperrt/umleitet, weil dort echter geschützter Zugriff auf dem Spiel
 * steht) geht es hier nur um eine kosmetische Anzeige-Entscheidung
 * ("angemeldet" oder "abgemeldet" im Header einer Fehlerseite) - ein
 * nicht erreichbares Portal, ein abgelaufenes Token oder ein
 * fehlgeschlagener Refresh führen hier schlicht zu `null` (abgemeldete
 * Ansicht), nie zu einer eigenen Fehlerseite oder Weiterleitung. Die
 * Logik zur Token-Auffrischung ist bewusst dupliziert statt mit
 * RequiresPortalSession geteilt: beide Klassen behandeln denselben
 * Rohbaustein (gültiges Zugriffstoken besorgen), aber mit unterschiedlicher
 * Fehlersemantik - eine gemeinsame Abstraktion wäre hier mehr
 * Indirektion als Nutzen.
 */
final class PortalUserResolver
{
    public function __construct(
        private readonly OidcClient $client,
        private readonly PortalSession $portalSession,
    ) {}

    /**
     * @return array<string, mixed>|null
     */
    public function resolveBestEffort(): ?array
    {
        if (! $this->portalSession->hasTokens()) {
            return null;
        }

        $accessToken = $this->freshAccessToken();

        if ($accessToken === null) {
            return null;
        }

        try {
            $userinfo = $this->client->userinfo($accessToken);
        } catch (OidcException) {
            return null;
        }

        if ($userinfo === null || ! is_string($userinfo['sub'] ?? null) || $userinfo['sub'] === '') {
            return null;
        }

        return $userinfo;
    }

    private function freshAccessToken(): ?string
    {
        $expiresAt = $this->portalSession->accessTokenExpiresAt();

        if ($expiresAt !== null && $expiresAt > now()->timestamp + 5) {
            return $this->portalSession->accessToken();
        }

        $refreshToken = $this->portalSession->refreshToken();

        if ($refreshToken === null) {
            return $this->portalSession->accessToken();
        }

        $refreshed = $this->client->refresh($refreshToken);

        if ($refreshed === null) {
            return null;
        }

        $this->portalSession->storeTokens($refreshed);

        return $refreshed['access_token'];
    }
}
