<?php

namespace Tests\Feature\Export;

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
 * F-11 Export, Baustein 1 (M09, EXPORT_CONTRACT.md Abschnitt 1). Gleiche
 * Zugriffsschwelle wie die Suche (ACCESS_READ, nicht Verwaltungsrolle wie
 * Import) und dieselbe Filter-/Sichtbarkeitslogik wie
 * MethodSearchService::filteredQuery().
 */
class MethodExportTest extends TestCase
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

    public function test_role_without_content_access_is_forbidden(): void
    {
        $this->loginAsPortalUser('sub-none', []);

        $this->get('/export/methoden?format=csv')->assertForbidden();
    }

    public function test_team_role_can_export_same_as_search_access(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create(['title' => 'Sichtbare Methode']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/export/methoden?format=csv')->assertOk();
    }

    public function test_unknown_format_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/export/methoden?format=pdf')->assertSessionHasErrors('format');
    }

    public function test_csv_export_has_utf8_bom_and_matches_import_column_schema(): void
    {
        $phase = Phase::factory()->create(['name' => 'Aufwaermen']);
        $socialForm = SocialForm::factory()->create(['name' => 'Plenum']);

        $method = Method::factory()->create();
        $version = MethodVersion::factory()->published()->for($method)->create([
            'title' => 'Beispielmethode',
            'phase_id' => $phase->id,
            'group_size_min' => 4,
            'group_size_max' => 12,
            'group_size_no_max' => false,
        ]);
        $version->socialForms()->attach($socialForm->id);

        $this->loginAsPortalUser('sub-team', ['team']);

        $response = $this->get('/export/methoden?format=csv');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();

        $this->assertStringStartsWith("\u{FEFF}", $content);
        $this->assertStringContainsString(
            'titel,material,durchfuehrung,dauer_min,dauer_max,gruppengroesse_min,gruppengroesse_max,'
            .'gruppengroesse_unbegrenzt,sozialformen,phase,workshop_reihen,kurzbeschreibung,methodentyp,'
            .'durchfuehrungsort,schlagwoerter,material_nicht_erforderlich,status,zuletzt_geaendert',
            $content
        );
        $this->assertStringContainsString('Beispielmethode', $content);
        $this->assertStringContainsString('Plenum', $content);
        $this->assertStringContainsString('Aufwaermen', $content);
        $this->assertStringContainsString('Veröffentlicht', $content);
    }

    /**
     * M10 (docs/DECISIONS.md 2026-12-21): die vier neuen Spalten werden
     * mit den rückimportierbaren Rohwerten exportiert (z. B.
     * `durchfuehrungsort` als "drinnen", nicht als Anzeigelabel "Drinnen"),
     * damit der Export symmetrisch zum Import bleibt
     * (EXPORT_CONTRACT.md).
     */
    public function test_csv_export_contains_the_four_new_metadata_columns(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);
        $method = Method::factory()->create();
        $version = MethodVersion::factory()->published()->for($method)->create([
            'title' => 'Beispielmethode',
            'short_description' => 'Kurze Vorschau',
            'method_type_id' => $methodType->id,
            'location' => 'indoor',
        ]);
        $tag = Tag::query()->create(['name' => 'Draußen']);
        $version->tags()->attach($tag);

        $this->loginAsPortalUser('sub-team', ['team']);

        $content = $this->get('/export/methoden?format=csv')->getContent();

        $this->assertStringContainsString('Kurze Vorschau', $content);
        $this->assertStringContainsString('Energizer', $content);
        $this->assertStringContainsString('drinnen', $content);
        $this->assertStringContainsString('Draußen', $content);
    }

    public function test_xlsx_export_downloads_with_correct_content_type(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create(['title' => 'Beispielmethode']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $response = $this->get('/export/methoden?format=xlsx');

        $response->assertOk();
        $response->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->assertNotEmpty($response->getContent());
    }

    public function test_export_respects_same_filters_as_search(): void
    {
        $phaseA = Phase::factory()->create();
        $phaseB = Phase::factory()->create();

        $matchesPhaseA = Method::factory()->create();
        MethodVersion::factory()->published()->for($matchesPhaseA)->create(['title' => 'Phase A', 'phase_id' => $phaseA->id]);

        $matchesPhaseB = Method::factory()->create();
        MethodVersion::factory()->published()->for($matchesPhaseB)->create(['title' => 'Phase B', 'phase_id' => $phaseB->id]);

        $this->loginAsPortalUser('sub-team', ['team']);

        $content = $this->get("/export/methoden?format=csv&phase_ids[]={$phaseA->id}")->getContent();

        $this->assertStringContainsString('Phase A', $content);
        $this->assertStringNotContainsString('Phase B', $content);
    }

    public function test_export_excludes_draft_and_archived_methods(): void
    {
        $draftOnly = Method::factory()->create();
        MethodVersion::factory()->for($draftOnly)->create(['title' => 'Reiner Entwurf', 'created_by' => 'sub-team']);

        $archived = Method::factory()->archived()->create();
        MethodVersion::factory()->published()->for($archived)->create(['title' => 'Archivierte Methode']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $content = $this->get('/export/methoden?format=csv')->getContent();

        $this->assertStringNotContainsString('Reiner Entwurf', $content);
        $this->assertStringNotContainsString('Archivierte Methode', $content);
    }
}
