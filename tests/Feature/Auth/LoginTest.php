<?php

namespace Tests\Feature\Auth;

use App\Support\Installer\InstallerLock;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

/**
 * M02-E02 (Grundlage): OIDC-Autorisierungscode-Fluss mit PKCE S256 gegen
 * ein simuliertes Portal (Http::fake), da der echte Vereinsportal-Client
 * laut Projektverantwortlichem noch nicht angelegt ist (siehe
 * DECISIONS.md, 2026-12-10). Reale Integrations-/Regressionstests gegen
 * das echte Portal (M02-E05/E06/E07) folgen, sobald der Client existiert.
 *
 * Deckt ab: Happy-Path-Login inkl. ID-Token-Validierung, Ablehnung bei
 * state-Mismatch, Ablehnung bei abgelaufenem Vorgang, und dass zwei
 * parallele Anmeldeversuche (zwei Tabs) sich nicht gegenseitig
 * durcheinanderbringen.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://portal.example.test';

    private const CLIENT_ID = 'methodenmatrix-test-client';

    private OpenSSLAsymmetricKey $privateKey;

    /** @var array<string, mixed> */
    private array $jwks;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();

        config([
            'services.vereinsportal.base_url' => self::ISSUER,
            'services.vereinsportal.client_id' => self::CLIENT_ID,
            'services.vereinsportal.client_secret' => 'test-secret',
            'services.vereinsportal.redirect_uri' => 'https://methodenmatrix.example.test/auth/callback',
            'services.vereinsportal.scopes' => 'openid profile roles qualifications',
        ]);

        [$this->privateKey, $this->jwks] = $this->generateTestKeyPair();

        Http::fake([
            self::ISSUER.'/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER.'/oauth/authorize',
                'token_endpoint' => self::ISSUER.'/oauth/token',
                'userinfo_endpoint' => self::ISSUER.'/oauth/userinfo',
                'jwks_uri' => self::ISSUER.'/.well-known/jwks.json',
            ]),
            self::ISSUER.'/.well-known/jwks.json' => Http::response($this->jwks),
        ]);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_login_redirects_to_authorization_endpoint_with_pkce_and_random_values(): void
    {
        $response = $this->get('/login');

        $response->assertRedirect();
        $location = $response->headers->get('Location');

        $this->assertStringStartsWith(self::ISSUER.'/oauth/authorize?', (string) $location);

        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

        $this->assertSame('code', $query['response_type']);
        $this->assertSame(self::CLIENT_ID, $query['client_id']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertNotEmpty($query['state']);
        $this->assertNotEmpty($query['nonce']);
        $this->assertNotEmpty($query['code_challenge']);
    }

    /**
     * Regressionstest (2026-12-12, siehe DECISIONS.md): Ein realer Nutzer
     * erhielt einen rohen 500, weil das Portal beim Start des
     * Anmeldevorgangs (Discovery-Dokument) nicht erreichbar war und
     * `AuthController::login()` die daraus resultierende OidcException
     * nicht abfing.
     */
    public function test_login_handles_unreachable_discovery_document_gracefully(): void
    {
        // Eigener Issuer-Host statt self::ISSUER: Http::fake() lässt die in
        // setUp() zuerst registrierte Erfolgsantwort für self::ISSUER sonst
        // unverändert gewinnen (früheste passende Stub-Registrierung zählt),
        // ein zweiter Http::fake()-Aufruf für dieselbe URL würde sie nicht
        // überschreiben.
        $downIssuer = 'https://portal-unreachable.example.test';

        config(['services.vereinsportal.base_url' => $downIssuer]);

        Http::fake([
            $downIssuer.'/.well-known/openid-configuration' => Http::response(status: 503),
        ]);

        $response = $this->get('/login');

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('auth_error');
        $this->assertNull(session('vereinsportal.pending'));
    }

    public function test_callback_completes_login_with_valid_code_and_establishes_session(): void
    {
        [$state, $nonce] = $this->startLoginFlow();

        $this->fakeTokenEndpoint($nonce);

        $this->fakeUserinfoEndpoint([
            'sub' => 'user-123',
            'name' => 'Erika Musterfrau',
            'roles' => ['team'],
            'qualifications' => ['erste-hilfe'],
        ]);

        $response = $this->get('/auth/callback?'.http_build_query(['code' => 'test-code', 'state' => $state]));

        $response->assertRedirect('/dashboard');
        $this->assertNotNull(session('vereinsportal.tokens'));
        $this->assertSame('test-access-token', session('vereinsportal.tokens.access_token'));

        $dashboard = $this->get('/dashboard');
        $dashboard->assertOk();
        $dashboard->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('name', 'Erika Musterfrau')
            ->where('roles', ['team'])
            ->where('contentAccess', 'read')
            // Geteilter 'auth.user'-Prop (HandleInertiaRequests), den die
            // Navigation fuer den angemeldeten Zustand braucht.
            ->where('auth.user.name', 'Erika Musterfrau')
            ->where('auth.user.roles', ['team'])
        );

        // Auf der oeffentlichen Seite bleibt 'auth.user' null - diese
        // Route durchlaeuft RequiresPortalSession nicht (F-01: unangemeldet
        // keine Methodeninhalte, aber auch kein falscher "angemeldet"-
        // Zustand ausserhalb des geschuetzten Bereichs).
        $home = $this->get('/');
        $home->assertInertia(fn (Assert $page) => $page->where('auth.user', null));
    }

    public function test_callback_rejects_state_mismatch(): void
    {
        $this->startLoginFlow();

        $response = $this->get('/auth/callback?'.http_build_query([
            'code' => 'test-code',
            'state' => 'ein-anderer-state-wert',
        ]));

        $response->assertRedirect('/');
        $response->assertSessionHas('auth_error');
        $this->assertNull(session('vereinsportal.tokens'));
    }

    public function test_callback_rejects_expired_login_flow(): void
    {
        [$state, $nonce] = $this->startLoginFlow();

        $this->fakeTokenEndpoint($nonce);
        $this->fakeUserinfoEndpoint(['sub' => 'user-123']);

        $this->travel(11)->minutes();

        $response = $this->get('/auth/callback?'.http_build_query(['code' => 'test-code', 'state' => $state]));

        $response->assertRedirect('/');
        $response->assertSessionHas('auth_error');
        $this->assertNull(session('vereinsportal.tokens'));
    }

    public function test_two_parallel_login_attempts_do_not_cross_contaminate_state_or_nonce(): void
    {
        // Simuliert zwei Tabs derselben Browser-Session (M02-E02): der
        // zweite, zuletzt gestartete Vorgang gewinnt; der erste Callback
        // (mit dem ersten state) muss danach fehlschlagen statt mit dem
        // falschen nonce durchzulaufen.
        [$firstState] = $this->startLoginFlow();
        [$secondState, $secondNonce] = $this->startLoginFlow();

        $this->assertNotSame($firstState, $secondState);

        $firstCallback = $this->get('/auth/callback?'.http_build_query(['code' => 'code-a', 'state' => $firstState]));
        $firstCallback->assertRedirect('/');
        $firstCallback->assertSessionHas('auth_error');

        $this->fakeTokenEndpoint($secondNonce);
        $this->fakeUserinfoEndpoint(['sub' => 'user-456']);

        $secondCallback = $this->get('/auth/callback?'.http_build_query(['code' => 'code-b', 'state' => $secondState]));
        $secondCallback->assertRedirect('/dashboard');
    }

    /**
     * Startet den Flow über GET /login und liest `state`/`nonce` aus der
     * Weiterleitungs-URL aus (so wie das Portal sie im echten
     * Autorisierungsvorgang zurückspiegeln würde).
     *
     * @return array{0: string, 1: string} [state, nonce]
     */
    private function startLoginFlow(): array
    {
        $location = (string) $this->get('/login')->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        return [$query['state'], $query['nonce']];
    }

    private function fakeTokenEndpoint(string $nonce): void
    {
        $idToken = JWT::encode([
            'iss' => self::ISSUER,
            'aud' => self::CLIENT_ID,
            'sub' => 'user-123',
            'nonce' => $nonce,
            'iat' => now()->timestamp,
            'exp' => now()->addMinutes(5)->timestamp,
        ], $this->privateKey, 'RS256', 'test-key-1');

        Http::fake([
            self::ISSUER.'/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER.'/oauth/authorize',
                'token_endpoint' => self::ISSUER.'/oauth/token',
                'userinfo_endpoint' => self::ISSUER.'/oauth/userinfo',
                'jwks_uri' => self::ISSUER.'/.well-known/jwks.json',
            ]),
            self::ISSUER.'/.well-known/jwks.json' => Http::response($this->jwks),
            self::ISSUER.'/oauth/token' => Http::response([
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'id_token' => $idToken,
                'expires_in' => 3600,
            ]),
        ]);
    }

    /**
     * Http::fake() ist additiv (siehe Illuminate\Http\Client\Factory::fake()),
     * ergaenzt also nur den Userinfo-Endpunkt, ohne die in setUp()/
     * fakeTokenEndpoint() bereits registrierten Stubs zu verdraengen.
     *
     * @param  array<string, mixed>  $claims
     */
    private function fakeUserinfoEndpoint(array $claims): void
    {
        Http::fake([
            self::ISSUER.'/oauth/userinfo' => Http::response($claims),
        ]);
    }

    /**
     * @return array{0: OpenSSLAsymmetricKey, 1: array<string, mixed>}
     */
    private function generateTestKeyPair(): array
    {
        $resource = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        $this->assertNotFalse($resource, 'Konnte keinen RSA-Testschluessel erzeugen.');

        $details = openssl_pkey_get_details($resource);
        $this->assertIsArray($details);

        $n = $this->base64UrlEncode($details['rsa']['n']);
        $e = $this->base64UrlEncode($details['rsa']['e']);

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

    private function base64UrlEncode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
