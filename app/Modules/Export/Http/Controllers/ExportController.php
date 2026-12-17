<?php

namespace App\Modules\Export\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Export\Services\MethodBatchPdfService;
use App\Modules\Export\Services\MethodExportService;
use App\Modules\Export\Services\MethodWordService;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Support\InteractsWithDraftOwnership;
use App\Modules\Search\Support\MethodFilterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * F-11 Export (M09, EXPORT_CONTRACT.md): Excel-/CSV-Export (Baustein 1),
 * Sammel-PDF (Baustein 2) und Word-Export (Baustein 4). Gleiche
 * Zugriffsschwelle wie die Suche/das Einzel-PDF
 * (`RoleAuthorizer::ACCESS_READ`, nicht Verwaltungsrolle) - Export gibt
 * niemandem mehr preis, als die Person über Suche/Methodenübersicht
 * ohnehin sehen könnte (EXPORT_CONTRACT.md: "kein Export über eine Rolle
 * hinaus, die der Anfragenden nicht ohnehin zusteht"). Die
 * Entwurfsvorschau als Word-Dokument ist davon ausgenommen und folgt
 * stattdessen derselben Eigentums-/Verwaltungsprüfung wie die
 * PDF-Entwurfsvorschau (F-06, `MethodPdfController::draftPreview()`).
 */
class ExportController extends Controller
{
    use InteractsWithDraftOwnership;
    use InteractsWithPortalUser;

    public function __construct(
        private readonly MethodExportService $export,
        private readonly MethodBatchPdfService $batchPdf,
        private readonly MethodWordService $word,
    ) {}

    public function methods(Request $request): Response
    {
        $this->ensureContentAccess($request);

        $data = $request->validate([
            'format' => ['required', 'string', Rule::in(['xlsx', 'csv'])],
        ]);

        $filters = MethodFilterRequest::fromRequest($request);
        $filename = 'methodenmatrix-export-'.now()->format('Y-m-d');

        if ($data['format'] === 'csv') {
            return response($this->export->csv($filters), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
            ]);
        }

        return response($this->export->xlsx($filters), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}.xlsx\"",
        ]);
    }

    /**
     * Sammel-PDF (EXPORT_CONTRACT.md Abschnitt 2, Baustein 2). Wird
     * bewusst per `fetch()` statt einem einfachen `<a href>` abgerufen
     * (siehe `Methods/Index.jsx`), damit eine teilweise fehlgeschlagene
     * Auswahl (einzelne Methode lässt sich nicht rendern) der Person
     * über den `X-Export-Skipped-Count`-Header mitgeteilt werden kann,
     * statt dass das Ergebnis-PDF kommentarlos unvollständig bleibt.
     */
    public function methodsPdf(Request $request): Response|JsonResponse
    {
        $this->ensureContentAccess($request);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $result = $this->batchPdf->generate(array_map('intval', $data['ids']));

        if ($result['pdf'] === null) {
            return response()->json([
                'message' => 'Keine der ausgewählten Methoden konnte in das Sammel-PDF aufgenommen werden.',
                'skipped' => $result['skipped'],
            ], 422);
        }

        return response($result['pdf'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="methodenmatrix-sammel-pdf.pdf"',
            'X-Export-Skipped-Count' => (string) count($result['skipped']),
        ]);
    }

    /**
     * Word-Export (EXPORT_CONTRACT.md Abschnitt 3, Baustein 4) des
     * veröffentlichten Standes - identische Sichtbarkeit wie das
     * Einzel-PDF ({@see \App\Modules\Methods\Http\Controllers\MethodPdfController::published()}).
     */
    public function methodWord(Request $request, Method $method): Response
    {
        $this->ensureContentAccess($request);

        $method->loadMissing('published.phase', 'published.socialForms');

        if ($method->published === null) {
            abort(404);
        }

        $docx = $this->word->generateForPublished($method);

        return $this->wordResponse($docx, $method->published->title ?: 'methode');
    }

    /**
     * Word-Vorschau eines Entwurfs - identische Eigentums-/
     * Verwaltungsprüfung wie die PDF-Entwurfsvorschau ({@see
     * \App\Modules\Methods\Http\Controllers\MethodPdfController::draftPreview()}),
     * nicht nur die einfache Inhaltszugriffsschwelle.
     */
    public function methodWordDraftPreview(Request $request, Method $method): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);
        $draft->loadMissing('phase', 'socialForms');

        $docx = $this->word->generateDraftPreview($draft);

        return $this->wordResponse($docx, ($draft->title ?: 'entwurf').'-vorschau');
    }

    private function wordResponse(string $docx, string $titleForFilename): Response
    {
        $filename = Str::slug($titleForFilename).'.docx';

        return response($docx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function ensureContentAccess(Request $request): void
    {
        if (RoleAuthorizer::contentAccess($this->roles($request)) === RoleAuthorizer::ACCESS_NONE) {
            abort(403);
        }
    }
}
