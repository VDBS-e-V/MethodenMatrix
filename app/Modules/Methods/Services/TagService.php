<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\Tag;
use Illuminate\Support\Collection;

/**
 * F-03 Schlagwörter (M10): loest eine Liste roher Namen (aus dem
 * Bearbeitungsformular oder dem Import) in Tag-IDs auf, legt dabei
 * unbekannte Namen automatisch neu an - gleiches Prinzip wie
 * ImportBatchService::resolveOrCreateWorkshopSeries() fuer
 * Workshop-Reihen, hier aber zentral fuer beide Aufrufer (manuelles
 * Bearbeiten UND Import) in einem Service, da Tags (anders als
 * Workshop-Reihen) keine eigene Verwaltungsoberflaeche mit eigenem
 * Service haben.
 *
 * "LIKE" statt LOWER()-Vergleich fuer Gross-/Kleinschreibungstoleranz,
 * konsistent mit ImportRowValidator::resolvePhase().
 */
final class TagService
{
    /**
     * @param  list<string>  $names
     * @return Collection<int, Tag>
     */
    public function resolveOrCreateMany(array $names): Collection
    {
        $tags = collect();

        foreach ($this->normalizeNames($names) as $name) {
            $tags->push($this->resolveOrCreateOne($name));
        }

        return $tags->unique('id')->values();
    }

    private function resolveOrCreateOne(string $name): Tag
    {
        $existing = Tag::query()->where('name', 'LIKE', $name)->first();

        if ($existing !== null) {
            return $existing;
        }

        return Tag::query()->create(['name' => $name]);
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function normalizeNames(array $names): array
    {
        $normalized = array_map(static fn (string $name): string => trim($name), $names);

        return array_values(array_unique(array_filter($normalized, static fn (string $name): bool => $name !== '')));
    }
}
