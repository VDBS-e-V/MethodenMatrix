<?php

namespace Tests\Feature\ReferenceData;

use App\Modules\ReferenceData\Models\Phase;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-09 persönliche Phasenreihenfolge, Testfall M04-A06
 * (docs/ACCEPTANCE_TESTS.md): "Persönliche Reihenfolge anpassen, neue
 * Phase zentral hinzufügen (am Ende), Phase umbenennen (Position
 * unverändert), zulässig löschen (entfernt), zentrale Reihenfolge ändern
 * (persönlich unverändert), zurücksetzen (zentraler Standard). Zwei
 * Konten unabhängig testen."
 *
 * Keine Verwaltungsrolle erforderlich (anders als
 * ReferenceDataManagementTest) - PhasePreferenceController gilt für jede
 * authentifizierte Person.
 *
 * Die Ansichtsseite ist seit Einführung der Nutzereinstellungen Teil von
 * `UserSettingsController::edit()` (`/nutzereinstellungen`,
 * `Account/Settings`, Prop `phaseOrder` statt vormals `phases`) - die
 * beiden Schreib-Endpunkte (`PUT`/`DELETE /meine-phasenreihenfolge`)
 * bleiben unverändert, siehe docs/DECISIONS.md.
 */
class PhasePreferenceTest extends TestCase
{
    use ActsAsPortalUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        $this->fakePortal();
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_team_role_can_access_own_phase_preferences(): void
    {
        Phase::factory()->create(['sort_order' => 1]);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/nutzereinstellungen')->assertOk();
    }

    public function test_without_a_saved_preference_the_central_standard_order_applies(): void
    {
        $a = Phase::factory()->create(['name' => 'A', 'sort_order' => 1]);
        $b = Phase::factory()->create(['name' => 'B', 'sort_order' => 2]);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->component('Account/Settings')
            ->where('phaseOrder.0.id', $a->id)
            ->where('phaseOrder.1.id', $b->id)
        );
    }

    /**
     * Die Startseiten-Personalisierung (vormals inline im Dashboard,
     * siehe HomepagePreferenceTest.php) ist Teil derselben Seite - hier
     * nur ein Nachweis, dass beide Bereiche tatsächlich zusammen
     * ausgeliefert werden; die fachliche Logik selbst bleibt unverändert
     * in HomepagePreferenceService/-Test abgedeckt.
     */
    public function test_settings_page_also_exposes_homepage_personalization(): void
    {
        $phase = Phase::factory()->create(['sort_order' => 1]);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->component('Account/Settings')
            ->has('homepagePhases', 1)
            ->where('homepagePhases.0.id', $phase->id)
            ->has('homepageAllPhases', 1)
            ->has('homepageWorkshopSeries', 0)
            ->has('homepageAllWorkshopSeries', 0)
        );
    }

    public function test_saving_a_custom_order_is_independent_per_account(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        // Zwei unabhaengige Konten in derselben Sitzung simuliert: ein
        // zweiter echter Login-Durchlauf (loginAsPortalUser) wuerde die
        // Session per PortalSession::storeTokens()/session()->migrate()
        // ein zweites Mal rotieren - changePortalUserRoles() aendert
        // stattdessen nur den von der userinfo()-Fake-Closure gemeldeten
        // `sub`, ohne den Session-/Token-Zustand neu aufzubauen (siehe
        // ActsAsPortalUser), und reicht dafuer aus: RequiresPortalSession
        // liest Rollen/`sub` ohnehin bei jeder Anfrage frisch aus userinfo().
        $this->loginAsPortalUser('sub-one', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$b->id, $a->id]])
            ->assertSessionHasNoErrors();

        $this->changePortalUserRoles('sub-two', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$a->id, $b->id]])
            ->assertSessionHasNoErrors();

        $this->changePortalUserRoles('sub-one', ['team']);
        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->where('phaseOrder.0.id', $b->id)
            ->where('phaseOrder.1.id', $a->id)
        );

        $this->changePortalUserRoles('sub-two', ['team']);
        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->where('phaseOrder.0.id', $a->id)
            ->where('phaseOrder.1.id', $b->id)
        );
    }

    public function test_newly_added_central_phase_is_appended_at_the_end_of_the_personal_order(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        $this->loginAsPortalUser('sub-one', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$b->id, $a->id]]);

        // Neue, zentral hinzugefuegte Phase - das Frontend von sub-one
        // wusste beim letzten Speichern noch nichts davon.
        $c = Phase::factory()->create(['sort_order' => 3]);

        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->where('phaseOrder.0.id', $b->id)
            ->where('phaseOrder.1.id', $a->id)
            ->where('phaseOrder.2.id', $c->id)
        );
    }

    public function test_renaming_a_phase_centrally_does_not_change_its_personal_position(): void
    {
        $a = Phase::factory()->create(['name' => 'Alt', 'sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        $this->loginAsPortalUser('sub-one', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$b->id, $a->id]]);

        $a->update(['name' => 'Neu']);

        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->where('phaseOrder.0.id', $b->id)
            ->where('phaseOrder.0.name', $b->name)
            ->where('phaseOrder.1.id', $a->id)
            ->where('phaseOrder.1.name', 'Neu')
        );
    }

    public function test_deleting_a_phase_removes_it_from_all_personal_orders(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        $this->loginAsPortalUser('sub-one', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$b->id, $a->id]]);

        // Rollenwechsel statt zweitem Login (siehe Kommentar in
        // test_saving_a_custom_order_is_independent_per_account()).
        $this->changePortalUserRoles('sub-admin', ['administration']);
        $this->delete("/referenzdaten/phasen/{$b->id}")->assertSessionHasNoErrors();

        $this->changePortalUserRoles('sub-one', ['team']);
        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->has('phaseOrder', 1)
            ->where('phaseOrder.0.id', $a->id)
        );
    }

    public function test_central_reordering_does_not_change_personal_order(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        $this->loginAsPortalUser('sub-one', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$a->id, $b->id]]);

        $this->changePortalUserRoles('sub-admin', ['administration']);
        $this->patch('/referenzdaten/phasen/reihenfolge', ['orderedIds' => [$b->id, $a->id]])
            ->assertSessionHasNoErrors();

        $this->changePortalUserRoles('sub-one', ['team']);
        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->where('phaseOrder.0.id', $a->id)
            ->where('phaseOrder.1.id', $b->id)
        );
    }

    public function test_resetting_reverts_to_the_current_central_standard(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        $this->loginAsPortalUser('sub-one', ['team']);
        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$b->id, $a->id]]);

        $this->delete('/meine-phasenreihenfolge')->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('phase_preferences', ['portal_sub' => 'sub-one']);

        $this->get('/nutzereinstellungen')->assertInertia(fn ($page) => $page
            ->where('phaseOrder.0.id', $a->id)
            ->where('phaseOrder.1.id', $b->id)
        );
    }

    public function test_setting_order_with_unknown_phase_id_is_rejected(): void
    {
        $a = Phase::factory()->create();

        $this->loginAsPortalUser('sub-one', ['team']);

        $this->put('/meine-phasenreihenfolge', ['orderedIds' => [$a->id, 99999]])
            ->assertSessionHasErrors('orderedIds');

        $this->assertDatabaseMissing('phase_preferences', ['portal_sub' => 'sub-one']);
    }
}
