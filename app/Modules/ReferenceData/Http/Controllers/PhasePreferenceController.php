<?php

namespace App\Modules\ReferenceData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\ReferenceData\Services\PhasePreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * F-09 persönliche Phasenreihenfolge (M04, PROJECT_SPEC.md Abschnitt 10,
 * Testfall M04-A06). Anders als ReferenceDataController **keine**
 * Verwaltungsrolle erforderlich – jede authentifizierte Person darf ihre
 * eigene Anzeigereihenfolge anpassen; `ensureManager()` wird hier bewusst
 * nicht aufgerufen. `RequiresPortalSession` stellt bereits sicher, dass
 * nur authentifizierte Anfragen diese Routen erreichen.
 */
class PhasePreferenceController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly PhasePreferenceService $service) {}

    public function edit(Request $request): Response
    {
        $phases = $this->service->resolveOrder($this->sub($request))
            ->map(fn ($phase) => ['id' => $phase->id, 'name' => $phase->name]);

        return Inertia::render('ReferenceData/PhasePreferences', [
            'phases' => $phases,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'orderedIds' => ['required', 'array'],
            'orderedIds.*' => ['integer'],
        ]);

        try {
            $this->service->setOrder($this->sub($request), $data['orderedIds']);
        } catch (LogicException $e) {
            return back()->withErrors(['orderedIds' => $e->getMessage()]);
        }

        return back()->with('status', 'Persönliche Reihenfolge gespeichert.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $this->service->resetOrder($this->sub($request));

        return back()->with('status', 'Auf den zentralen Standard zurückgesetzt.');
    }
}
