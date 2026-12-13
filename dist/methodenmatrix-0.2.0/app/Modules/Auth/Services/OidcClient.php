<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Exceptions\OidcException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;

/**
 * OIDC-Client gegen das Vereinsportal: Authorization Code + PKCE S256,
 * ID-Token-Validierung über JWKS, Userinfo-Abruf. Siehe SSO_CONTRACT.md für
 * den vollständigen Vertrag; diese Klasse implementiert nur die Client-Seite,
 * keine Annahmen über intern nicht offengelegtes Portalverhalten.
 */
final class OidcClient
{
    public function __construct(
        private readonly OidcDiscoveryClient $discovery,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $redirectUri,
        private readonly string $scopes,
    ) {}

    public function authorizationUrl(string $state, string $nonce, string $codeChallenge): string
    {
        $endpoint = $this->discovery->discovery()['authorization_endpoint'];

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'scope' => $this->scopes,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return $endpoint.'?'.$query;
    }

    /**
     * Tauscht den Autorisierungscode gegen Tokens, validiert das ID-Token
     * gegen den erwarteten `nonce` und liefert die geprüften Claims sowie
     * die für die Sitzung zu speichernden Tokens zurück.
     *
     * @return array{tokens: array{access_token: string, refresh_token: ?string, expires_at: int}, id_token_claims: array<string, mixed>}
     */
    public function exchangeCode(string $code, string $codeVerifier, string $expectedNonce): array
    {
        $endpoint = $this->discovery->discovery()['token_endpoint'];

        $response = Http::asForm()->timeout(10)->post($endpoint, [
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'code' => $code,
            'code_verifier' => $codeVerifier,
        ]);

        if ($response->failed()) {
            throw new OidcException('Vereinsportal-Token-Endpunkt hat den Autorisierungscode abgelehnt.');
        }

        /** @var array{access_token?: string, refresh_token?: string, id_token?: string, expires_in?: int} $body */
        $body = $response->json();

        if (! is_string($body['access_token'] ?? null) || ! is_string($body['id_token'] ?? null)) {
            throw new OidcException('Vereinsportal-Token-Antwort ohne access_token/id_token.');
        }

        $claims = $this->validateIdToken($body['id_token'], $expectedNonce);

        $expiresIn = is_int($body['expires_in'] ?? null) ? $body['expires_in'] : 3600;

        return [
            'tokens' => [
                'access_token' => $body['access_token'],
                'refresh_token' => is_string($body['refresh_token'] ?? null) ? $body['refresh_token'] : null,
                'expires_at' => now()->timestamp + $expiresIn,
            ],
            'id_token_claims' => $claims,
        ];
    }

    /**
     * Erneuert den Zugriffstoken über das Refresh-Token. Liefert `null` bei
     * Widerruf/Ablehnung (z. B. nach zentralem Sitzungsende oder
     * Rollenentzug, siehe VP-04/VP-05) – der Aufrufer behandelt das
     * fail-closed als Sitzungsende, nie als stillen Fallback.
     *
     * @return array{access_token: string, refresh_token: ?string, expires_at: int}|null
     */
    public function refresh(string $refreshToken): ?array
    {
        $endpoint = $this->discovery->discovery()['token_endpoint'];

        $response = Http::asForm()->timeout(10)->post($endpoint, [
            'grant_type' => 'refresh_token',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $refreshToken,
            'scope' => $this->scopes,
        ]);

        if ($response->failed()) {
            return null;
        }

        /** @var array{access_token?: string, refresh_token?: string, expires_in?: int} $body */
        $body = $response->json();

        if (! is_string($body['access_token'] ?? null)) {
            return null;
        }

        $expiresIn = is_int($body['expires_in'] ?? null) ? $body['expires_in'] : 3600;

        return [
            'access_token' => $body['access_token'],
            // Portale, die beim Refresh kein neues Refresh-Token ausgeben, behalten das alte (Rotation ist optional).
            'refresh_token' => is_string($body['refresh_token'] ?? null) ? $body['refresh_token'] : $refreshToken,
            'expires_at' => now()->timestamp + $expiresIn,
        ];
    }

    /**
     * Aktuelle Benutzerangaben – genau ein Abruf je geschützter Anfrage,
     * kein anfrageübergreifender Cache (SSO_CONTRACT.md). `null` bei
     * ungültigem/abgelaufenem Token (401); jeder sonstige Fehlerstatus wirft
     * eine OidcException, damit der Aufrufer fail-closed sperrt statt den
     * Fehler mit einem 401 zu verwechseln.
     *
     * @return array<string, mixed>|null
     */
    public function userinfo(string $accessToken): ?array
    {
        $endpoint = $this->discovery->discovery()['userinfo_endpoint'];

        $response = Http::withToken($accessToken)->timeout(10)->get($endpoint);

        if ($response->status() === 401) {
            return null;
        }

        if ($response->failed()) {
            throw new OidcException("Vereinsportal-Userinfo-Endpunkt antwortete mit Status {$response->status()}.");
        }

        /** @var array<string, mixed> $body */
        $body = $response->json();

        return $body;
    }

    /**
     * Prüft Signatur (RS256 über JWKS), Issuer, Audience, Ablauf und
     * `nonce` eines ID-Tokens. Wirft bei jedem Fehler fail-closed eine
     * OidcException; `firebase/php-jwt` prüft dabei bereits `exp`/`iat`/`nbf`.
     *
     * @return array<string, mixed>
     */
    private function validateIdToken(string $idToken, string $expectedNonce): array
    {
        $discovery = $this->discovery->discovery();
        $jwks = $this->discovery->jwks();

        try {
            $keys = JWK::parseKeySet($jwks);
            $decoded = JWT::decode($idToken, $keys);
        } catch (\Throwable $e) {
            throw new OidcException('Vereinsportal-ID-Token-Signatur ungültig: '.$e->getMessage(), previous: $e);
        }

        /** @var array<string, mixed> $claims */
        $claims = (array) json_decode((string) json_encode($decoded), associative: true);

        if (($claims['iss'] ?? null) !== $discovery['issuer']) {
            throw new OidcException('Vereinsportal-ID-Token: unerwarteter Issuer.');
        }

        $audience = $claims['aud'] ?? null;
        $audienceOk = $audience === $this->clientId
            || (is_array($audience) && in_array($this->clientId, $audience, true));

        if (! $audienceOk) {
            throw new OidcException('Vereinsportal-ID-Token: unerwartete Audience.');
        }

        if (! is_string($claims['nonce'] ?? null) || ! hash_equals($claims['nonce'], $expectedNonce)) {
            throw new OidcException('Vereinsportal-ID-Token: nonce stimmt nicht mit dem Autorisierungsvorgang überein.');
        }

        if (! is_string($claims['sub'] ?? null) || $claims['sub'] === '') {
            throw new OidcException('Vereinsportal-ID-Token ohne sub-Claim.');
        }

        return $claims;
    }
}
