<?php

namespace App\Modules\Search\Services;

use App\Modules\Methods\Models\MethodVersion;
use Illuminate\Database\Eloquent\Builder;

/**
 * F-02 Suche (M05, PROJECT_SPEC.md Abschnitt 3). Durchsucht ausschließlich
 * aktuell veröffentlichte, nicht archivierte Stände (`Method::notArchived()`
 * + `status=published`) - Entwürfe und archivierte Methoden dürfen laut
 * Spezifikation in keiner regulären Liste auftauchen.
 *
 * **Zeitbudgetfilter** (verbindlich, Testfall M05-A03):
 * - Mindestdauer über Budget → ausblenden (Query-Filter).
 * - Mindestdauer innerhalb, Höchstdauer über Budget → anzeigen mit
 *   Warnhinweis (`timeWarning`, in PHP berechnet statt in SQL, da die
 *   Warnung pro Treffer transportiert werden muss).
 * - Höchstdauer innerhalb Budget → anzeigen ohne Warnhinweis.
 *
 * **Filterkombination** (O12, als kleine Entscheidung ohne weitere
 * Rückfrage umgesetzt, siehe docs/DECISIONS.md): Mehrfachwerte innerhalb
 * eines Filters (Phasen/Sozialformen/Workshop-Reihen) sind ODER-verknüpft
 * (`whereIn`), unterschiedliche Filter sind UND-verknüpft
 * (PROJECT_SPEC.md Abschnitt 3, als Vorschlag markiert).
 */
final class MethodSearchService
{
    /** @var list<int> */
    public const DURATION_BUDGETS = [10, 20, 30, 45, 60];

    /**
     * Vorgefertigte Gruppengrößen-Spannen für den Filter (Rückmeldung
     * 2026-12-25, siehe docs/DECISIONS.md: "Die Auswahl soll eine Spanne
     * sein. Es ist nicht immer klar, wie viele Teilnehmer dabei sind." -
     * löst die zunächst als Einzelwerte umgesetzte Fassung vom selben Tag
     * ab, bei der genau eine Zahl gewählt wurde). `max: null` steht für
     * "und mehr" (letzte Spanne, nach oben offen). Analog zu
     * DURATION_BUDGETS kein Spezifikationswert aus PROJECT_SPEC.md,
     * sondern ein naheliegender, über die Referenzdatenverwaltung nicht
     * änderbarer Vorschlag (deckt Partnerarbeit bis Großgruppe/
     * Klassenstärke ab).
     *
     * @var list<array{min: int, max: ?int, label: string}>
     */
    public const GROUP_SIZE_RANGES = [
        ['min' => 1, 'max' => 5, 'label' => 'bis 5 Personen'],
        ['min' => 6, 'max' => 10, 'label' => '6–10 Personen'],
        ['min' => 11, 'max' => 20, 'label' => '11–20 Personen'],
        ['min' => 21, 'max' => 30, 'label' => '21–30 Personen'],
        ['min' => 30, 'max' => null, 'label' => 'ab 30 Personen'],
    ];

    /**
     * @param  array{
     *     query?: ?string,
     *     phaseIds?: list<int>,
     *     socialFormIds?: list<int>,
     *     workshopSeriesIds?: list<int>,
     *     methodTypeIds?: list<int>,
     *     locations?: list<string>,
     *     durationBudget?: ?int,
     *     groupSizeMin?: ?int,
     *     groupSizeMax?: ?int,
     *     sort?: ?string,
     * }  $filters
     * @return array{results: list<array{
     *     methodId: int,
     *     title: ?string,
     *     shortDescription: ?string,
     *     durchfuehrungExcerpt: ?string,
     *     durationMinMinutes: ?int,
     *     durationMaxMinutes: ?int,
     *     groupSizeMin: ?int,
     *     groupSizeMax: ?int,
     *     groupSizeNoMax: bool,
     *     phase: ?string,
     *     methodType: ?string,
     *     location: ?string,
     *     socialFormNames: list<string>,
     *     workshopSeriesNames: list<string>,
     *     tagNames: list<string>,
     *     timeWarning: bool,
     *     updatedAt: ?string,
     * }>, total: int}
     */
    public function search(array $filters): array
    {
        $query = $this->filteredQuery($filters);

        $versions = $query->get();

        $results = $versions->map(fn (MethodVersion $version) => [
            'methodId' => $version->method_id,
            'title' => $version->title,
            'shortDescription' => $version->short_description,
            // Kurzbeschreibung bevorzugt als Vorschau (M10,
            // docs/DECISIONS.md 2026-12-21: "verbessert die Trefferliste
            // spuerbar"), Durchfuehrungs-Ausriss bleibt Rueckfalloption
            // fuer Methoden ohne Kurzbeschreibung.
            'durchfuehrungExcerpt' => $version->short_description ?: $this->excerpt($version->durchfuehrung_html),
            'durationMinMinutes' => $version->duration_min_minutes,
            'durationMaxMinutes' => $version->duration_max_minutes,
            'groupSizeMin' => $version->group_size_min,
            'groupSizeMax' => $version->group_size_max,
            'groupSizeNoMax' => $version->group_size_no_max,
            'phase' => $version->phase?->name,
            'methodType' => $version->methodType?->name,
            'location' => $version->location,
            'socialFormNames' => $version->socialForms->pluck('name')->values()->all(),
            'workshopSeriesNames' => $version->method->workshopSeries->pluck('name')->values()->all(),
            'tagNames' => $version->tags->pluck('name')->values()->all(),
            'timeWarning' => ($filters['durationBudget'] ?? null) !== null
                && $version->duration_max_minutes !== null
                && $version->duration_max_minutes > $filters['durationBudget'],
            'updatedAt' => $version->updated_at?->toIso8601String(),
        ]);

        return ['results' => $results->values()->all(), 'total' => $results->count()];
    }

