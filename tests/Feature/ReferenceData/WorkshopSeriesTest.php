<?php

namespace Tests\Feature\ReferenceData;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-09 Workshop-Reihen (M04, PROJECT_SPEC.md Abschnitt 10): Anlegen,
 * Methodenzuordnung, Qualifikationsmapping (O11), nach Phasen gruppierte
 * Detailseite mit ausgeblendeten leeren Phasen.
 */
class WorkshopSeriesTest extends TestCase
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

    public function test_team_role_can_view_overview_and_detail_but_not_manage(): void
    {
        $series = WorkshopSeries::factory()->create();

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/workshop-reihen')->assertOk();
        $this->get("/workshop-reihen/{$series->id}")->assertInertia(fn ($page) => $page
            ->component('WorkshopSeries/Show')
            ->where('canManage', false)
        );

        $this->post('/workshop-reihen', ['name' => 'Verboten'])->assertForbidden();
    }

    public function test_coordination_can_create_series(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $this->post('/workshop-reihen', ['name' => 'Demokratie-Reihe', 'description' => 'Für Jugendgruppen'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workshop_series', ['name' => 'Demokratie-Reihe']);
    }

    public function test_duplicate_series_name_is_rejected(): void
    {
        WorkshopSeries::factory()->create(['name' => 'Bestehend']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post('/workshop-reihen', ['name' => 'Bestehend'])->assertSessionHasErrors('name');
    }

    public function test_deleting_series_removes_link_but_keeps_method(): void
    {
        $series = WorkshopSeries::factory()->create();
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create();
        $series->methods()->attach($method->id);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/workshop-reihen/{$series->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('workshop_series', ['id' => $series->id]);
        $this->assertDatabaseHas('methods', ['id' => $method->id]);
    }

    public function test_attaching_and_detaching_a_method_requires_manage_access(): void
    {
        $series = WorkshopSeries::factory()->create();
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create();

        $this->loginAsPortalUser('sub-team', ['team']);
        $this->post("/workshop-reihen/{$series->id}/methoden", ['method_id' => $method->id])->assertForbidden();

        $this->changePortalUserRoles('sub-admin', ['administration']);
        $this->post("/workshop-reihen/{$series->id}/methoden", ['method_id' => $method->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('method_workshop_series', ['method_id' => $method->id, 'workshop_series_id' => $series->id]);

        $this->delete("/workshop-reihen/{$series->id}/methoden/{$method->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('method_workshop_series', ['method_id' => $method->id, 'workshop_series_id' => $series->id]);
    }

    public function test_detail_page_groups_methods_by_phase_in_central_order_and_hides_empty_phases(): void
    {
        $warmup = Phase::factory()->create(['name' => 'Warm-up', 'sort_order' => 1]);
        $deepening = Phase::factory()->create(['name' => 'Vertiefung', 'sort_order' => 2]);
        Phase::factory()->create(['name' => 'Ohne Methoden', 'sort_order' => 3]);

        $series = WorkshopSeries::factory()->create();

        $methodA = Method::factory()->create();
        MethodVersion::factory()->published()->for($methodA)->create(['phase_id' => $deepening->id, 'title' => 'Methode A']);

        $methodB = Method::factory()->create();
        MethodVersion::factory()->published()->for($methodB)->create(['phase_id' => $warmup->id, 'title' => 'Methode B']);

        $series->methods()->attach([$methodA->id, $methodB->id]);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get("/workshop-reihen/{$series->id}")->assertInertia(fn ($page) => $page
            ->has('methodsByPhase', 2)
            ->where('methodsByPhase.0.phaseName', 'Warm-up')
            ->where('methodsByPhase.0.methods.0.title', 'Methode B')
            ->where('methodsByPhase.1.phaseName', 'Vertiefung')
            ->where('methodsByPhase.1.methods.0.title', 'Methode A')
        );
    }

    public function test_candidate_methods_exclude_already_attached_and_draft_only_methods(): void
    {
        $series = WorkshopSeries::factory()->create();

        $attached = Method::factory()->create();
        MethodVersion::factory()->published()->for($attached)->create(['title' => 'Schon zugeordnet']);
        $series->methods()->attach($attached->id);

        $draftOnly = Method::factory()->create();
        MethodVersion::factory()->for($draftOnly)->create(['title' => 'Nur Entwurf']);

        $available = Method::factory()->create();
        MethodVersion::factory()->published()->for($available)->create(['title' => 'Verfügbar']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get("/workshop-reihen/{$series->id}")->assertInertia(fn ($page) => $page
            ->has('candidateMethods', 1)
            ->where('candidateMethods.0.title', 'Verfügbar')
        );
    }

    public function test_adding_and_removing_a_qualification_mapping(): void
    {
        $series = WorkshopSeries::factory()->create();

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post("/workshop-reihen/{$series->id}/qualifikationen", [
            'qualification_id' => 'example-qualification-uuid',
            'label' => 'Demokratiebildung',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workshop_series_qualifications', [
            'workshop_series_id' => $series->id,
            'qualification_id' => 'example-qualification-uuid',
            'qualification_label' => 'Demokratiebildung',
        ]);

        $mapping = $series->qualifications()->first();
        $this->delete("/workshop-reihen/{$series->id}/qualifikationen/{$mapping->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('workshop_series_qualifications', ['id' => $mapping->id]);
    }

    public function test_duplicate_qualification_mapping_is_rejected(): void
    {
        $series = WorkshopSeries::factory()->create();
        $series->qualifications()->create(['qualification_id' => 'dup-id']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post("/workshop-reihen/{$series->id}/qualifikationen", ['qualification_id' => 'dup-id'])
            ->assertSessionHasErrors('qualification_id');
    }
}
