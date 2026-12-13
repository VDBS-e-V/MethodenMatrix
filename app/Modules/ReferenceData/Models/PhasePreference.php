<?php

namespace App\Modules\ReferenceData\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-09 persönliche Phasenreihenfolge je Portal-Nutzer (M04). Siehe
 * Migration `2026_12_13_000004_create_phase_preferences_table` für die
 * Begründung von `portal_sub` statt einer Nutzer-Fremdschlüsselbeziehung.
 * Keine Factory: ausschließlich über PhasePreferenceService erzeugt/
 * verändert, nie direkt in Tests als Modell-Fixture benötigt.
 */
class PhasePreference extends Model
{
    /** @var list<string> */
    protected $fillable = ['portal_sub', 'phase_order'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'phase_order' => 'array',
        ];
    }
}
