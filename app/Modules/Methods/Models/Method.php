<?php

namespace App\Modules\Methods\Models;

use App\Modules\ReferenceData\Models\WorkshopSeries;
use Database\Factories\MethodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * F-03/F-04 Methode (M03): stabile Identitaet. Der eigentliche Inhalt liegt
 * in den zugehoerigen {@see MethodVersion}-Staenden (draft/published/
 * historical). Archivieren betrifft die gesamte Methode, nicht nur einen
 * einzelnen Stand (PROJECT_SPEC.md Abschnitt 6).
 */
class Method extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['created_by', 'archived_at'];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    /** @return HasMany<MethodVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(MethodVersion::class);
    }

    /**
     * Hoechstens ein aktiver Entwurf je Methode (siehe Migration/O09/O10).
     *
     * @return HasOne<MethodVersion, $this>
     */
    public function draft(): HasOne
    {
        return $this->hasOne(MethodVersion::class)->where('status', MethodVersion::STATUS_DRAFT);
    }

    /**
     * Genau ein veroeffentlichter Stand je Methode.
     *
     * @return HasOne<MethodVersion, $this>
     */
    public function published(): HasOne
    {
        return $this->hasOne(MethodVersion::class)->where('status', MethodVersion::STATUS_PUBLISHED);
    }

    /**
     * Historische Staende, unabhaengig von ihrer 60-Tage-Erreichbarkeit.
     *
     * @return HasMany<MethodVersion, $this>
     */
    public function historicalVersions(): HasMany
    {
        return $this->hasMany(MethodVersion::class)
            ->where('status', MethodVersion::STATUS_HISTORICAL)
            ->orderByDesc('published_at');
    }

    /**
     * F-09 Workshop-Reihen-Zuordnung (M04) - Eigenschaft der Methode als
     * Ganzes, nicht eines einzelnen Standes (siehe Migration
     * `method_workshop_series`).
     *
     * @return BelongsToMany<WorkshopSeries, $this>
     */
    public function workshopSeries(): BelongsToMany
    {
        return $this->belongsToMany(WorkshopSeries::class, 'method_workshop_series');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Nicht archivierte Methoden (Standardfall fuer reguläre Ansichten). */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Siehe ReferenceData\Models\Phase::newFactory() fuer die Begruendung
     * der expliziten Zuordnung (flache Factory-Namespaces statt
     * gespiegelter Struktur).
     *
     * @return Factory<Method>
     */
    protected static function newFactory(): Factory
    {
        return MethodFactory::new();
    }
}
