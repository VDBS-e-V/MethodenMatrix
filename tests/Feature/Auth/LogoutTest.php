<?php

namespace Tests\Feature\Auth;

use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Task "Selektive Abmeldung und zentrale Sitzungsprüfung": Logout beendet
 * die lokale Sitzung und leitet auf die selektive Abmeldeseite des
 * Vereinsportals weiter (VP-03,
 * `GET/POST /konto/anwendungen/abmelden?client_id=…[&post_logout_redirect_uri=…]`),
 * statt nur lokal abzumelden und die Portal-Tokens gültig zu lassen.
 *
 * Die Weiterleitung läuft über `Inertia::location()` (409 +
 * `X-Inertia-Location`-Header), da `/logout` ausschließlich per Inertia
 * `router.post()` aus `Dashboard.jsx` aufgerufen wird und ein gewöhnlicher
 * 3xx-Redirect zu einem fremden Origin dort als XHR an CORS scheitern
 * würde.
 */
class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();

        config([
            'services.vereinsportal.base_url' => 'https://portal.example.test',
            'services.vereinsportal.client_id' => 'methodenmatrix-test-client',
        ]);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_logout_with_active_session_clears_it_and_redirects_to_portal_selective_logout(): void
    {
        $response = $this->withSession([
            'vereinsportal.tokens' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'expires_at' => now()->addHour()->timestamp,
            ],
        ])->withHeaders(['X-Inertia' => 'true'])->post('/logout');

        $response->assertStatus(409);

        $location = $response->headers->get('X-Inertia-Location');
        $this->assertStringStartsWith(
            'https://portal.example.test/konto/anwendungen/abmelden?',
            (string) $location
        );

        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);
        $this->assertSame('methodenmatrix-test-client', $query['client_id']);
        $this->assertSame(url('/'), $query['post_logout_redirect_uri']);

        $response->assertSessionMissing('vereinsportal.tokens');
    }

    public function test_logout_without_active_session_skips_the_portal_detour(): void
    {
        $response = $this->withHeaders(['X-Inertia' => 'true'])->post('/logout');

        $response->assertStatus(409);
        $this->assertSame(url('/'), $response->headers->get('X-Inertia-Location'));
    }

    /**
     * `Inertia::location()` fällt ohne den `X-Inertia`-Header auf einen
     * gewöhnlichen 3xx-Redirect zurück (Inertia\ResponseFactory::location()).
     * In dieser Anwendung ruft ausschließlich Dashboard.jsx `/logout` per
     * Inertia auf, aber das Verhalten ist dokumentiert, damit ein künftiger
     * zweiter Aufrufer (z. B. ein einfacher `<form>`-POST) nicht versehentlich
     * von einem erwarteten 409 ausgeht.
     */
    public function test_logout_without_the_inertia_header_falls_back_to_a_normal_redirect(): void
    {
        $response = $this->withSession([
            'vereinsportal.tokens' => [
                'access_token' => 'test-access-token',
                'refresh_token' => 'test-refresh-token',
                'expires_at' => now()->addHour()->timestamp,
            ],
        ])->post('/logout');

        $response->assertStatus(302);
        $this->assertStringStartsWith(
            'https://portal.example.test/konto/anwendungen/abmelden?',
            (string) $response->headers->get('Location')
        );
    }
}
