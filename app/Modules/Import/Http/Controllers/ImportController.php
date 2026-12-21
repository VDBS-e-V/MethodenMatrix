<?php

namespace App\Modules\Import\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Import\Models\ImportBatchLog;
use App\Modules\Import\Services\ImportBatchService;
use App\Modules\Import\Services\ImportDocumentationPdfService;
use App\Modules\Import\Services\ImportDocumentationService;
use App\Modules\Import\Services\ImportTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use RuntimeException;

/**
 * F-08 Methodenimport (M07). Neben Grundgerüst/Vorlage/Dokumentation
 * (erste Unterfeature-PR) jetzt auch Datei-Upload, Vorschau mit
 * Korrektur/Duplikatentscheidung und Bestätigung (zweite
 * Unterfeature-PR, siehe docs/PROGRESS.md). Die eigentliche Fachlogik
 * liegt vollständig in {@see ImportBatchService} - dieser Controller
 * prüft nur Rollen/Eingaben und übersetzt zwischen HTTP und Service.
 */
class ImportController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(
        private readonly ImportDocumentationService $documentation,
        private readonly ImportTemplateService $template,
        private readonly ImportDocumentationPdfService $documentationPdf,
        private readonly ImportBatchService $batches,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $this->ensureManager($this->roles($request));

        return Inertia::render('Import/Index', [
            'referenceValues' => $this->documentation->currentReferenceValues(),
            'formatVersion' => $this->documentation->formatVersion(),
        ]);
    }

    /**
     * M09 Baustein 6 (Import-Historie/Protokoll, siehe
     * ImportBatchLog-Migrationsdocblock): schreibgeschützte Übersicht
     * aller bestätigten Importläufe, neueste zuerst. Bewusst keine
     * Filter/Suche - bei realistischer Nutzungshäufigkeit (manueller,
     * seltener Verwaltungsvorgang) genügt eine einfache, paginierte
     * Liste.
     */
    public function history(Request $request): InertiaResponse
    {
        $this->ensureManager($this->roles($request));

        return Inertia::render('Import/Historie', [
            // orderByDesc('id') als Tie-Breaker: zwei Einträge innerhalb
            // derselben Sekunde (MySQL-DATETIME-Spalte, keine
            // Mikrosekunden) wären sonst nicht zuverlässig
            // neueste-zuerst sortiert.
            'entries' => ImportBatchLog::query()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString(),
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

    /** Nimmt eine CSV-/XLSX-Datei entgegen, parst und validiert sie und legt einen zeitlich begrenzten Vorschau-Batch an. */
    public function upload(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ], [
            'file.mimes' => 'Nur .csv- oder .xlsx-Dateien werden unterstützt.',
            'file.max' => 'Die Datei darf höchstens 10 MB groß sein.',
        ]);

        try {
            $batchId = $this->batches->createFromUpload($data['file'], $this->sub($request));
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('import.preview', $batchId);
    }

    /** Vorschau eines Batches: alle Zeilen mit Feldern, Fehlern und Duplikatstatus. */
    public function preview(Request $request, string $batch): InertiaResponse|RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $this->batches->find($batch, $this->sub($request));

        if ($data === null) {
            return $this->batchNotFoundRedirect();
        }

        return Inertia::render('Import/Preview', [
            'batchId' => $batch,
            'rows' => $data['rows'],
            'referenceValues' => $this->documentation->currentReferenceValues(),
        ]);
    }

    /** Korrigiert einzelne Spalten einer Zeile und validiert sie (inkl. Duplikatstatus aller Zeilen) neu. */
    public function updateRow(Request $request, string $batch, int $row): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $corrections = array_map('strval', $request->only(ImportTemplateService::COLUMNS));

        $data = $this->batches->updateRow($batch, $this->sub($request), $row, $corrections);

        if ($data === null) {
            return $this->batchNotFoundRedirect();
        }

        return back();
    }

    /** Trifft die bewusste Entscheidung ("trotzdem importieren"/"überspringen") für eine Zeile mit Duplikatwarnung. */
    public function decideRow(Request $request, string $batch, int $row): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $validated = $request->validate([
            'decision' => ['required', 'in:'.ImportBatchService::DECISION_IMPORT_ANYWAY.','.ImportBatchService::DECISION_SKIP],
        ]);

        $data = $this->batches->decideRow($batch, $this->sub($request), $row, $validated['decision']);

        if ($data === null) {
            return $this->batchNotFoundRedirect();
        }

        return back();
    }

    /** Führt den Import aus (zeilenweiser Teilimport) und verwirft den Batch anschließend. */
    public function confirm(Request $request, string $batch): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $result = $this->batches->confirm($batch, $this->sub($request));

        if ($result === null) {
            return $this->batchNotFoundRedirect();
        }

        return redirect()->route('import.index')->with('import_result', $result);
    }

    /** Verwirft einen Batch ohne Import (Abbruch durch die Verwaltungsrolle). */
    public function cancel(Request $request, string $batch): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $this->batches->discard($batch, $this->sub($request));

        return redirect()->route('import.index');
    }

    /**
     * M09 Baustein 5 (bessere Fehlerbehandlung, keine Vertragsänderung):
     * ein nicht (mehr) existierender Batch (abgelaufen nach 2 Stunden,
     * bereits bestätigt/verworfen, oder einer fremden Person gehörend -
     * bewusst nicht unterschieden, siehe ImportBatchService-Klassendoc)
     * führte bisher zu einem rohen 404 mitten in der Vorschau. Statt dessen
     * zurück zur Import-Übersicht mit einer verständlichen Fehlermeldung,
     * damit die Person direkt erneut hochladen kann.
     */
    private function batchNotFoundRedirect(): RedirectResponse
    {
        return redirect()->route('import.index')->with(
            'import_error',
            'Dieser Importvorgang wurde nicht gefunden oder ist abgelaufen (Vorschauen sind 2 Stunden gültig). '
            .'Bitte die Datei erneut hochladen.'
        );
    }
}
