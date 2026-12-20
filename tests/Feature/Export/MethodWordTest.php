<?php

namespace Tests\Feature\Export;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\Tag;
use App\Modules\ReferenceData\Models\MethodType;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;
use ZipArchive;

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

    /**
     * M10 (docs/DECISIONS.md 2026-12-21): Word-Export bleibt "inhaltlich
     * deckungsgleich" zum Einzel-PDF (EXPORT_CONTRACT.md Abschnitt 3) -
     * die vier neuen Metadatenfelder müssen daher ebenfalls enthalten sein.
     */
    public function test_published_word_export_contains_the_four_new_metadata_fields(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $version = MethodVersion::factory()->published()->for($method)->create([
            'created_by' => 'sub-owner',
            'updated_by' => 'sub-owner',
            'short_description' => 'Eine kurze Vorschau',
            'method_type_id' => $methodType->id,
            'location' => 'outdoor',
        ]);
        $tag = Tag::query()->create(['name' => 'Draußen']);
        $version->tags()->attach($tag);

        $this->loginAsPortalUser('sub-team', ['team']);

        $content = $this->get("/export/methoden/{$method->id}/word")->getContent();

        $zip = new ZipArchive;
        $tmpFile = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmpFile, $content);
        $zip->open($tmpFile);
        $documentXml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpFile);

        $this->assertStringContainsString('Eine kurze Vorschau', $documentXml);
        $this->assertStringContainsString('Energizer', $documentXml);
        $this->assertStringContainsString('Drau', $documentXml); // "Draußen" (Export-Label)
        $this->assertStringContainsString('Schlagw', $documentXml);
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
