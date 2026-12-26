<?php

namespace Tests\Feature\Import;

use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-08 Methodenimport (M07), erste Unterfeature-PR: Rollenschranke,
 * Vorlage-/Dokumentations-Downloads (IMPORT_CONTRACT.md/DECISIONS.md,
 * 2026-12-13, "M07 (Import, O14)").
 */
class ImportTemplateTest extends TestCase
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

    public function test_team_role_cannot_access_import_or_downloads(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/import')->assertForbidden();
        $this->get('/import/vorlage.xlsx')->assertForbidden();
        $this->get('/import/vorlage.csv')->assertForbidden();
        $this->get('/import/dokumentation.md')->assertForbidden();
        $this->get('/import/dokumentation.pdf')->assertForbidden();
    }

    public function test_manager_can_open_import_page_with_current_reference_values(): void
    {
        Phase::factory()->create(['name' => 'Aufwaermen', 'sort_order' => 1]);
        SocialForm::factory()->create(['name' => 'Plenum']);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $this->get('/import')->assertInertia(fn ($page) => $page
            ->component('Import/Index')
            ->where('formatVersion', 3)
            ->where('referenceValues.phases', ['Aufwaermen'])
            ->where('referenceValues.socialForms', ['Plenum'])
            ->where('referenceValues.workshopSeries', [])
        );
    }

    public function test_csv_template_has_utf8_bom_comma_delimiter_and_format_version_comment(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $response = $this->get('/import/vorlage.csv');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();

        $this->assertStringStartsWith("\u{FEFF}", $content);
        $this->assertStringContainsString("# format_version=3\n", $content);
        $this->assertStringContainsString(
            'titel,material,durchfuehrung,dauer_min,dauer_max,gruppengroesse_min,gruppengroesse_max,gruppengroesse_unbegrenzt,'
            .'sozialformen,phase,workshop_reihen,kurzbeschreibung,methodentyp,durchfuehrungsort,schlagwoerter,'
            .'material_nicht_erforderlich',
            $content
        );
    }

    public function test_xlsx_template_downloads_with_correct_content_type(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $response = $this->get('/import/vorlage.xlsx');

        $response->assertOk();
        $response->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->assertNotEmpty($response->getContent());
    }

    public function test_documentation_markdown_mentions_current_phase(): void
    {
        Phase::factory()->create(['name' => 'Reflexionsrunde', 'sort_order' => 1]);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $response = $this->get('/import/dokumentation.md');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->assertStringContainsString('Reflexionsrunde', $response->getContent());
    }

    public function test_documentation_pdf_downloads_with_correct_content_type(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $response = $this->get('/import/dokumentation.pdf');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
