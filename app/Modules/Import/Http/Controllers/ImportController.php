<?php

namespace App\Modules\Import\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Import\Services\ImportDocumentationPdfService;
use App\Modules\Import\Services\ImportDocumentationService;
use App\Modules\Import\Services\ImportTemplateService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * F-08 Methodenimport (M07). Erste Unterfeature-PR: nur Grundgerüst,
 * Vorlage- und Dokumentations-Downloads (siehe docs/PROGRESS.md) - noch
 * kein Datei-Upload, keine Vorschau/Validierung, keine Importausführung
 * (folgt als eigene, kleinere PR).
 */
class ImportController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(
        private readonly ImportDocumentationService $documentation,
        private readonly ImportTemplateService $template,
        private readonly ImportDocumentationPdfService $documentationPdf,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $this->ensureManager($this->roles($request));

        return Inertia::render('Import/Index', [
            'referenceValues' => $this->documentation->currentReferenceValues(),
            'formatVersion' => $this->documentation->formatVersion(),
        ]);
    }

    public function templateXlsx(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        return response($this->template->xlsx(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="methodenimport-vorlage.xlsx"',
        ]);
    }

    public function templateCsv(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        return response($this->template->csv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="methodenimport-vorlage.csv"',
        ]);
    }

    public function documentationMarkdown(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        return response($this->documentation->toMarkdown(), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="methodenimport-dokumentation.md"',
        ]);
    }

    public function documentationPdf(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        return response($this->documentationPdf->generate(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="methodenimport-dokumentation.pdf"',
        ]);
    }
}
