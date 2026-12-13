<?php

namespace Tests\Feature\Auth;

use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Regressionstest (2026-12-13): RequiresPortalSession leitete bei
 * abgelaufener/ungueltiger Sitzung bisher auf 'auth.login' um - diese
 * Route (AuthController::login()) rendert aber nie eine Seite, sondern
 * leitet selbst sofort zum Vereinsportal weiter. Der per ->with('auth_error',
 * ...) gesetzte Flash war dadurch strukturell unsichtbar: er ueberlebt in
 * Laravel genau einen Folge-Request, aber dieser eine Folge-Request
 * (GET /login) rendert selbst keine Seite, auf der ihn jemand lesen
 * koennte - er verfiel also ungenutzt. Seit dem Fix wird stattdessen auf
 * 'home' umgeleitet (eine echte Inertia-Seite), und HandleInertiaRequests
 * teilt den Flash als 'auth_error'-Prop, den Public/Information.jsx jetzt
 * anzeigt.
 */
class SessionExpiryTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://portal.example.test';

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();

        config([
            'services.vereinsportal.base_url' => self::ISSUER,
            'services.vereinsportal.client_id' => 'methodenmatrix-test-client',
            'services.vereinsportal.client_secret' => 'test-secret',
            'services.vereinsportal.redirect_uri' => 'https://methodenmatrix.example.test/auth/callback',
        ]);

        Http::fake([
            self::ISSUER.'/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER.'/oauth/authorize',
                'token_endpoint' => self::ISSUER.'/oauth/token',
                'userinfo_endpoint' => self::ISSUER.'/oauth/userinfo',
                'jwks_uri' => self::ISSUER.'/.well-known/jwks.json',
            ]),
            // 401: das Vereinsportal hat die Sitzung zentral beendet (z. B.
            // VP-04-Abmeldung in einem anderen Client) - OidcClient::userinfo()
            // liefert dafuer bewusst `null` statt einer Exception.
            self::ISSUER.'/oauth/userinfo' => Http::response(status: 401),
        ]);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_session_invalidated_at_the_portal_redirects_to_home_with_visible_auth_error(): void
    {
        $response = $this->withSession([
            'vereinsportal.tokens' => [
                'access_token' => 'noch-nicht-abgelaufenes-token',
                'refresh_token' => null,
                'expires_at' => now()->addHour()->timestamp,
            ],
        ])->get('/dashboard');

        // Nicht auf 'auth.login' (siehe Klassendoc) - 'home' ist die Seite,
        // die den Flash tatsaechlich anzeigen kann.
        $response->assertRedirect(route('home'));
        $response->assertSessionHas('auth_error', 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.');
        $this->assertNull(session('vereinsportal.tokens'));

        $home = $this->get('/');
        $home->assertOk();
        $home->assertInertia(fn (Assert $page) => $page
            ->component('Public/Information')
            ->where('auth_error', 'Die Sitzung ist abgelaufen. Bitte erneut anmelden.')
        );
    }
}
