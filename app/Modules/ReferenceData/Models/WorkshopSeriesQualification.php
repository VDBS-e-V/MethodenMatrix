<?php

namespace App\Modules\ReferenceData\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Einzelnes manuelles Mapping Workshop-Reihe -> Portal-Qualifikations-ID
 * (M04, docs/OPEN_QUESTIONS.md O11). Siehe Migration fuer die
 * Begruendung, warum `qualification_id` nicht gegen einen Live-Katalog
 * validiert wird.
 */
class WorkshopSeriesQualification extends Model
{
    /** @var list<string> */
    protected $fillable = ['workshop_series_id', 'qualification_id', 'qualification_label'];

    /** @return BelongsTo<WorkshopSeries, $this> */
    public function workshopSeries(): BelongsTo
    {
        return $this->belongsTo(WorkshopSeries::class);
    }
}
