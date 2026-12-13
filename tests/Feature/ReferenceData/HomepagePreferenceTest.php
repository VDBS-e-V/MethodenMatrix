<?php

namespace Tests\Feature\ReferenceData;

use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-01 Startseiten-Darstellungspräferenz (M05, PROJECT_SPEC.md
 * Abschnitt 2): Ein-/Ausblenden und individuelles Sortieren von Phasen
 * und Workshop-Reihen auf der Startseite, pro Portal-Konto.
 */
class HomepagePreferenceTest extends TestCase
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

    public function test_without_preference_all_phases_and_series_are_shown_in_default_order(): void
    {
        $phaseB = Phase::factory()->create(['name' => 'B-Phase', 'sort_order' => 2]);
        $phaseA = Phase::factory()->create(['name' => 'A-Phase', 'sort_order' => 1]);
        WorkshopSeries::factory()->create(['name' => 'Zebra-Reihe']);
        WorkshopSeries::factory()->create(['name' => 'Anton-Reihe']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('phases.0.name', 'A-Phase')
            ->where('phases.1.name', 'B-Phase')
            ->where('workshopSeries.0.name', 'Anton-Reihe')
            ->where('workshopSeries.1.name', 'Zebra-Reihe')
        );

        $this->assertNotNull($phaseA);
        $this->assertNotNull($phaseB);
    }

    public function test_series_matching_user_qualifications_are_prioritized_without_a_saved_preference(): void
    {
        $matching = WorkshopSeries::factory()->create(['name' => 'B-Passend']);
        $matching->qualifications()->create(['qualification_id' => 'erste-hilfe']);

        WorkshopSeries::factory()->create(['name' => 'A-Unpassend']);

        $this->loginAsPortalUser('sub-team', ['team'], ['erste-hilfe']);

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('workshopSeries.0.name', 'B-Passend')
            ->where('workshopSeries.0.recommended', true)
            ->where('workshopSeries.1.name', 'A-Unpassend')
            ->where('workshopSeries.1.recommended', false)
        );
    }

    public function test_without_qualifications_the_normal_overview_applies_without_prioritization(): void
    {
        $series = WorkshopSeries::factory()->create(['name' => 'B-Reihe']);
        $series->qualifications()->create(['qualification_id' => 'erste-hilfe']);
        WorkshopSeries::factory()->create(['name' => 'A-Reihe']);

        $this->loginAsPortalUser('sub-team', ['team'], []);

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('workshopSeries.0.name', 'A-Reihe')
            ->where('workshopSeries.1.name', 'B-Reihe')
        );
    }

    public function test_saving_a_custom_phase_selection_hides_and_reorders(): void
    {
        $phaseA = Phase::factory()->create(['name' => 'Phase A']);
        $phaseB = Phase::factory()->create(['name' => 'Phase B']);
        $phaseC = Phase::factory()->create(['name' => 'Phase C']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->put('/start/phasen', ['ordered_ids' => [$phaseC->id, $phaseA->id]])->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->has('phases', 2)
            ->where('phases.0.name', 'Phase C')
            ->where('phases.1.name', 'Phase A')
        );

        $this->assertNotNull($phaseB);
    }

    public function test_newly_added_phase_does_not_appear_automatically_once_a_preference_exists(): void
    {
        $phaseA = Phase::factory()->create(['name' => 'Phase A']);

        $this->loginAsPortalUser('sub-team', ['team']);
        $this->put('/start/phasen', ['ordered_ids' => [$phaseA->id]])->assertSessionHasNoErrors();

        Phase::factory()->create(['name' => 'Neu hinzugefuegt']);

        $this->get('/dashboard')->assertInertia(fn ($page) => $page->has('phases', 1));
    }

    public function test_resetting_phase_selection_shows_all_phases_again(): void
    {
        $phaseA = Phase::factory()->create(['name' => 'Phase A']);
        Phase::factory()->create(['name' => 'Phase B']);

        $this->loginAsPortalUser('sub-team', ['team']);
        $this->put('/start/phasen', ['ordered_ids' => [$phaseA->id]])->assertSessionHasNoErrors();

        $this->delete('/start/phasen')->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertInertia(fn ($page) => $page->has('phases', 2));
    }

    public function test_unknown_phase_id_in_selection_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->put('/start/phasen', ['ordered_ids' => [999999]])->assertSessionHasErrors('phases');
    }

    public function test_workshop_series_selection_is_independent_of_phase_selection(): void
    {
        $phase = Phase::factory()->create();
        $seriesA = WorkshopSeries::factory()->create(['name' => 'Reihe A']);
        WorkshopSeries::factory()->create(['name' => 'Reihe B']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->put('/start/reihen', ['ordered_ids' => [$seriesA->id]])->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->has('workshopSeries', 1)
            ->where('workshopSeries.0.name', 'Reihe A')
            // Phasenauswahl bleibt vom Speichern der Reihenauswahl unberuehrt.
            ->has('phases', 1)
        );

        $this->assertNotNull($phase);
    }
}
