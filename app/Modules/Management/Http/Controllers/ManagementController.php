<?php

namespace App\Modules\Management\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Services\AttachmentSettingsService;
use App\Modules\Methods\Services\MethodWordTemplateService;
use App\Modules\Methods\Services\PdfTemplateService;
use App\Modules\Methods\Services\WordTemplateService;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * F-05 Zentrale Verwaltungsübersicht (M04, siehe README.md dieses
 * Moduls). Reine Aggregation/Navigation - Aktionen auf archivierten
 * Methoden (wiederherstellen/endgueltig loeschen) laufen bewusst ueber
 * die bereits bestehenden `MethodController`-Routen (`methods.unarchive`/
 * `methods.destroy`) statt hier dupliziert zu werden. Seit M06 zusaetzlich
 * das einzige administrierbare F-07-Groessenlimit (PROJECT_SPEC.md
 * Abschnitt 8) - keine vollwertige "technische Einstellungen"-Oberflaeche
 * (die ist laut ROADMAP.md erst M08), sondern genau dieser eine Wert. Seit
 * M09 zusaetzlich die hochladbare PDF-Deckblatt-Vorlage fuer Exporte
 * (siehe PdfTemplateService), aus demselben Grund hier statt in einer
 * eigenen Oberflaeche angesiedelt. Seit 2026-12-26 zusaetzlich die
 * hochladbare Word-Platzhalter-Vorlage (siehe WordTemplateService),
 * gleiches Muster.
 */
class ManagementController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(
        private readonly AttachmentSettingsService $attachmentSettings,
        private readonly PdfTemplateService $pdfTemplate,
        private readonly WordTemplateService $wordTemplate,
        private readonly MethodWordTemplateService $wordTemplateFiller,
    ) {}

    public function index(Request $request): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draftsQuery = MethodVersion::query()->where('status', MethodVersion::STATUS_DRAFT);

        if (! RoleAuthorizer::canManageForeignDrafts($roles)) {
            $draftsQuery->where('created_by', $sub);
        }

        $recentlyEdited = Method::query()
            ->notArchived()
            ->with(['published', 'draft'])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Method $method) => [
                'id' => $method->id,
                'title' => $this->titleFor($method),
                'status' => $method->draft !== null ? 'Entwurf' : 'Veröffentlicht',
                'updatedAt' => $method->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('Management/Index', [
            'counts' => [
                'methods' => Method::query()->notArchived()->count(),
                'drafts' => $draftsQuery->count(),
                'workshopSeries' => WorkshopSeries::query()->count(),
                'phases' => Phase::query()->count(),
                'archivedMethods' => Method::query()->archived()->count(),
            ],
            'recentlyEdited' => $recentlyEdited,
            'attachmentMaxSizeMb' => round($this->attachmentSettings->maxSizeBytes() / (1024 * 1024), 1),
            'pdfTemplate' => $this->pdfTemplate->hasTemplate() ? [
                'originalFilename' => $this->pdfTemplate->originalFilename(),
                'sizeBytes' => $this->pdfTemplate->sizeBytes(),
            ] : null,
            'wordTemplate' => $this->wordTemplate->hasTemplate() ? [
                'originalFilename' => $this->wordTemplate->originalFilename(),
                'sizeBytes' => $this->wordTemplate->sizeBytes(),
            ] : null,
        ]);
    }

    public function updateAttachmentSettings(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'max_size_mb' => ['required', 'numeric', 'min:0.1', 'max:50'],
        ]);

        try {
            $this->attachmentSettings->setMaxSizeBytes((int) ($data['max_size_mb'] * 1024 * 1024));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['max_size_mb' => $e->getMessage()]);
        }

        return back()->with('status', 'Größenlimit gespeichert.');
    }

    public function uploadPdfTemplate(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['file' => ['required', 'file']]);

        try {
            $this->pdfTemplate->store($data['file'], $this->sub($request));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'PDF-Vorlage gespeichert.');
    }

    public function deletePdfTemplate(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $this->pdfTemplate->delete();

        return back()->with('status', 'PDF-Vorlage entfernt.');
    }

    public function uploadWordTemplate(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['file' => ['required', 'file']]);

        try {
            $this->wordTemplate->store($data['file'], $this->sub($request));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Word-Vorlage gespeichert.');
    }

    public function deleteWordTemplate(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $this->wordTemplate->delete();

        return back()->with('status', 'Word-Vorlage entfernt.');
    }

    /**
     * Beispielvorlage zum Download (siehe {@see MethodWordTemplateService::buildSample()})
     * - zeigt die Platzhalter-Syntax in einem fertigen Beispiel-Layout statt
     * sie von Hand abtippen zu müssen (Risiko: Word-Autokorrektur spaltet
     * dabei leicht einen Platzhalter über mehrere Textläufe auf).
     */
    public function downloadWordTemplateSample(Request $request): HttpResponse
    {
        $this->ensureManager($this->roles($request));

        return response($this->wordTemplateFiller->buildSample(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="methodenmatrix-word-vorlage-beispiel.docx"',
        ]);
    }

    public function archivedMethods(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        $methods = Method::query()
            ->archived()
            ->with(['published', 'draft'])
            ->orderByDesc('archived_at')
            ->get()
            ->map(fn (Method $method) => [
                'id' => $method->id,
                'title' => $this->titleFor($method),
                'archivedAt' => $method->archived_at?->toIso8601String(),
            ]);

        return Inertia::render('Management/Archived', ['methods' => $methods]);
    }

    /**
     * Anzeigetitel ohne Nullsafe-Verkettung vor `??` (Larastan
     * nullsafe.neverNull, siehe DECISIONS.md): bewusst mit expliziten
     * `!== null`-Prüfungen statt `?->`, da `published`/`draft` echte,
     * zur Laufzeit tatsächlich nullbare HasOne-Beziehungen sind (anders
     * als z. B. in WorkshopSeriesController::show(), wo eine
     * vorausgehende DB-Filterung bereits Nicht-Null garantiert).
     *
     * `title` ist auf `method_versions` selbst nullable (siehe Migration)
     * und bei einem frisch per "+ Neue Methode" angelegten Entwurf
     * (MethodLifecycleService::createWithDraft()) tatsächlich noch null,
     * bis der erste Speichervorgang im Editor einen Titel setzt -
     * `?:`-Fallback analog zur bereits bestehenden Praxis in
     * MethodController::drafts() ("(ohne Titel)"), sonst verletzt ein
     * frischer, noch unbetitelter Entwurf den `string`-Rückgabetyp dieser
     * Methode, sobald er in der "Zuletzt bearbeitet"-Liste auf
     * `/verwaltung` auftaucht (TypeError, siehe DECISIONS.md).
     */
    private function titleFor(Method $method): string
    {
        if ($method->published !== null) {
            return $method->published->title ?: '(ohne Titel)';
        }

        if ($method->draft !== null) {
            return $method->draft->title ?: '(ohne Titel)';
        }

        return '(ohne Titel)';
    }
}
