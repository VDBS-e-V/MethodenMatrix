<?php

namespace App\Modules\ReferenceData\Services;

use App\Modules\ReferenceData\Models\HomepagePreference;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use Illuminate\Support\Collection;
use LogicException;

/**
 * F-01 Startseiten-Darstellungspräferenz (M05, PROJECT_SPEC.md
 * Abschnitt 2): "Nutzer*innen können Reihen und Phasen ein-/ausblenden
 * und individuell sortieren; Einstellungen pro Portal-UUID speichern.
 * Andere Reihen bleiben zugänglich" (sie sind nur auf der Startseite
 * ausgeblendet, über `/workshop-reihen`/`/referenzdaten` weiterhin
 * vollständig erreichbar).
 *
 * Bewusst **anders** als {@see PhasePreferenceService} (M04,
 * Testfall M04-A06): dort gibt es kein Ausblenden, daher werden dort
 * zentral neu hinzugekommene Phasen immer automatisch angehängt. Hier
 * ist Ausblenden der eigentliche Zweck der Funktion - eine fehlende ID
 * in einer bereits gespeicherten Präferenz lässt sich nicht von einer
 * absichtlich ausgeblendeten unterscheiden. Deshalb gilt: **ohne**
 * gespeicherte Präferenz sind alle Phasen/Reihen sichtbar (inkl. neuer);
 * **mit** gespeicherter Präferenz erscheint eine zentral neu
 * hinzugekommene Phase/Reihe nicht automatisch, sondern erst, wenn die
 * Person sie selbst wieder einblendet (als kleine Entscheidung in
 * docs/DECISIONS.md begründet).
 */
final class HomepagePreferenceService
{
    /** @return Collection<int, Phase> */
    public function resolvePhases(string $sub): Collection
    {
        $all = Phase::query()->orderBy('sort_order')->get();

        $preference = HomepagePreference::query()->where('portal_sub', $sub)->first();

        if ($preference === null || $preference->visible_phase_ids === null) {
            return $all;
        }

        $byId = $all->keyBy('id');
        $storedIds = array_map('intval', (array) $preference->visible_phase_ids);

        return collect($storedIds)
            ->filter(fn (int $id) => $byId->has($id))
            ->map(fn (int $id) => $byId->get($id))
            ->values();
    }

    /**
     * Ohne gespeicherte Präferenz regelbasiert sortiert: Reihen mit
     * mindestens einer zur Person passenden Qualifikation zuerst
     * (PROJECT_SPEC.md Abschnitt 2, "Regelbasierte Vorschläge
     * priorisieren Reihen mit passenden Qualifikationen"), danach die
     * übrigen in alphabetischer Reihenfolge. Ohne Qualifikationen gilt
     * die normale (alphabetische) Übersicht ohne Priorisierung. Mit
     * gespeicherter Präferenz entscheidet ausschließlich die
     * persönliche Reihenfolge - keine KI-Empfehlung, keine weitere
     * Gewichtung.
     *
     * @param  list<string>  $userQualificationIds
     * @return Collection<int, WorkshopSeries>
     */
    public function resolveWorkshopSeries(string $sub, array $userQualificationIds): Collection
    {
        $all = WorkshopSeries::query()->with('qualifications')->orderBy('name')->get();

        $preference = HomepagePreference::query()->where('portal_sub', $sub)->first();

        if ($preference !== null && $preference->visible_workshop_series_ids !== null) {
            $byId = $all->keyBy('id');
            $storedIds = array_map('intval', (array) $preference->visible_workshop_series_ids);

            return collect($storedIds)
                ->filter(fn (int $id) => $byId->has($id))
                ->map(fn (int $id) => $byId->get($id))
                ->values();
        }

        if ($userQualificationIds === []) {
            return $all->values();
        }

        $matching = $all->filter(fn (WorkshopSeries $series) => $series->qualifications
            ->pluck('qualification_id')
            ->intersect($userQualificationIds)
            ->isNotEmpty())
            ->values();

        $rest = $all->reject(fn (WorkshopSeries $series) => $matching->contains('id', $series->id))->values();

        return $matching->merge($rest);
    }

    /** @param  list<int>  $orderedVisibleIds */
    public function setVisiblePhases(string $sub, array $orderedVisibleIds): void
    {
        $this->assertKnownIds($orderedVisibleIds, Phase::query()->pluck('id')->all(), 'Phase');

        HomepagePreference::query()->updateOrCreate(
            ['portal_sub' => $sub],
            ['visible_phase_ids' => array_values(array_unique($orderedVisibleIds))],
        );
    }

    /** @param  list<int>  $orderedVisibleIds */
    public function setVisibleWorkshopSeries(string $sub, array $orderedVisibleIds): void
    {
        $this->assertKnownIds($orderedVisibleIds, WorkshopSeries::query()->pluck('id')->all(), 'Workshop-Reihe');

        HomepagePreference::query()->updateOrCreate(
            ['portal_sub' => $sub],
            ['visible_workshop_series_ids' => array_values(array_unique($orderedVisibleIds))],
        );
    }

    public function resetPhases(string $sub): void
    {
        HomepagePreference::query()->where('portal_sub', $sub)->update(['visible_phase_ids' => null]);
    }

    public function resetWorkshopSeries(string $sub): void
    {
        HomepagePreference::query()->where('portal_sub', $sub)->update(['visible_workshop_series_ids' => null]);
    }

    /** @param  list<int>  $ids */
    private function assertKnownIds(array $ids, array $existingIds, string $label): void
    {
        $unknown = array_diff($ids, $existingIds);

        if ($unknown !== []) {
            throw new LogicException("Die Auswahl enthält mindestens eine unbekannte {$label}.");
        }
    }
}
