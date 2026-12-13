<?php

namespace App\Modules\ReferenceData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\ReferenceData\Services\HomepagePreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;

/**
 * F-01 Startseiten-Darstellungspräferenz (M05) - siehe
 * HomepagePreferenceService für die fachliche Begründung. Jede
 * authentifizierte Person darf ihre eigene Startseite anpassen (keine
 * Verwaltungsrolle erforderlich, analog zu PhasePreferenceController).
 */
class HomepagePreferenceController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly HomepagePreferenceService $preferences) {}

    public function updatePhases(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ordered_ids' => ['present', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        try {
            $this->preferences->setVisiblePhases($this->sub($request), $data['ordered_ids']);
        } catch (LogicException $e) {
            return back()->withErrors(['phases' => $e->getMessage()]);
        }

        return back()->with('status', 'Phasenauswahl gespeichert.');
    }

    public function resetPhases(Request $request): RedirectResponse
    {
        $this->preferences->resetPhases($this->sub($request));

        return back()->with('status', 'Phasenauswahl zurückgesetzt.');
    }

    public function updateWorkshopSeries(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ordered_ids' => ['present', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        try {
            $this->preferences->setVisibleWorkshopSeries($this->sub($request), $data['ordered_ids']);
        } catch (LogicException $e) {
            return back()->withErrors(['workshopSeries' => $e->getMessage()]);
        }

        return back()->with('status', 'Auswahl der Workshop-Reihen gespeichert.');
    }

    public function resetWorkshopSeries(Request $request): RedirectResponse
    {
        $this->preferences->resetWorkshopSeries($this->sub($request));

        return back()->with('status', 'Auswahl der Workshop-Reihen zurückgesetzt.');
    }
}