    /**
     * Gleiche Filter-/Sortierlogik wie {@see search()}, aber als
     * ungeladene Query statt formatierter Trefferliste - Grundlage für
     * den Excel-/CSV-Export (F-11, M09), der dieselbe Sichtbarkeit/
     * Filterung braucht, aber andere (vollständige statt gekürzte)
     * Felder liefert. Bewusst keine Vervielfältigung der Filterlogik in
     * einem zweiten Service.
     *
     * @param  array{
     *     query?: ?string,
     *     phaseIds?: list<int>,
     *     socialFormIds?: list<int>,
     *     workshopSeriesIds?: list<int>,
     *     methodTypeIds?: list<int>,
     *     locations?: list<string>,
     *     durationBudget?: ?int,
     *     groupSizeMin?: ?int,
     *     groupSizeMax?: ?int,
     *     sort?: ?string,
     * }  $filters
     * @return Builder<MethodVersion>
     */
    public function filteredQuery(array $filters): Builder
    {
        $query = MethodVersion::query()
            ->where('status', MethodVersion::STATUS_PUBLISHED)
            ->whereHas('method', fn ($q) => $q->notArchived())
            ->with(['phase', 'methodType', 'socialForms', 'tags', 'method.workshopSeries']);

        $text = trim((string) ($filters['query'] ?? ''));

        if ($text !== '') {
            $query->where(function ($q) use ($text) {
                $q->where('title', 'like', "%{$text}%")
                    ->orWhere('search_text', 'like', "%{$text}%");
            });
        }

        if (! empty($filters['phaseIds'])) {
            $query->whereIn('phase_id', $filters['phaseIds']);
        }

        if (! empty($filters['socialFormIds'])) {
            $query->whereHas('socialForms', fn ($q) => $q->whereIn('social_forms.id', $filters['socialFormIds']));
        }

        if (! empty($filters['workshopSeriesIds'])) {
            $query->whereHas(
                'method.workshopSeries',
                fn ($q) => $q->whereIn('workshop_series.id', $filters['workshopSeriesIds'])
            );
        }

        if (! empty($filters['methodTypeIds'])) {
            $query->whereIn('method_type_id', $filters['methodTypeIds']);
        }

        if (! empty($filters['locations'])) {
            $query->whereIn('location', $filters['locations']);
        }

        // Spannen-Überlappung statt Einzelwert-Treffer (Rückmeldung
        // 2026-12-25: "nicht immer klar, wie viele Teilnehmer dabei
        // sind"): eine Methode passt, sobald sich ihr hinterlegter
        // Bereich mit der gewählten Spanne überschneidet - unteres Ende
        // der Methode darf die Obergrenze der Spanne nicht überschreiten,
        // oberes Ende der Methode (bzw. "ohne Obergrenze") muss die
        // Untergrenze der Spanne erreichen. Eine offene Spanne ("und
        // mehr", groupSizeMax === null) hat keine Obergrenze zu prüfen.
        $rangeMin = $filters['groupSizeMin'] ?? null;
        $rangeMax = $filters['groupSizeMax'] ?? null;

        if ($rangeMin !== null) {
            $query->where(fn ($q) => $q->where('group_size_no_max', true)->orWhere('group_size_max', '>=', $rangeMin));
        }

        if ($rangeMax !== null) {
            $query->where('group_size_min', '<=', $rangeMax);
        }

        $budget = $filters['durationBudget'] ?? null;

        if ($budget !== null) {
            // Mindestdauer ueber Budget wird ausgeblendet; alles mit
            // Mindestdauer innerhalb des Budgets bleibt sichtbar (die
            // Warnung bei ueberschrittener Hoechstdauer wird unten je
            // Treffer berechnet, nicht hier gefiltert).
            $query->where('duration_min_minutes', '<=', $budget);
        }

        return $this->applySort($query, $text, $filters['sort'] ?? null);
    }

    /**
     * @param  Builder<MethodVersion>  $query
     * @return Builder<MethodVersion>
     */
    private function applySort(Builder $query, string $text, ?string $sort): Builder
    {
        return match ($sort) {
            'title' => $query->orderBy('title'),
            'aktualitaet' => $query->orderByDesc('updated_at'),
            default => $text !== ''
                // "Relevanz" (Vorschlag, PROJECT_SPEC.md Abschnitt 3):
                // Treffer im Titel vor reinen Material-/
                // Durchfuehrungstreffern, danach alphabetisch.
                ? $query->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', ["%{$text}%"])->orderBy('title')
                : $query->orderBy('title'),
        };
    }

    private function excerpt(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return null;
        }

        $plain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));

        return mb_strlen($plain) > 200 ? mb_substr($plain, 0, 200).'…' : $plain;
    }
}
