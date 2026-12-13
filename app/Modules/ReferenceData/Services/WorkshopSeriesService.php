<?php

namespace App\Modules\ReferenceData\Services;

use App\Modules\Methods\Models\Method;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use LogicException;

/**
 * F-09 Workshop-Reihen (M04, PROJECT_SPEC.md Abschnitt 10). Nur fuer
 * Verwaltungsrollen (RoleAuthorizer::ACCESS_MANAGE) - die Rollenpruefung
 * selbst erfolgt im Controller, analog zu ReferenceDataService.
 */
class WorkshopSeriesService
{
    public function create(string $name, ?string $description): WorkshopSeries
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name der Workshop-Reihe darf nicht leer sein.');
        }

        if (WorkshopSeries::query()->where('name', $name)->exists()) {
            throw new LogicException('Es gibt bereits eine Workshop-Reihe mit diesem Namen.');
        }

        return WorkshopSeries::query()->create([
            'name' => $name,
            'description' => $this->normalizeDescription($description),
        ]);
    }

    public function update(WorkshopSeries $series, string $name, ?string $description): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name der Workshop-Reihe darf nicht leer sein.');
        }

        if (WorkshopSeries::query()->where('name', $name)->where('id', '!=', $series->id)->exists()) {
            throw new LogicException('Es gibt bereits eine Workshop-Reihe mit diesem Namen.');
        }

        $series->update([
            'name' => $name,
            'description' => $this->normalizeDescription($description),
        ]);
    }

    /**
     * Entfernt nur die Verknuepfungen (Pivot, Qualifikationsmapping) -
     * Methoden selbst bleiben unveraendert bestehen (PROJECT_SPEC.md
     * Abschnitt 10: "Löschen der Reihe entfernt Verknüpfungen, nicht
     * Methoden"). Kein Referenzschutz noetig, da das Loeschen einer Reihe
     * immer zulaessig ist.
     */
    public function delete(WorkshopSeries $series): void
    {
        $series->delete();
    }

    public function addQualification(WorkshopSeries $series, string $qualificationId, ?string $label): void
    {
        $qualificationId = trim($qualificationId);

        if ($qualificationId === '') {
            throw new LogicException('Die Qualifikations-ID darf nicht leer sein.');
        }

        if ($series->qualifications()->where('qualification_id', $qualificationId)->exists()) {
            throw new LogicException('Diese Qualifikations-ID ist bereits zugeordnet.');
        }

        $series->qualifications()->create([
            'qualification_id' => $qualificationId,
            'qualification_label' => $this->normalizeDescription($label),
        ]);
    }

    public function removeQualification(WorkshopSeries $series, int $qualificationMappingId): void
    {
        $series->qualifications()->where('id', $qualificationMappingId)->delete();
    }

    /** Idempotent: bereits zugeordnete Methoden werden nicht doppelt verknüpft. */
    public function attachMethod(WorkshopSeries $series, Method $method): void
    {
        $series->methods()->syncWithoutDetaching([$method->id]);
    }

    public function detachMethod(WorkshopSeries $series, Method $method): void
    {
        $series->methods()->detach($method->id);
    }

    private function normalizeDescription(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
