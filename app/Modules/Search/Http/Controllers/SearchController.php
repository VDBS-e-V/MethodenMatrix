<?php

namespace App\Modules\Search\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Modules\Search\Services\MethodSearchService;
use App\Modules\Search\Services\SearchPreferenceService;
use App\Modules\Search\Support\MethodFilterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F-02 Suche (M05, PROJECT_SPEC.md Abschnitt 3). Nur veröffentlichte,
 * nicht archivierte Inhalte und nur für Personen mit mindestens
 * Lese-Inhaltsrecht (`RoleAuthorizer::ACCESS_READ`) - unbekannte/keine
 * MVP-Rolle ergibt `ACCESS_NONE` und damit keinen Zugriff, siehe
 * PROJECT_SPEC.md Abschnitt 1 ("Qualifikationen ... niemals
 * Zugriffsrechte", Zugriff selbst bleibt rollenbasiert).
 */
class SearchController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(
        private readonly MethodSearchService $search,
        private readonly SearchPreferenceService $preferences,
    ) {}

    public function index(Request $request): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);

        if (RoleAuthorizer::contentAccess($roles) === RoleAuthorizer::ACCESS_NONE) {
            abort(403);
        }

        $filters = MethodFilterRequest::fromRequest($request);

        $result = $this->search->search($filters);

        return Inertia::render('Search/Index', [
            'filters' => $filters,
            'results' => $result['results'],
            'total' => $result['total'],
            'durationBudgets' => MethodSearchService::DURATION_BUDGETS,
            'groupSizeRanges' => MethodSearchService::GROUP_SIZE_RANGES,
            'phases' => Phase::query()->orderBy('sort_order')->get(['id', 'name']),
            'socialForms' => SocialForm::query()->orderBy('name')->get(['id', 'name']),
            'workshopSeries' => WorkshopSeries::query()->orderBy('name')->get(['id', 'name']),
            'methodTypes' => MethodType::query()->orderBy('name')->get(['id', 'name']),
            // "Beides" als eigene Filteroption entfernt (Rückmeldung
            // 2026-12-25) - Methoden mit dieser Einstufung bleiben über
            // "Drinnen"/"Draußen" weiterhin auffindbar (siehe
            // MethodSearchService::filteredQuery()), nur die explizite
            // dritte Auswahlmöglichkeit entfällt.
            'locationOptions' => [
                ['value' => MethodVersion::LOCATIONS[0], 'label' => 'Drinnen'],
                ['value' => MethodVersion::LOCATIONS[1], 'label' => 'Draußen'],
            ],
            'preferredView' => $this->preferences->resolveView($sub),
        ]);
    }

    public function updateView(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'view' => ['required', 'string', Rule::in(['table', 'cards'])],
        ]);

        $this->preferences->setView($this->sub($request), $data['view']);

        return back();
    }
}
