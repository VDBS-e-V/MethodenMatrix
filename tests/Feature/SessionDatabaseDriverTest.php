<?php

namespace Tests\Feature;

use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Regressionstest fuer einen realen Produktionsfehler: config/auth.php
 * setzte urspruenglich 'guards' => [] und 'defaults.guard' => null (keine
 * lokale Benutzerverwaltung, siehe Kommentar dort). Mit
 * SESSION_DRIVER=database (wie in .env.example/der echten Produktions-
 * .env vorgesehen) fragt Illuminate\Session\DatabaseSessionHandler bei
 * jedem Sitzungsschreibvorgang intern ueber Auth::guard() die aktuelle
 * Nutzer-ID ab, unabhaengig davon, ob die Anwendung Laravels Auth
 * ueberhaupt nutzt - ohne definierten Default-Guard endete das in einer
 * InvalidArgumentException ("Auth guard [] is not defined.") und damit
 * einem 500er.
 *
 * phpunit.xml setzt SESSION_DRIVER=array fuer alle anderen Tests (schneller,
 * kein Datenbankzugriff pro Anfrage); dieser Codepfad wurde daher von
 * keinem bestehenden Test erreicht und ist erst beim ersten echten
 * STRATO-Deployment von M02 aufgefallen (siehe DECISIONS.md). Dieser Test
 * stellt bewusst auf SESSION_DRIVER=database um, um genau diesen
 * Codepfad abzudecken.
 */
class SessionDatabaseDriverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();

        config(['session.driver' => 'database']);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_request_with_database_session_driver_does_not_fail_on_auth_guard_resolution(): void
    {
        $response = $this->get('/');

        $response->assertSuccessful();
    }

    /**
     * Der fuer SESSION_DRIVER=database benoetigte 'web'-Guard darf nicht
     * aus Versehen zu einer echten lokalen Benutzerverwaltung werden
     * (PROJECT_SPEC.md Abschnitt 1): App\Modules\Auth\Support\
     * NullUserProvider muss konsequent "kein Benutzer" liefern.
     */
    public function test_web_guard_never_resolves_a_local_user(): void
    {
        $this->assertNull(Auth::guard('web')->user());
        $this->assertFalse(Auth::guard('web')->attempt(['irrelevant' => 'wert']));
    }
}
