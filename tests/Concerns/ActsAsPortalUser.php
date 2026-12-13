<?php

namespace Tests\Concerns;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;

/**
 * Wiederverwendbarer Login-Helfer fuer Feature-Tests, die eine aktive
 * Vereinsportal-Sitzung voraussetzen (Middleware RequiresPortalSession).
 * Simuliert das Portal per Http::fake() (siehe tests/Feature/Auth/LoginTest.php
 * fuer den Grundfluss) statt gegen ein echtes Portal zu testen - ein echter
 * Vereinsportal-Testclient existiert laut docs/DECISIONS.md fuer die
 * automatisierte CI nicht.
 *
 * Jeder Aufruf von loginAsPortalUser() durchlaeuft den echten Autorisierungs-
 * code-Fluss (GET /login -> GET /auth/callback) und hinterlaesst eine echte,
 * im Testclient fortbestehende Session - nachfolgende Requests im selben
 * Test sind damit "eingeloggt", ganz ohne Session-Zustand zu faelschen.
 */
trait ActsAsPortalUser
{
    private const PORTAL_ISSUER = 'https://portal.example.test';

    private const PORTAL_CLIENT_ID = 'methodenmatrix-test-client';

    private ?OpenSSLAsymmetricKey $portalPrivateKey = null;

    /** @var array<string, mixed>|null */
    private ?array $portalJwks = null;

    /**
     * Haelt die "aktuellen" Rollen/Qualifikationen der eingeloggten Person;
     * von der userinfo-Fake-Closure unten live gelesen. Wird von
     * loginAsPortalUser() und changePortalUserRoles() aktualisiert.
     *
     * @var array<string, mixed>
     */
    private array $currentPortalUserinfo = [];

    protected function fakePortal(): void
    {
        config([
            'services.vereinsportal.base_url' => self::PORTAL_ISSUER,
            'services.vereinsportal.client_id' => self::PORTAL_CLIENT_ID,
            'services.vereinsportal.client_secret' => 'test-secret',
            'services.vereinsportal.redirect_uri' => 'https://methodenmatrix.example.test/auth/callback',
            'services.vereinsportal.scopes' => 'openid profile roles qualifications',
        ]);

        [$this->portalPrivateKey, $this->portalJwks] = $this->generatePortalKeyPair();

        // Http::fake() ist additiv: fuer dieselbe URL gewinnt immer der
        // zuerst registrierte Stub (siehe LoginTest.php). Die userinfo-URL
        // wird deshalb hier EINMALIG mit einer Closure gefaked, die bei
        // jedem Aufruf live aus $this->currentPortalUserinfo liest - so kann
        // changePortalUserRoles() die Antwort aendern, ohne die URL erneut
        // (und wirkungslos) zu faken.
        Http::fake([
            self::PORTAL_ISSUER.'/.well-known/openid-configuration' => Http::response([
                'issuer' => self::PORTAL_ISSUER,
                'authorization_endpoint' => self::PORTAL_ISSUER.'/oauth/authorize',
                'token_endpoint' => self::PORTAL_ISSUER.'/oauth/token',
                'userinfo_endpoint' => self::PORTAL_ISSUER.'/oauth/userinfo',
                'jwks_uri' => self::PORTAL_ISSUER.'/.well-known/jwks.json',
            ]),
            self::PORTAL_ISSUER.'/.well-known/jwks.json' => Http::response($this->portalJwks),
            self::PORTAL_ISSUER.'/oauth/userinfo' => function () {
                return Http::response($this->currentPortalUserinfo);
            },
        ]);
    }

    /**
     * @param  string[]  $roles
     * @param  string[]  $qualifications
     */
    protected function loginAsPortalUser(string $sub, array $roles = [], array $qualifications = []): void
    {
        // Schon vor dem Callback setzen: die userinfo-Fake-Closure aus
        // fakePortal() liest diesen Zustand live, und ein Dashboard-Aufruf
        // kurz nach dem Callback (z. B. durch die Middleware) soll bereits
        // die richtige Antwort bekommen.
        $this->currentPortalUserinfo = [
            'sub' => $sub,
            'name' => $sub,
            'roles' => $roles,
            'qualifications' => $qualifications,
        ];

        $location = (string) $this->get('/login')->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        [$state, $nonce] = [$query['state'], $query['nonce']];

        $idToken = JWT::encode([
            'iss' => self::PORTAL_ISSUER,
            'aud' => self::PORTAL_CLIENT_ID,
            'sub' => $sub,
            'nonce' => $nonce,
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(5)->timestamp,
        ], $this->portalPrivateKey, 'RS256', 'test-key-1');

        // Nur den Token-Endpunkt (pro Login mit neuem id_token) erneut
        // faken - die URL unterscheidet sich von userinfo, daher kein
        // "erster Stub gewinnt"-Konflikt mit der Closure aus fakePortal().
        Http::fake([
            self::PORTAL_ISSUER.'/oauth/token' => Http::response([
                'access_token' => 'test-access-token-'.$sub,
                'refresh_token' => 'test-refresh-token-'.$sub,
                'id_token' => $idToken,
                'expires_in' => 3600,
            ]),
        ]);

        $this->get('/auth/callback?'.http_build_query(['code' => 'test-code-'.$sub, 'state' => $state]))
            ->assertRedirect('/dashboard');
    }

    /**
     * Aendert die Rollen der bereits eingeloggten Person fuer alle
     * nachfolgenden Requests - RequiresPortalSession ruft userinfo() pro
     * Anfrage frisch ab (kein Cache, SSO_CONTRACT.md), eine
     * Rollenaenderung muss also ohne erneuten Login wirksam werden.
     *
     * Http::fake() ist additiv (siehe fakePortal()); ein erneuter Fake auf
     * dieselbe userinfo-URL wuerde ignoriert. Stattdessen wird nur der
     * Zustand aktualisiert, den die dort einmalig registrierte Closure bei
     * jedem Aufruf frisch ausliest.
     *
     * @param  string[]  $roles
     */
    protected function changePortalUserRoles(string $sub, array $roles): void
    {
        $this->currentPortalUserinfo = [
            'sub' => $sub,
            'name' => $sub,
            'roles' => $roles,
            'qualifications' => [],
        ];
    }

    /**
     * @return array{0: OpenSSLAsymmetricKey, 1: array<string, mixed>}
     */
    private function generatePortalKeyPair(): array
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        $details = openssl_pkey_get_details($resource);

        $n = rtrim(strtr(base64_encode($details['rsa']['n']), '+/', '-_'), '=');
        $e = rtrim(strtr(base64_encode($details['rsa']['e']), '+/', '-_'), '=');

        return [$resource, [
            'keys' => [[
                'kty' => 'RSA',
                'use' => 'sig',
                'alg' => 'RS256',
                'kid' => 'test-key-1',
                'n' => $n,
                'e' => $e,
            ]],
        ]];
    }
}
