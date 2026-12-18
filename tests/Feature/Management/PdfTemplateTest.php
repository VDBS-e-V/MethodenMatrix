<?php

namespace Tests\Feature\Management;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Support\Installer\InstallerLock;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Fpdi;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-11 Export, Deckblatt-Vorlage (M09, auf ausdrücklichen Wunsch des
 * Projektverantwortlichen im Chat ergänzt, siehe docs/DECISIONS.md):
 * Upload/Ersetzen/Entfernen der globalen PDF-Vorlage (manager-gated wie
 * das bestehende Anhänge-Größenlimit) sowie die eigentliche Wirkung -
 * dass sie Einzel- *und* Sammel-PDF-Export als Deckblatt vorangestellt
 * wird, im Sammel-PDF aber nur einmal, nicht je Methode.
 */
class PdfTemplateTest extends TestCase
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

    public function test_team_role_cannot_upload_or_delete_template(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/verwaltung/pdf-vorlage', ['file' => $this->fakeOnePagePdf()])->assertForbidden();
        $this->delete('/verwaltung/pdf-vorlage')->assertForbidden();
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $response = $this->post('/verwaltung/pdf-vorlage', [
            'file' => UploadedFile::fake()->create('vorlage.docx', 10),
        ]);

        $response->assertSessionHasErrors('file');
        Storage::disk('protected')->assertDirectoryEmpty('verwaltung/pdf-vorlage');
    }

    public function test_upload_replace_and_delete_cycle(): void
    {
        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/verwaltung/pdf-vorlage', ['file' => $this->fakeOnePagePdf('erste-vorlage.pdf')])
            ->assertSessionHasNoErrors();

        $overview = $this->get('/verwaltung');
        $overview->assertInertia(fn ($page) => $page
            ->where('pdfTemplate.originalFilename', 'erste-vorlage.pdf')
        );

        $firstStoredPath = Storage::disk('protected')->allFiles('verwaltung/pdf-vorlage')[0];

        // Ersetzen: alte Datei muss verschwinden, nur die neue bleibt.
        $this->post('/verwaltung/pdf-vorlage', ['file' => $this->fakeOnePagePdf('zweite-vorlage.pdf')])
            ->assertSessionHasNoErrors();

        Storage::disk('protected')->assertMissing($firstStoredPath);
        $this->assertCount(1, Storage::disk('protected')->allFiles('verwaltung/pdf-vorlage'));

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page
            ->where('pdfTemplate.originalFilename', 'zweite-vorlage.pdf')
        );

        $this->delete('/verwaltung/pdf-vorlage')->assertSessionHasNoErrors();

        $this->assertCount(0, Storage::disk('protected')->allFiles('verwaltung/pdf-vorlage'));
        $this->get('/verwaltung')->assertInertia(fn ($page) => $page->where('pdfTemplate', null));
    }

    public function test_template_is_prepended_as_cover_page_to_single_pdf_export(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create();

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $withoutTemplate = $this->countPdfPages($this->get("/methoden/{$method->id}/pdf")->getContent());

        $this->post('/verwaltung/pdf-vorlage', ['file' => $this->fakeOnePagePdf()]);

        $withTemplate = $this->countPdfPages($this->get("/methoden/{$method->id}/pdf")->getContent());

        $this->assertSame($withoutTemplate + 1, $withTemplate);
    }

    public function test_template_is_prepended_exactly_once_to_batch_pdf_export(): void
    {
        $first = Method::factory()->create();
        MethodVersion::factory()->published()->for($first)->create();

        $second = Method::factory()->create();
        MethodVersion::factory()->published()->for($second)->create();

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $withoutTemplate = $this->countPdfPages(
            $this->get("/export/methoden/pdf?ids[]={$first->id}&ids[]={$second->id}")->getContent()
        );

        $this->post('/verwaltung/pdf-vorlage', ['file' => $this->fakeOnePagePdf()]);

        $withTemplate = $this->countPdfPages(
            $this->get("/export/methoden/pdf?ids[]={$first->id}&ids[]={$second->id}")->getContent()
        );

        // Genau eine zusätzliche Seite für das gesamte Sammel-PDF, nicht
        // eine je enthaltener Methode (siehe MethodBatchPdfService-Kommentar).
        $this->assertSame($withoutTemplate + 1, $withTemplate);
    }

    private function fakeOnePagePdf(string $name = 'vorlage.pdf'): UploadedFile
    {
        $dompdf = new Dompdf;
        $dompdf->setPaper('A4');
        $dompdf->loadHtml('<p>Deckblatt-Testinhalt</p>');
        $dompdf->render();

        return UploadedFile::fake()->createWithContent($name, $dompdf->output());
    }

    private function countPdfPages(string $pdfContent): int
    {
        $fpdi = new Fpdi;

        return $fpdi->setSourceFile('data://application/pdf;base64,'.base64_encode($pdfContent));
    }
}
