<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Exceptions\OidcException;
use App\Modules\Auth\Services\OidcClient;
use App\Modules\Auth\Services\PortalSession;
use App\Modules\Auth\Support\Pkce;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login/Callback/Logout für die SSO-Anbindung ans Vereinsportal (M02,
 * SSO_CONTRACT.md). Kein lokaler Login/Passwort (PROJECT_SPEC.md F-10).
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly OidcClient $client,
        private readonly PortalSession $portalSession,
    ) {}

    /**
     * Startet den Autorisierungscode-Fluss mit PKCE S256, state und nonce.
     * Ist das Vereinsportal (bzw. dessen Discovery-Dokument) schon hier
     * nicht erreichbar, führt das fail-closed zu einer allgemeinen
     * Fehlermeldung statt zu einem rohen Serverfehler (siehe DECISIONS.md).
     */
    public function login(): RedirectResponse
    {
        $state = Pkce::generateState();
        $nonce = Pkce::generateNonce();
        $codeVerifier = Pkce::generateCodeVerifier();

        try {
            $authorizationUrl = $this->client->authorizationUrl($state, $nonce, Pkce::codeChallengeFor($codeVerifier));
        } catch (OidcException $e) {
            Log::warning('Vereinsportal-Anmeldung: Portal beim Start des Anmeldevorgangs nicht erreichbar.', ['message' => $e->getMessage()]);

            return redirect()->route('home')->with('auth_error', 'Das Vereinsportal ist gerade nicht erreichbar. Bitte später erneut versuchen.');
        }

        $this->portalSession->startFlow([
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
        ]);

        return redirect()->away($authorizationUrl);
    }

    /**
     * Verarbeitet den Rückruf des Vereinsportals. Jede Abweichung (fehlendes
     * `code`, unpassendes/abgelaufenes `state`, ungültiges ID-Token) wird
     * fail-closed als abgelehnte Anmeldung behandelt – nie als stiller
     * Fallback auf eine vorherige Sitzung.
     */
    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            Log::info('Vereinsportal-Anmeldung vom Portal abgelehnt.', ['error' => (string) $request->string('error')]);

            return redirect()->route('home')->with('auth_error', 'Die Anmeldung wurde abgebrochen.');
        }

        $state = (string) $request->string('state');
        $code = (string) $request->string('code');

        if ($state === '' || $code === '') {
            return redirect()->route('home')->with('auth_error', 'Ungültiger Rückruf vom Vereinsportal.');
        }

        $flow = $this->portalSession->consumeFlow($state);

        if ($flow === null) {
            return redirect()->route('home')->with('auth_error', 'Der Anmeldevorgang ist abgelaufen oder ungültig. Bitte erneut anmelden.');
        }

        try {
            $result = $this->client->exchangeCode($code, $flow['code_verifier'], $flow['nonce']);
        } catch (OidcException $e) {
            Log::warning('Vereinsportal-Anmeldung fehlgeschlagen.', ['message' => $e->getMessage()]);

            return redirect()->route('home')->with('auth_error', 'Die Anmeldung beim Vereinsportal ist fehlgeschlagen. Bitte erneut versuchen.');
        }

        $this->portalSession->storeTokens($result['tokens']);

        return redirect()->route('dashboard');
    }

    /**
     * Beendet die lokale Sitzung und leitet anschließend auf die
     * selektive Abmeldeseite des Vereinsportals weiter (VP-03,
     * `GET/POST /konto/anwendungen/abmelden?client_id=…[&post_logout_redirect_uri=…]`).
     * Die auslösende Anwendung (MethodenMatrix, über `client_id`) wird dort
     * laut Vertrag immer abgemeldet; weitere verbundene Anwendungen und die
     * Portal-Websitzung selbst kann die Person dort zusätzlich einzeln
     * abwählen (Standard: nur MethodenMatrix). Kein lokaler Tokenwiderruf
     * ohne diesen Portalaufruf – sonst blieben die Tokens beim Portal
     * gueltig, nur die lokale Sitzung waere weg.
     *
     * War lokal keine Sitzung aktiv, entfällt der Umweg über das Portal.
     *
     * Aufgerufen per Inertia `router.post()` (Dashboard.jsx): ein normaler
     * `redirect()->away()` würde dort als XHR interpretiert und am
     * fremden Portal-Origin an CORS scheitern. `Inertia::location()`
     * liefert stattdessen einen `409`mit `X-Inertia-Location`-Header, den
     * der Inertia-Client als echten `window.location`-Sprung ausführt.
     */
    public function logout(): Response
    {
        $hadSession = $this->portalSession->hasTokens();

        $this->portalSession->clear();

        if (! $hadSession) {
            return Inertia::location(route('home'));
        }

        $baseUrl = rtrim((string) config('services.vereinsportal.base_url'), '/');
        $clientId = (string) config('services.vereinsportal.client_id');

        $query = http_build_query([
            'client_id' => $clientId,
            'post_logout_redirect_uri' => route('home'),
        ]);

        return Inertia::location("{$baseUrl}/konto/anwendungen/abmelden?{$query}");
    }
}
