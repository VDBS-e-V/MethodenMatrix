<?php

namespace App\Http\Controllers;

use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Modules\ReferenceData\Services\HomepagePreferenceService;
use App\Modules\ReferenceData\Services\PhasePreferenceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Nutzereinstellungen: buendelt die bisher ueber die Anwendung verstreuten
 * persoenlichen Anzeige-Praeferenzen auf einer einzigen Seite
 * (`/nutzereinstellungen`), statt sie als eigenen Navigationspunkt
 * (vormals `/meine-phasenreihenfolge`, M04) bzw. als eingebetteten
 * "Startseite anpassen"-Umschalter auf dem Dashboard (M05) zu fuehren.
 * Siehe docs/DECISIONS.md fuer die Begruendung dieser Umstrukturierung.
 *
 * Reine Lese-/Darstellungsseite: Speichern/Zuruecksetzen laeuft weiterhin
 * ueber die bereits bestehenden, unveraenderten Endpunkte
 * (`PhasePreferenceController::update()`/`reset()`,
 * `HomepagePreferenceController::updatePhases()`/`resetPhases()`/
 * `updateWorkshopSeries()`/`resetWorkshopSeries()`) - keine Verwaltungsrolle
 * erforderlich, jede authentifizierte Person darf ihre eigenen
 * Praeferenzen einsehen und aendern (analog zu den beiden genannten
 * Controllern).
 */
class UserSettingsController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(
        private readonly PhasePreferenceService $phasePreferences,
        private readonly HomepagePreferenceService $homepagePreferences,
    ) {}

    public function edit(Request $request): Response
    {
        $sub = $this->sub($request);
        $qualifications = $this->qualifications($request);

        $phaseOrder = $this->phasePreferences->resolveOrder($sub)
            ->map(fn (Phase $phase) => ['id' => $phase->id, 'name' => $phase->name])
            ->values();

        $homepagePhases = $this->homepagePreferences->resolvePhases($sub)
            ->map(fn (Phase $phase) => ['id' => $phase->id, 'name' => $phase->name])
            ->values();

        $homepageWorkshopSeries = $this->homepagePreferences->resolveWorkshopSeries($sub, $qualifications)
            ->map(fn (WorkshopSeries $series) => ['id' => $series->id, 'name' => $series->name])
            ->values();

        return Inertia::render('Account/Settings', [
            'phaseOrder' => $phaseOrder,
            'homepagePhases' => $homepagePhases,
            'homepageAllPhases' => Phase::query()->orderBy('sort_order')->get(['id', 'name']),
            'homepageWorkshopSeries' => $homepageWorkshopSeries,
            'homepageAllWorkshopSeries' => WorkshopSeries::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** @return list<string> */
    private function qualifications(Request $request): array
    {
        /** @var array<string, mixed> $portalUser */
        $portalUser = $request->attributes->get('portal_user', []);

        return array_values(array_filter((array) ($portalUser['qualifications'] ?? []), 'is_string'));
    }
}
