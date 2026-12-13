<?php

namespace App\Modules\Methods\Models;

use Database\Factories\MethodFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
