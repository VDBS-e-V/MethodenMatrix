<?php

namespace App\Modules\Methods\Models;

use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use Database\Factories\MethodVersionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * F-03/F-04 Methodenstand (M03): Entwurf, veroeffentlichter Stand oder
 * historischer Stand. Unveraenderliche Snapshots inklusive Zuordnungen
 * (PROJECT_SPEC.md Abschnitt 5, "Umsetzungsvorschlag M03 Historie") –
 * ein veroeffentlichter/historischer Stand wird nie nachtraeglich
 * bearbeitet, nur per Veroeffentlichung ersetzt.
 */
class MethodVersion extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HISTORICAL = 'historical';

    /** Lebensdauer einer Bearbeitungssperre ohne Aktivitaet (O09/O10). */
    public const LOCK_TIMEOUT_MINUTES = 15;

    /** Wiederherstellungsfrist historischer Staende (PROJECT_SPEC.md Abschnitt 5). */
    public const HISTORY_RETENTION_DAYS = 60;

    /** @var list<string> */
    protected $fillable = [
        'method_id', 'status', 'title', 'material_html', 'material_not_required',
        'durchfuehrung_html', 'duration_min_minutes', 'duration_max_minutes',
        'group_size_min', 'group_size_max', 'group_size_no_max', 'phase_id',
        'created_by', 'updated_by', 'published_at', 'retire_at',
        'locked_by', 'lock_token', 'locked_at', 'lock_expires_at',
    ];

    protected $casts = [
        'material_not_required' => 'boolean',
        'group_size_no_max' => 'boolean',
        'published_at' => 'datetime',
        'retire_at' => 'datetime',
        'locked_at' => 'datetime',
        'lock_expires_at' => 'datetime',
    ];

    /** @return BelongsTo<Method, $this> */
    public function method(): BelongsTo
    {
        return $this->belongsTo(Method::class);
    }

    /** @return BelongsTo<Phase, $this> */
    public function phase(): BelongsTo
    {
        return $this->belongsTo(Phase::class);
    }

    /** @return BelongsToMany<SocialForm, $this> */
    public function socialForms(): BelongsToMany
    {
        return $this->belongsToMany(SocialForm::class, 'method_version_social_form');
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isHistorical(): bool
    {
        return $this->status === self::STATUS_HISTORICAL;
    }

    /**
     * Historische Staende sind nur innerhalb der 60-Tage-Frist ab Abloesung
     * erreichbar (PROJECT_SPEC.md Abschnitt 5). `retire_at` ist bei
     * draft/published stets null, daher dort implizit immer zugaenglich.
     */
    public function isAccessible(): bool
    {
        return $this->retire_at === null || $this->retire_at->isFuture();
    }

    /** Ist die Bearbeitungssperre (noch) aktiv, d.h. nicht durch Inaktivitaet abgelaufen? */
    public function hasActiveLock(): bool
    {
        return $this->locked_by !== null
            && $this->lock_expires_at !== null
            && $this->lock_expires_at->isFuture();
    }

    /** Nur erreichbare (nicht abgelaufene) Staende. */
    public function scopeAccessible(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('retire_at')->orWhere('retire_at', '>', now());
        });
    }

    /**
     * Siehe ReferenceData\Models\Phase::newFactory() fuer die Begruendung
     * der expliziten Zuordnung (flache Factory-Namespaces statt
     * gespiegelter Struktur).
     *
     * @return Factory<MethodVersion>
     */
    protected static function newFactory(): Factory
    {
        return MethodVersionFactory::new();
    }
}
