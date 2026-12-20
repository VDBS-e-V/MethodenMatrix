<?php

namespace Tests\Feature\Methods;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\Tag;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * M10 (docs/DECISIONS.md 2026-12-21, docs/ROADMAP.md "M10"): vier neue,
 * optionale Metadatenfelder zu Methoden - Kurzbeschreibung, Methodentyp,
 * Durchführungsort, Schlagwörter. Keines dieser Felder ist Teil der sechs
 * fachlichen Pflichtfelder (PROJECT_SPEC.md Abschnitt 4), daher bleibt
 * das Veröffentlichen ohne sie weiterhin möglich.
 */
class MethodMetadataFieldsTest extends TestCase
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

    public function test_draft_can_be_saved_with_all_four_new_fields(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);
        $this->loginAsPortalUser('sub-author', ['coordination']);

        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', 'sub-author')->firstOrFail();

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        $save = $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Titel',
            'short_description' => 'Kurze Vorschau für die Suche.',
            'method_type_id' => $methodType->id,
            'location' => 'indoor',
            'tag_names' => ['Draußen', 'Eis'],
        ]);
        $save->assertSessionDoesntHaveErrors();

        $draft = $method->fresh()->draft;
        $this->assertSame('Kurze Vorschau für die Suche.', $draft->short_description);
        $this->assertSame($methodType->id, $draft->method_type_id);
        $this->assertSame('indoor', $draft->location);
        $this->assertSame(['Draußen', 'Eis'], $draft->tags()->orderBy('tags.id')->pluck('name')->all());
    }

    public function test_all_four_new_fields_are_optional_for_publication(): void
    {
        $this->loginAsPortalUser('sub-author', ['coordination']);

        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', 'sub-author')->firstOrFail();

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Titel',
            'material_not_required' => true,
            'durchfuehrung_html' => '<p>Durchführung</p>',
            'duration_min_minutes' => 15,
            'duration_max_minutes' => 30,
            'group_size_min' => 4,
            'group_size_no_max' => true,
            'social_form_ids' => [],
        ])->assertSessionDoesntHaveErrors();

        $phase = Phase::factory()->create();
        $socialForm = SocialForm::factory()->create();

        $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Titel',
            'material_not_required' => true,
            'durchfuehrung_html' => '<p>Durchführung</p>',
            'duration_min_minutes' => 15,
            'duration_max_minutes' => 30,
            'group_size_min' => 4,
            'group_size_no_max' => true,
            'phase_id' => $phase->id,
            'social_form_ids' => [$socialForm->id],
        ])->assertSessionDoesntHaveErrors();

        $this->post("/methoden/{$method->id}/entwurf/veroeffentlichen")->assertSessionDoesntHaveErrors();

        $this->assertSame(MethodVersion::STATUS_PUBLISHED, $method->fresh()->published->status);
    }

    public function test_short_description_over_300_characters_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-author', ['coordination']);

        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', 'sub-author')->firstOrFail();

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Titel',
            'short_description' => str_repeat('a', 301),
        ])->assertSessionHasErrors('short_description');
    }

    public function test_invalid_location_value_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-author', ['coordination']);

        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', 'sub-author')->firstOrFail();

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Titel',
            'location' => 'oben',
        ])->assertSessionHasErrors('location');
    }

    /**
     * Schlagwörter werden - anders als Phase/Sozialform/Methodentyp - ohne
     * eigene Verwaltungsoberfläche frei vergeben und bei Erstnutzung
     * automatisch angelegt (docs/DECISIONS.md 2026-12-21).
     */
    public function test_new_tag_names_are_auto_created(): void
    {
        $this->assertSame(0, Tag::query()->count());

        $this->loginAsPortalUser('sub-author', ['coordination']);
        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', 'sub-author')->firstOrFail();

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Titel',
            'tag_names' => ['Neues Schlagwort'],
        ])->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('tags', ['name' => 'Neues Schlagwort']);
    }

    public function test_show_page_exposes_the_four_new_fields_for_the_published_version(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);
        $method = Method::factory()->create();
        $version = MethodVersion::factory()->for($method)->create([
            'status' => MethodVersion::STATUS_PUBLISHED,
            'short_description' => 'Vorschau-Text',
            'method_type_id' => $methodType->id,
            'location' => 'outdoor',
        ]);
        $tag = Tag::query()->create(['name' => 'Draußen']);
        $version->tags()->attach($tag);

        $this->loginAsPortalUser('sub-reader', ['team']);

        $response = $this->get("/methoden/{$method->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Methods/Show')
            ->where('method.shortDescription', 'Vorschau-Text')
            ->where('method.methodType', 'Energizer')
            ->where('method.location', 'outdoor')
            ->where('method.tagNames.0', 'Draußen')
        );
    }
}
