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

    /** Startet den Autorisierungscode-Fluss mit PKCE S256, state und nonce. */
    public function login(): RedirectResponse
    {
        $state = Pkce::generateState();
        $nonce = Pkce::generateNonce();
        $codeVerifier = Pkce::generateCodeVerifier();

        $this->portalSession->startFlow([
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
        ]);

        return redirect()->away(
            $this->client->authorizationUrl($state, $nonce, Pkce::codeChallengeFor($codeVerifier))
        );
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
     * Beendet nur die lokale Sitzung (kein Tokenwiderruf beim Portal). Für
     * eine zentrale/selektive Abmeldung leitet die aufrufende Seite stattdessen
     * auf die Portal-Auswahlseite (VP-03); siehe LogoutController (Task "Selektive
     * Abmeldung und zentrale Sitzungsprüfung").
     */
    public function logout(): RedirectResponse
    {
        $this->portalSession->clear();

        return redirect()->route('home');
    }
}
