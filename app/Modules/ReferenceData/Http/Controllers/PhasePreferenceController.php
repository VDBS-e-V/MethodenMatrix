<?php

namespace App\Modules\ReferenceData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\ReferenceData\Services\PhasePreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;

/**
 * F-09 persönliche Phasenreihenfolge (M04, PROJECT_SPEC.md Abschnitt 10,
 * Testfall M04-A06). Anders als ReferenceDataController **keine**
 * Verwaltungsrolle erforderlich – jede authentifizierte Person darf ihre
 * eigene Anzeigereihenfolge anpassen; `ensureManager()` wird hier bewusst
 * nicht aufgerufen. `RequiresPortalSession` stellt bereits sicher, dass
 * nur authentifizierte Anfragen diese Routen erreichen.
 *
 * Die frühere `edit()`-Ansichtsseite (`GET /meine-phasenreihenfolge`,
 * `ReferenceData/PhasePreferences`) ist entfallen: die Anzeige/Bearbeitung
 * läuft seit der Einführung der Nutzereinstellungen über
 * `UserSettingsController::edit()` (`/nutzereinstellungen`,
 * `Account/Settings`). Dieser Controller bleibt ausschließlich für die
 * beiden Schreib-Endpunkte zuständig.
 */
class PhasePreferenceController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly PhasePreferenceService $service) {}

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
