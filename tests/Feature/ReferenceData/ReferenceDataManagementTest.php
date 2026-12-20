<?php

namespace Tests\Feature\ReferenceData;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-09 zentrale Verwaltung von Phasen und Sozialformen (M04,
 * PROJECT_SPEC.md Abschnitt 10, docs/ACCEPTANCE_TESTS.md M04-A06 betrifft
 * nur die persoenliche Reihenfolge, siehe PhasePreferenceTest). Nur fuer
 * Verwaltungsrollen (RoleAuthorizer::ACCESS_MANAGE) erreichbar.
 */
class ReferenceDataManagementTest extends TestCase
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

    public function test_team_role_cannot_access_management_page(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/referenzdaten')->assertForbidden();
    }

    public function test_coordination_can_view_management_page_with_methods_count(): void
    {
        $phase = Phase::factory()->create(['name' => 'Aufwaermen', 'sort_order' => 1]);
        $method = Method::factory()->create();
        MethodVersion::factory()->for($method)->create(['phase_id' => $phase->id]);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $response = $this->get('/referenzdaten');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('ReferenceData/Index')
            ->where('phases.0.name', 'Aufwaermen')
            ->where('phases.0.methodsCount', 1)
        );
    }

    public function test_team_role_cannot_create_phase(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/referenzdaten/phasen', ['name' => 'Neue Phase'])->assertForbidden();
        $this->assertDatabaseMissing('phases', ['name' => 'Neue Phase']);
    }

    public function test_administration_can_create_phase_appended_at_end_of_central_order(): void
    {
        Phase::factory()->create(['name' => 'Erste', 'sort_order' => 1]);
        Phase::factory()->create(['name' => 'Zweite', 'sort_order' => 2]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post('/referenzdaten/phasen', ['name' => 'Dritte'])->assertSessionHasNoErrors();

        $created = Phase::query()->where('name', 'Dritte')->firstOrFail();
        $this->assertSame(3, $created->sort_order);
    }

    public function test_duplicate_phase_name_is_rejected(): void
    {
        Phase::factory()->create(['name' => 'Kennenlernen']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post('/referenzdaten/phasen', ['name' => 'Kennenlernen'])
            ->assertSessionHasErrors('name');
    }

    public function test_renaming_phase_keeps_its_position(): void
    {
        $phase = Phase::factory()->create(['name' => 'Alt', 'sort_order' => 5]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->patch("/referenzdaten/phasen/{$phase->id}", ['name' => 'Neu'])
            ->assertSessionHasNoErrors();

        $phase->refresh();
        $this->assertSame('Neu', $phase->name);
        $this->assertSame(5, $phase->sort_order);
    }

    public function test_deleting_unused_phase_succeeds(): void
    {
        $phase = Phase::factory()->create();

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/referenzdaten/phasen/{$phase->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('phases', ['id' => $phase->id]);
    }

    public function test_deleting_phase_referenced_by_a_method_version_is_rejected(): void
    {
        $phase = Phase::factory()->create();
        $method = Method::factory()->create();
        MethodVersion::factory()->for($method)->create(['phase_id' => $phase->id]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/referenzdaten/phasen/{$phase->id}")->assertSessionHasErrors('phase');

        $this->assertDatabaseHas('phases', ['id' => $phase->id]);
    }

    /**
     * Zentrale Umsortierung muss ausschliesslich ueber eine vollstaendige
     * Permutation aller Phasen erfolgen - ein unvollstaendiger/falscher
     * Aufruf (z. B. durch Race Conditions mit einer zwischenzeitlich
     * geloeschten/neu angelegten Phase) darf die Reihenfolge nicht
     * inkonsistent machen.
     */
    public function test_reordering_phases_requires_a_complete_permutation(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);
        Phase::factory()->create(['sort_order' => 3]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->patch('/referenzdaten/phasen/reihenfolge', ['orderedIds' => [$b->id, $a->id]])
            ->assertSessionHasErrors('orderedIds');
    }

    public function test_reordering_phases_updates_sort_order(): void
    {
        $a = Phase::factory()->create(['sort_order' => 1]);
        $b = Phase::factory()->create(['sort_order' => 2]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->patch('/referenzdaten/phasen/reihenfolge', ['orderedIds' => [$b->id, $a->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $b->refresh()->sort_order);
        $this->assertSame(2, $a->refresh()->sort_order);
    }

    public function test_deleting_social_form_referenced_by_a_method_version_is_rejected(): void
    {
        $socialForm = SocialForm::factory()->create();
        $method = Method::factory()->create();
        $version = MethodVersion::factory()->for($method)->create();
        DB::table('method_version_social_form')->insert([
            'method_version_id' => $version->id,
            'social_form_id' => $socialForm->id,
        ]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/referenzdaten/sozialformen/{$socialForm->id}")->assertSessionHasErrors('socialForm');

        $this->assertDatabaseHas('social_forms', ['id' => $socialForm->id]);
    }

    public function test_deleting_unused_social_form_succeeds(): void
    {
        $socialForm = SocialForm::factory()->create();

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/referenzdaten/sozialformen/{$socialForm->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('social_forms', ['id' => $socialForm->id]);
    }

    /**
     * M10 (docs/DECISIONS.md 2026-12-21): Methodentyp ist - anders als
     * Phase/Sozialform - ein optionales Feld, wird aber ansonsten identisch
     * zentral verwaltet (gleiche Rollen, gleicher Löschschutz).
     */
    public function test_team_role_cannot_create_method_type(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/referenzdaten/methodentypen', ['name' => 'Energizer'])->assertForbidden();
        $this->assertDatabaseMissing('method_types', ['name' => 'Energizer']);
    }

    public function test_administration_can_create_method_type(): void
    {
        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post('/referenzdaten/methodentypen', ['name' => 'Energizer'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('method_types', ['name' => 'Energizer']);
    }

    public function test_duplicate_method_type_name_is_rejected(): void
    {
        MethodType::query()->create(['name' => 'Energizer']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->post('/referenzdaten/methodentypen', ['name' => 'Energizer'])
            ->assertSessionHasErrors('name');
    }

    public function test_renaming_method_type_succeeds(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Alt']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->patch("/referenzdaten/methodentypen/{$methodType->id}", ['name' => 'Neu'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Neu', $methodType->fresh()->name);
    }

    public function test_deleting_method_type_referenced_by_a_method_version_is_rejected(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);
        $method = Method::factory()->create();
        MethodVersion::factory()->for($method)->create(['method_type_id' => $methodType->id]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/referenzdaten/methodentypen/{$methodType->id}")->assertSessionHasErrors('methodType');

        $this->assertDatabaseHas('method_types', ['id' => $methodType->id]);
    }

    public function test_deleting_unused_method_type_succeeds(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->delete("/referenzdaten/methodentypen/{$methodType->id}")->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('method_types', ['id' => $methodType->id]);
    }
}
