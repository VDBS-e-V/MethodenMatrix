<?php

namespace App\Modules\ReferenceData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Modules\ReferenceData\Services\WorkshopSeriesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * F-09 Workshop-Reihen (M04, PROJECT_SPEC.md Abschnitt 10). Übersicht und
 * Detailseite sind für jede authentifizierte Person lesbar (analog zu
 * MethodController::index()/show(), gleiche Inhaltsebene); Verwaltung
 * (anlegen/ändern/löschen, Qualifikationsmapping, Methodenzuordnung) nur
 * für Verwaltungsrollen.
 *
 * Zuordnung in dieser PR ausschließlich von der Reihen-Detailseite aus
 * (attachMethod()/detachMethod()); die spiegelbildliche Zuordnung direkt
 * von der Methodenseite aus (PROJECT_SPEC.md: "Zuordnung von Methode oder
 * Reihe aus möglich") folgt als eigene, kleinere Ergänzung (siehe
 * docs/PROGRESS.md), um diesen PR nicht zusätzlich um Änderungen an
 * MethodController/Edit.jsx zu vergrößern.
 */
class WorkshopSeriesController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly WorkshopSeriesService $service) {}

    public function index(): Response
    {
        $series = WorkshopSeries::query()
            ->orderBy('name')
            ->get()
            ->map(fn (WorkshopSeries $series) => [
                'id' => $series->id,
                'name' => $series->name,
                'description' => $series->description,
                'methodsCount' => $series->methods()->count(),
            ]);

        return Inertia::render('WorkshopSeries/Index', ['series' => $series]);
    }

    public function show(Request $request, WorkshopSeries $workshopSeries): Response
    {
        $workshopSeries->load(['qualifications', 'methods.published.phase']);

        // Nach Phasen gruppieren, in zentraler Phasenreihenfolge (nicht
        // Einfuege-/Pivot-Reihenfolge); leere Phasen werden durch den
        // nachfolgenden array_filter ausgeblendet (PROJECT_SPEC.md
        // Abschnitt 10).
        $methodsByPhaseId = $workshopSeries->methods
            ->filter(fn (Method $method) => $method->published !== null)
            ->groupBy(fn (Method $method) => $method->published->phase_id ?? 0);

        $byPhase = Phase::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Phase $phase) => [
                'phaseName' => $phase->name,
                'methods' => $methodsByPhaseId->get($phase->id, collect())
                    ->map(fn (Method $method) => ['id' => $method->id, 'title' => $method->published->title])
                    ->values(),
            ])
            ->filter(fn (array $group) => $group['methods']->isNotEmpty())
            ->values();

        $candidateMethods = Method::query()
            ->notArchived()
            ->whereHas('versions', fn ($q) => $q->where('status', MethodVersion::STATUS_PUBLISHED))
            ->whereDoesntHave('workshopSeries', fn ($q) => $q->where('workshop_series.id', $workshopSeries->id))
            ->with('published')
            ->get()
            ->map(fn (Method $method) => [
                'id' => $method->id,
                'title' => $method->published?->title ?? '(ohne Titel)',
            ]);

        return Inertia::render('WorkshopSeries/Show', [
            'series' => [
                'id' => $workshopSeries->id,
                'name' => $workshopSeries->name,
                'description' => $workshopSeries->description,
                'qualifications' => $workshopSeries->qualifications->map(fn ($q) => [
                    'id' => $q->id,
                    'qualificationId' => $q->qualification_id,
                    'label' => $q->qualification_label,
                ]),
            ],
            'methodsByPhase' => $byPhase,
            'candidateMethods' => $candidateMethods,
            'canManage' => RoleAuthorizer::contentAccess($this->roles($request)) === RoleAuthorizer::ACCESS_MANAGE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        try {
            $series = $this->service->create($data['name'], $data['description'] ?? null);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return redirect()->route('workshop-series.show', $series)->with('status', 'Workshop-Reihe angelegt.');
    }

    public function update(Request $request, WorkshopSeries $workshopSeries): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        try {
            $this->service->update($workshopSeries, $data['name'], $data['description'] ?? null);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Workshop-Reihe aktualisiert.');
    }

    public function destroy(Request $request, WorkshopSeries $workshopSeries): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $this->service->delete($workshopSeries);

        return redirect()->route('workshop-series.index')->with('status', 'Workshop-Reihe gelöscht.');
    }

    public function storeQualification(Request $request, WorkshopSeries $workshopSeries): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'qualification_id' => ['required', 'string', 'max:255'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->service->addQualification($workshopSeries, $data['qualification_id'], $data['label'] ?? null);
        } catch (LogicException $e) {
            return back()->withErrors(['qualification_id' => $e->getMessage()]);
        }

        return back()->with('status', 'Qualifikation zugeordnet.');
    }

    public function destroyQualification(Request $request, WorkshopSeries $workshopSeries, int $qualification): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $this->service->removeQualification($workshopSeries, $qualification);

        return back()->with('status', 'Qualifikationszuordnung entfernt.');
    }

    public function storeMethod(Request $request, WorkshopSeries $workshopSeries): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['method_id' => ['required', 'integer', 'exists:methods,id']]);

        $method = Method::query()->findOrFail($data['method_id']);
        $this->service->attachMethod($workshopSeries, $method);

        return back()->with('status', 'Methode zugeordnet.');
    }

    public function destroyMethod(Request $request, WorkshopSeries $workshopSeries, Method $method): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $this->service->detachMethod($workshopSeries, $method);

        return back()->with('status', 'Zuordnung entfernt.');
    }
}
