<?php

namespace App\Modules\Search\Services;

use App\Modules\Search\Models\SearchPreference;
use InvalidArgumentException;

/**
 * F-02 bevorzugte Ansicht (M05) - siehe Migration
 * 2026_12_13_000009_create_search_preferences_table.
 */
final class SearchPreferenceService
{
    public function resolveView(string $portalUserSub): string
    {
        return SearchPreference::query()->where('portal_sub', $portalUserSub)->value('view')
            ?? SearchPreference::VIEW_TABLE;
    }

    public function setView(string $portalUserSub, string $view): void
    {
        if (! in_array($view, [SearchPreference::VIEW_TABLE, SearchPreference::VIEW_CARDS], true)) {
            throw new InvalidArgumentException('Unbekannte Ansicht.');
        }

        SearchPreference::query()->updateOrCreate(['portal_sub' => $portalUserSub], ['view' => $view]);
    }
}
