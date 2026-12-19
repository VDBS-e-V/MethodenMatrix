<?php

namespace Tests\Feature\Export;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-11 Export, Baustein 4 (M09, EXPORT_CONTRACT.md Abschnitt 3):
 * Word-Export (.docx) einer Einzelmethode. Gleiche Sichtbarkeit wie das
 * Einzel-PDF (F-06): veröffentlichter Stand für jede Rolle mit
 * Inhaltszugriff, Entwurfsvorschau nur für Eigentümer*in bzw.
 * Administration.
 */
class MethodWordTest extends TestCase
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

    public function test_published_word_export_is_downloadable_with_content_access(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $response = $this->get("/export/methoden/{$method->id}/word");

        $response->assertOk();
        $response->assertHeader(
            'Content-Type',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
        $this->assertStringStartsWith('PK', $response->getContent());
    }

    public function test_published_word_export_requires_content_access(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-none', ['vereinsmitglied']);

        $this->get("/export/methoden/{$method->id}/word")->assertForbidden();
    }

    public function test_word_export_is_not_available_without_a_published_version(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get("/export/methoden/{$method->id}/word")->assertNotFound();
    }

    public function test_word_draft_preview_is_only_available_to_owner_or_administration(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-other', ['coordination']);
        $this->get("/export/methoden/{$method->id}/entwurf/word-vorschau")->assertNotFound();

        $this->loginAsPortalUser('sub-owner', ['coordination']);
        $this->get("/export/methoden/{$method->id}/entwurf/word-vorschau")->assertOk();
    }
}
