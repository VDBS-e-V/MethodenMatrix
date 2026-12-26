<?php

namespace Tests\Feature\Auth;

use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * Deckt die Nacherfassung von 'portal_user' fuer ungematchte Routen ab
 * (bootstrap/app.php, PortalUserResolver, 2026-12-26): RequiresPortalSession
 * laeuft nur fuer tatsaechlich gematchte, geschuetzte Routen - bei einer
 * vertippten/nicht existierenden URL lief sie nie, der Fehlerseiten-Header
 * zeigte den Anmeldestatus bislang also faelschlich immer als "abgemeldet",
 * selbst bei einer gueltigen Sitzung. `config(['app.debug' => false])`,
 * da die eigene Inertia-Fehlerseite (Errors/Error.jsx) laut bootstrap/app.php
 * nur ausserhalb des Debug-Modus gerendert wird.
 */
class ErrorPageAuthTest extends TestCase
{
    use ActsAsPortalUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        config(['app.debug' => false]);
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_unmatched_route_shows_logged_in_header_with_a_valid_session(): void
    {
        $this->fakePortal();
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/dieser-pfad-existiert-nicht-xyz')
            ->assertStatus(404)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Errors/Error')
                ->where('auth.user.name', 'sub-team')
            );
    }

    public function test_unmatched_route_shows_logged_out_header_without_a_session(): void
    {
        $this->get('/dieser-pfad-existiert-nicht-xyz')
            ->assertStatus(404)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Errors/Error')
                ->where('auth.user', null)
            );
    }
}
