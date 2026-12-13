<?php

namespace App\Modules\ReferenceData\Models;

use App\Modules\Methods\Models\Method;
use Database\Factories\WorkshopSeriesFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F-09 Workshop-Reihen (M04, PROJECT_SPEC.md Abschnitt 10): Name Pflicht,
 * Beschreibung optional, manuelle Methodenzuordnung, manuelles Mapping
 * auf Portal-Qualifikations-IDs (keine Zugriffsbeschränkung dadurch).
 */
class WorkshopSeries extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'description'];

    /** @return BelongsToMany<Method, $this> */
    public function methods(): BelongsToMany
    {
        return $this->belongsToMany(Method::class, 'method_workshop_series');
    }

    /** @return HasMany<WorkshopSeriesQualification, $this> */
    public function qualifications(): HasMany
    {
        return $this->hasMany(WorkshopSeriesQualification::class);
    }

    /**
     * Siehe Phase::newFactory() fuer die Begruendung der expliziten
     * Zuordnung (flache Factory-Namespaces statt gespiegelter Struktur).
     *
     * @return Factory<WorkshopSeries>
     */
    protected static function newFactory(): Factory
    {
        return WorkshopSeriesFactory::new();
    }
}
