<?php

namespace App\Modules\Export\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Export\Services\MethodBatchPdfService;
use App\Modules\Export\Services\MethodExportService;
use App\Modules\Search\Support\MethodFilterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * F-11 Export (M09, EXPORT_CONTRACT.md): Excel-/CSV-Export (Baustein 1)
 * und Sammel-PDF (Baustein 2). Gleiche Zugriffsschwelle wie die Suche
 * (`RoleAuthorizer::ACCESS_READ`, nicht Verwaltungsrolle) - Export gibt
 * niemandem mehr preis, als die Person über Suche/Methodenübersicht
 * ohnehin sehen könnte (EXPORT_CONTRACT.md: "kein Export über eine Rolle
 * hinaus, die der Anfragenden nicht ohnehin zusteht").
 */
class ExportController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(
        private readonly MethodExportService $export,
        private readonly MethodBatchPdfService $batchPdf,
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

    private function ensureContentAccess(Request $request): void
    {
        if (RoleAuthorizer::contentAccess($this->roles($request)) === RoleAuthorizer::ACCESS_NONE) {
            abort(403);
        }
    }
}
