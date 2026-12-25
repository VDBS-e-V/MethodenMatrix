<?php

namespace App\Modules\Search\Support;

use Illuminate\Http\Request;

/**
 * Extrahiert die Suchfilter aus einer Request in die von
 * MethodSearchService erwartete Form. Ursprünglich nur in
 * `SearchController::index()` dupliziert,
 * jetzt gemeinsam mit `ExportController` genutzt (F-11, M09), damit beide
 * exakt dieselben Query-Parameter gleich interpretieren.
 */
final class MethodFilterRequest
{
    /**
     * @return array{
     *     query: ?string,
     *     phaseIds: list<int>,
     *     socialFormIds: list<int>,
     *     workshopSeriesIds: list<int>,
     *     methodTypeIds: list<int>,
     *     locations: list<string>,
     *     durationBudgets: list<int>,
     *     groupSizeMin: ?int,
     *     groupSizeMax: ?int,
     *     sort: ?string,
     * }
     */
    public static function fromRequest(Request $request): array
    {
        return [
            'query' => $request->string('q')->toString() ?: null,
            'phaseIds' => self::intList($request, 'phase_ids'),
            'socialFormIds' => self::intList($request, 'social_form_ids'),
            'workshopSeriesIds' => self::intList($request, 'workshop_series_ids'),
            'methodTypeIds' => self::intList($request, 'method_type_ids'),
            'locations' => self::stringList($request, 'locations'),
            'durationBudgets' => self::intList($request, 'duration_budgets'),
            'groupSizeMin' => $request->integer('group_size_min') ?: null,
            'groupSizeMax' => $request->integer('group_size_max') ?: null,
            'sort' => $request->string('sort')->toString() ?: null,
        ];
    }

    /** @return list<int> */
    private static function intList(Request $request, string $key): array
    {
        $values = $request->input($key, []);

        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $values)));
    }

    /** @return list<string> */
    private static function stringList(Request $request, string $key): array
    {
        $values = $request->input($key, []);

        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $values)));
    }
}
