<?php

namespace Tests\Feature;

use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * M01-A06 (sinngemäß, Vorstufe): die öffentliche Informationsseite ist
 * ohne Anmeldung erreichbar und zeigt keine Methodeninhalte. Der
 * eigentliche Test gegen geschützte Routen ohne SSO folgt ab M02, sobald
 * es geschützte Routen gibt.
 *
 * Seit M01.4 leitet InstallerGate jede Anfrage auf /install um, solange
 * storage/app/installed.lock fehlt (siehe tests/Feature/InstallerTest.php
 * fuer diesen Fall); dieser Test simuliert daher eine bereits
 * abgeschlossene Installation.
 */
class PublicPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_public_information_page_is_reachable_without_login(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Information')
        );
    }

    /**
     * Regressionstest: "/" zeigte bislang auch mit bestehender Sitzung
     * dauerhaft die oeffentliche Infoseite samt Login-Button in der
     * Navigation, statt zur echten Startseite weiterzuleiten (siehe
     * PublicPageController). Ein blosser `hasTokens()`-Blick in die
     * Session reicht hier - `RequiresPortalSession` auf `/dashboard`
     * prueft die Sitzung ohnehin serverseitig frisch nach.
     */
    public function test_home_redirects_to_dashboard_with_existing_session(): void
    {
        $response = $this->withSession([
            'vereinsportal.tokens' => [
                'access_token' => 'irrelevant-fuer-hasTokens',
                'refresh_token' => null,
                'expires_at' => now()->addHour()->timestamp,
            ],
        ])->get('/');

        $response->assertRedirect('/dashboard');
    }

    /**
     * M08: ohne konfigurierte Datenschutz-URL (Standardzustand, bis der
     * Projektverantwortliche eine echte URL liefert) wird `null` geteilt,
     * statt auf eine nicht existierende Seite zu verweisen.
     */
    public function test_privacy_policy_url_is_null_when_not_configured(): void
    {
        config(['legal.privacy_policy_url' => null]);

        $response = $this->get('/');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('privacyPolicyUrl', null)
        );
    }

    public function test_privacy_policy_url_is_shared_when_configured(): void
    {
        config(['legal.privacy_policy_url' => 'https://vdbs-ev.example/datenschutz']);

        $response = $this->get('/');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('privacyPolicyUrl', 'https://vdbs-ev.example/datenschutz')
        );
    }
}
