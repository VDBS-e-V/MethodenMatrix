<?php

namespace Tests\Feature\Methods;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\MethodVersionAttachment;
use App\Support\Installer\InstallerLock;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-06 PDF (M06, PROJECT_SPEC.md Abschnitt 7). Bewusst nicht die
 * HTML-/Layoutdetails geprüft (keine Snapshot-Tests gegen gerendertes
 * PDF-Byte-Layout - zu brüchig gegenüber Bibliotheksversionen), sondern
 * die fachlich verbindlichen Punkte: Sichtbarkeit wie die Detailseite,
 * Entwurfsvorschau nur für Eigentümer/-in bzw. Administration, und dass
 * ein angehängtes PDF tatsächlich als zusätzliche Seite(n) im
 * Gesamtdokument landet (Seitenzahl via FPDI selbst nachgezählt, da das
 * Projekt es ohnehin als Abhängigkeit hat).
 */
class MethodPdfTest extends TestCase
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

    public function test_published_pdf_is_downloadable_with_content_access(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $response = $this->get("/methoden/{$method->id}/pdf");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_published_pdf_requires_content_access(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-none', ['vereinsmitglied']);

        $this->get("/methoden/{$method->id}/pdf")->assertForbidden();
    }

    public function test_pdf_is_not_available_without_a_published_version(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get("/methoden/{$method->id}/pdf")->assertNotFound();
    }

    public function test_draft_preview_is_only_available_to_owner_or_administration(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-other', ['coordination']);
        $this->get("/methoden/{$method->id}/entwurf/pdf-vorschau")->assertNotFound();

        $this->loginAsPortalUser('sub-owner', ['coordination']);
        $this->get("/methoden/{$method->id}/entwurf/pdf-vorschau")->assertOk();
    }

    public function test_pdf_attachment_is_merged_as_additional_pages(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $published = MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-team', ['team']);
        $baseline = $this->get("/methoden/{$method->id}/pdf")->getContent();
        $basePageCount = $this->countPdfPages($baseline);

        $onePagePdf = $this->renderMinimalOnePagePdf();
        $attachment = MethodVersionAttachment::factory()->for($published, 'methodVersion')->create(['extension' => 'pdf']);
        Storage::disk('protected')->put($attachment->stored_path, $onePagePdf);

        $merged = $this->get("/methoden/{$method->id}/pdf")->getContent();
        $mergedPageCount = $this->countPdfPages($merged);

        $this->assertSame($basePageCount + 1, $mergedPageCount);
    }

    private function renderMinimalOnePagePdf(): string
    {
        $dompdf = new Dompdf;
        $dompdf->setPaper('A4');
        $dompdf->loadHtml('<p>Anhang-Testinhalt</p>');
        $dompdf->render();

        return $dompdf->output();
    }

    private function countPdfPages(string $pdfContent): int
    {
        $fpdi = new Fpdi;

        return $fpdi->setSourceFile('data://application/pdf;base64,'.base64_encode($pdfContent));
    }
}
