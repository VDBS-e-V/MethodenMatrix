<?php

namespace App\Modules\ReferenceData\Services;

use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\PhasePreference;
use Illuminate\Support\Collection;
use LogicException;

/**
 * F-09 persönliche Phasenreihenfolge (M04, PROJECT_SPEC.md Abschnitt 10,
 * Testfall M04-A06). Jede authentifizierte Person darf ihre eigene
 * Anzeigereihenfolge der Phasen anpassen (keine Verwaltungsrolle
 * erforderlich, anders als ReferenceDataService) – reine
 * Darstellungspräferenz ohne Sicherheitsrelevanz.
 */
class PhasePreferenceService
{
    /**
     * Liefert die fuer `$sub` aufgeloeste Reihenfolge: gespeicherte
     * Praeferenz (gefiltert auf noch existierende Phasen, siehe
     * ReferenceDataService::deletePhase()), ergaenzt um neue, zentral
     * hinzugefuegte Phasen am Ende in zentraler Standardreihenfolge
     * (M04-A06: "Neue Phase zentral hinzugefügt → wird am Ende der
     * persönlichen Reihenfolge angehängt"). Ohne gespeicherte Praeferenz
     * gilt direkt der zentrale Standard (`sort_order`).
     *
     * @return Collection<int, Phase>
     */
    public function resolveOrder(string $sub): Collection
    {
        $allPhasesById = Phase::query()->orderBy('sort_order')->get()->keyBy('id');

        $preference = PhasePreference::query()->where('portal_sub', $sub)->first();

        if ($preference === null) {
            return $allPhasesById->values();
        }

        $storedIds = array_map('intval', (array) $preference->phase_order);

        $ordered = collect($storedIds)
            ->filter(fn (int $id) => $allPhasesById->has($id))
            ->map(fn (int $id) => $allPhasesById->get($id));

        $remaining = $allPhasesById->reject(
            fn (Phase $phase) => in_array($phase->id, $storedIds, true),
        );

        return $ordered->merge($remaining->values())->values();
    }

    /**
     * Speichert die uebergebene Reihenfolge unveraendert (als Teilmenge
     * oder Vollmenge der aktuell existierenden Phasen-IDs) – Vollstaendig-
     * keit wird bewusst nicht erzwungen, da resolveOrder() fehlende
     * Phasen ohnehin automatisch anhaengt; so bleibt die Methode robust
     * gegen zwischenzeitlich zentral hinzugefuegte Phasen, von denen das
     * Frontend beim Speichern noch nichts wusste.
     *
     * @param  list<int>  $orderedPhaseIds
     *
     * @throws LogicException wenn eine unbekannte Phasen-ID enthalten ist
     */
    public function setOrder(string $sub, array $orderedPhaseIds): void
    {
        $existingIds = Phase::query()->pluck('id')->all();

        $unknown = array_diff($orderedPhaseIds, $existingIds);

        if ($unknown !== []) {
            throw new LogicException('Die Reihenfolge enthält mindestens eine unbekannte Phase.');
        }

        // Dubletten entfernen, Reihenfolge dabei erhalten.
        $orderedPhaseIds = array_values(array_unique($orderedPhaseIds));

        PhasePreference::query()->updateOrCreate(
            ['portal_sub' => $sub],
            ['phase_order' => $orderedPhaseIds],
        );
    }

    /**
     * Zurücksetzen (M04-A06: "Zurücksetzen → übernimmt aktuellen
     * zentralen Standard") – löscht die persönliche Einstellung
     * vollständig, statt sie auf die aktuelle zentrale Reihenfolge zu
     * setzen, damit künftige zentrale Änderungen wieder direkt
     * durchschlagen (sonst wäre unmittelbar nach dem Zurücksetzen erneut
     * eine "eingefrorene" Reihenfolge gespeichert).
     */
    public function resetOrder(string $sub): void
    {
        PhasePreference::query()->where('portal_sub', $sub)->delete();
    }
}
