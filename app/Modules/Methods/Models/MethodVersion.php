<?php

namespace App\Modules\Methods\Models;

use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use Database\Factories\MethodVersionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /**
     * `short_description`/`method_type_id`/`location` (M10,
     * docs/DECISIONS.md 2026-12-21): neue, bewusst optionale Metadaten -
     * keines davon ist Teil der sechs fachlichen Pflichtfelder (siehe
     * Migrations-Docblock).
     *
     * @var list<string>
     */
    protected $fillable = [
        'method_id', 'status', 'title', 'short_description', 'material_html', 'material_not_required',
        'durchfuehrung_html', 'duration_min_minutes', 'duration_max_minutes',
        'group_size_min', 'group_size_max', 'group_size_no_max', 'phase_id',
        'method_type_id', 'location',
        'created_by', 'updated_by', 'published_at', 'retire_at',
        'locked_by', 'lock_token', 'locked_at', 'lock_expires_at',
    ];

    /** @var list<string> Erlaubte Werte fuer `location` (M10). */
    public const LOCATIONS = ['indoor', 'outdoor', 'both'];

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

    /**
     * F-09 Methodentyp (M10), optional - siehe MethodType-Docblock.
     *
     * @return BelongsTo<MethodType, $this>
     */
    public function methodType(): BelongsTo
    {
        return $this->belongsTo(MethodType::class);
    }

    /**
     * F-03 Schlagwoerter (M10), frei vergeben - siehe Tag-Docblock.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'method_version_tag');
    }

    /** @return HasMany<MethodVersionAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(MethodVersionAttachment::class)->orderBy('position');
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

    /**
     * F-02 Volltextsuche (M05): `search_text` wird bei jedem Speichern
     * aus Titel/Material/Durchfuehrung neu berechnet, unabhaengig davon,
     * welche Service-Methode den Stand speichert (saveDraft, Kopieren
     * beim Oeffnen eines neuen Entwurfs, Duplizieren,
     * Historien-Wiederherstellung) - ein einziger, immer aktueller
     * Ableitungsort statt mehrerer potenziell auseinanderlaufender
     * Call-Sites in MethodLifecycleService (siehe Migration
     * 2026_12_13_000008).
     */
    protected static function booted(): void
    {
        static::saving(function (self $version) {
            // `short_description` ist bereits Klartext (kein HTML, siehe
            // Migrations-Docblock) - anders als `method_type`/`tags`
            // (Fremdschluessel/Pivot, nur nach dem Speichern verfuegbar,
            // siehe copyableAttributes()-Kommentar in
            // MethodLifecycleService) direkt hier verfuegbar.
            $version->search_text = trim(implode(' ', array_filter([
                (string) $version->title,
                (string) $version->short_description,
                self::plainText($version->material_html),
                self::plainText($version->durchfuehrung_html),
            ], fn (string $part) => $part !== '')));
        });
    }

    private static function plainText(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $decoded = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/', ' ', $decoded));
    }
}
