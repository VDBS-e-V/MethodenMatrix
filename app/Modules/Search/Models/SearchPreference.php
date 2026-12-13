<?php

namespace App\Modules\Search\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-02 bevorzugte Ansicht (M05) - siehe Migration
 * 2026_12_13_000009_create_search_preferences_table für die Begründung
 * von `portal_sub` statt Fremdschlüssel.
 */
class SearchPreference extends Model
{
    public const VIEW_TABLE = 'table';

    public const VIEW_CARDS = 'cards';

    /** @var list<string> */
    protected $fillable = ['portal_sub', 'view'];
}
