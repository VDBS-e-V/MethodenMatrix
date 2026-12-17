<?php

namespace Tests\Feature\Export;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-11 Export, Baustein 2 (M09, EXPORT_CONTRACT.md Abschnitt 2):
 * Sammel-PDF mehrerer ausgewählter (veröffentlichter) Methoden. Siehe
 * docs/DECISIONS.md für den in dieser PR bewusst auf veröffentlichte
 * Methoden begrenzten Umfang (Entwurfsauswahl noch offen).
 */
class MethodBatchPdfTest extends TestCase
{
    use ActsAsPortalUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        $this->fakePortal();
        Storage::fake('protected');
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_role_without_content_access_is_forbidden(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create();

        $this->loginAsPortalUser('sub-none', []);

        $this->get("/export/methoden/pdf?ids[]={$method->id}")->assertForbidden();
    }

    public function test_batch_pdf_merges_selected_published_methods(): void
    {
        $first = Method::factory()->create();
        MethodVersion::factory()->published()->for($first)->create(['title' => 'Erste Methode']);

        $second = Method::factory()->create();
        MethodVersion::factory()->published()->for($second)->create(['title' => 'Zweite Methode']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $singlePageCount = $this->countPdfPages(
            $this->get("/methoden/{$first->id}/pdf")->getContent()
        );

        $response = $this->get("/export/methoden/pdf?ids[]={$first->id}&ids[]={$second->id}");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $response->assertHeader('X-Export-Skipped-Count', '0');

        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertSame($singlePageCount * 2, $this->countPdfPages($content));
    }

    public function test_draft_only_and_archived_methods_are_skipped_not_aborted(): void
    {
        $published = Method::factory()->create();
        MethodVersion::factory()->published()->for($published)->create(['title' => 'Veröffentlicht']);

        $draftOnly = Method::factory()->create();
        MethodVersion::factory()->for($draftOnly)->create(['title' => 'Reiner Entwurf', 'created_by' => 'sub-team']);

        $archived = Method::factory()->archived()->create();
        MethodVersion::factory()->published()->for($archived)->create(['title' => 'Archiviert']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $response = $this->get("/export/methoden/pdf?ids[]={$published->id}&ids[]={$draftOnly->id}&ids[]={$archived->id}");

        $response->assertOk();
        $response->assertHeader('X-Export-Skipped-Count', '1');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_batch_pdf_fails_gracefully_when_nothing_matches(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $response = $this->get('/export/methoden/pdf?ids[]=999999');

        $response->assertStatus(422);
        $response->assertJsonStructure(['message', 'skipped']);
    }

    public function test_at_least_one_id_is_required(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/export/methoden/pdf')->assertSessionHasErrors('ids');
    }

    private function countPdfPages(string $pdfContent): int
    {
        $fpdi = new Fpdi;

        return $fpdi->setSourceFile('data://application/pdf;base64,'.base64_encode($pdfContent));
    }
}
