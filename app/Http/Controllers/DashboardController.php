<?php

namespace App\Http\Controllers;

use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Modules\ReferenceData\Services\HomepagePreferenceService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F-01 Startseite (M05, PROJECT_SPEC.md Abschnitt 2). Ursprünglich die
 * einfache authentifizierte Zwischenseite aus M02 ("Name/Rollen/
 * Qualifikationen und Logout-Button", siehe `tests/Feature/Auth/*`,
 * die genau diese Props voraussetzen) - Route (`/dashboard`) und
 * Komponente (`Dashboard`) bewusst **unverändert**, nur um die
 * eigentlichen Startseiteninhalte ergänzt, statt eine neue Route
 * einzuführen (vermeidet Bruch der bestehenden Login-Redirect-Tests).
 *
 * Liefert nur noch die aktuell sichtbare, ggf. persönlich angepasste
 * Teilmenge an Phasen/Workshop-Reihen. Die vollständigen Listen für die
 * Ein-/Ausblend- und Sortier-Oberfläche selbst liefert seit Einführung
 * der Nutzereinstellungen `UserSettingsController` (`/nutzereinstellungen`)
 * - das Dashboard verlinkt dorthin, statt die Bearbeitung weiterhin
 * inline einzubetten (siehe docs/DECISIONS.md).
 */
class DashboardController extends Controller
{
    public function __construct(private readonly HomepagePreferenceService $homepagePreferences) {}

    public function __invoke(Request $request): Response
    {
        /** @var array<string, mixed> $portalUser gesetzt von RequiresPortalSession */
        $portalUser = $request->attributes->get('portal_user', []);

        /** @var list<string> $roles */
        $roles = array_values(array_filter((array) ($portalUser['roles'] ?? []), 'is_string'));

        /** @var list<string> $qualifications */
        $qualifications = array_values(array_filter((array) ($portalUser['qualifications'] ?? []), 'is_string'));

        $sub = is_string($portalUser['sub'] ?? null) ? $portalUser['sub'] : '';

        $phases = $this->homepagePreferences->resolvePhases($sub)
            ->map(fn (Phase $phase) => ['id' => $phase->id, 'name' => $phase->name])
            ->values();

        $workshopSeries = $this->homepagePreferences->resolveWorkshopSeries($sub, $qualifications)
            ->map(fn (WorkshopSeries $series) => [
                'id' => $series->id,
                'name' => $series->name,
                'recommended' => $series->qualifications->pluck('qualification_id')->intersect($qualifications)->isNotEmpty(),
            ])
            ->values();

        return Inertia::render('Dashboard', [
            'name' => is_string($portalUser['name'] ?? null) ? $portalUser['name'] : null,
            'roles' => $roles,
            'qualifications' => $qualifications,
            'contentAccess' => RoleAuthorizer::contentAccess($roles),
            'phases' => $phases,
            'workshopSeries' => $workshopSeries,
        ]);
    }
}
