<?php

namespace App\Modules\ReferenceData\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-01 Startseiten-Darstellungspräferenz (M05) - siehe Migration
 * 2026_12_13_000010_create_homepage_preferences_table für die
 * Abgrenzung zu {@see PhasePreference} (M04).
 */
class HomepagePreference extends Model
{
    /** @var list<string> */
    protected $fillable = ['portal_sub', 'visible_phase_ids', 'visible_workshop_series_ids'];

    protected $casts = [
        'visible_phase_ids' => 'array',
        'visible_workshop_series_ids' => 'array',
    ];
}
