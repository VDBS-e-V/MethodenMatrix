<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Exceptions\OidcException;
use App\Modules\Auth\Services\OidcClient;
use App\Modules\Auth\Services\PortalSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Setzt pro geschützter Anfrage einen frischen Userinfo-Abruf voraus – kein
 * anfrageübergreifender Berechtigungs-Cache (ROADMAP.md/SSO_CONTRACT.md).
 * Jede Störung (kein Token, abgelaufen und Refresh schlägt fehl, Portal
 * nicht erreichbar, gesperrtes Konto/unbekannter Client laut Portalantwort)
 * führt fail-closed zur Abmeldung bzw. Sperre – nie zu einem stillen
 * Durchlass mit veralteten Rechten (PROJECT_SPEC.md F-10: "Ausfall Portal:
 * geschützten Zugriff sperren").
 *
 * Die geprüften Angaben (`sub`, Rollen, Qualifikationen, Kontostatus) legt
 * die Middleware unter `$request->attributes->set('portal_user', ...)` für
 * nachfolgende Controller/Policies ab; sie werden nie in die Session
 * geschrieben, um genau diesen Cache zu vermeiden.
 */
final class RequiresPortalSession
{
    public function __construct(
        private readonly OidcClient $client,
        private readonly PortalSession $portalSession,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->portalSession->hasTokens()) {
            return redirect()->route('auth.login');
        }

        $accessToken = $this->ensureFreshAccessToken();

        if ($accessToken === null) {
            $this->portalSession->clear();

            // Nicht auf 'auth.login' umleiten: diese Route leitet selbst
            // sofort zum Vereinsportal weiter (siehe AuthController::login()),
            // rendert also nie eine Seite - der Flash waere beim naechsten
            // Request verloren, ohne je angezeigt worden zu sein. 'home' ist
            // die oeffentliche Seite, auf der der Hinweis tatsaechlich
            // sichtbar wird (siehe HandleInertiaRequests::share(), 'auth_error').
            return redirect()->route('home')->with('auth_error', 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.');
        }

        try {
            $userinfo = $this->client->userinfo($accessToken);
        } catch (OidcException $e) {
            // Portal nicht erreichbar/Fehlerstatus jenseits von 401: fail-closed sperren,
            // nicht durchlassen. Die bestehende Fehlerbehandlung (bootstrap/app.php)
            // rendert 503 bereits als Inertia-Fehlerseite, ohne Stacktrace/Details.
            report($e);

            throw new HttpException(503, 'Vereinsportal nicht erreichbar.', $e);
        }

        if ($userinfo === null) {
            $this->portalSession->clear();

            // Siehe Kommentar oben: 'home' statt 'auth.login', damit der
            // Flash tatsaechlich eine Seite erreicht, die ihn rendert.
            return redirect()->route('home')->with('auth_error', 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.');
        }

        if (! is_string($userinfo['sub'] ?? null) || $userinfo['sub'] === '') {
            $this->portalSession->clear();

            return redirect()->route('home')->with('auth_error', 'Ungültige Antwort des Vereinsportals.');
        }

        $request->attributes->set('portal_user', $userinfo);

        return $next($request);
    }

    /**
     * Liefert ein gültiges Zugriffstoken, erneuert es bei Bedarf über das
     * Refresh-Token. `null`, wenn weder das aktuelle Token noch ein
     * Refresh-Versuch gültig sind.
     */
    private function ensureFreshAccessToken(): ?string
    {
        $expiresAt = $this->portalSession->accessTokenExpiresAt();

        // Kleine Sicherheitsmarge, damit das Token nicht genau während der Anfrage abläuft.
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
