<?php

namespace App\Modules\Methods\Models;

use Database\Factories\MethodVersionAttachmentFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F-07 Anhang (M06) - siehe Migration
 * 2026_12_13_000011_create_method_version_attachments_table für die
 * fachliche Begründung (an einen Methodenstand gebunden, physisch je
 * Stand kopiert statt geteilt).
 */
class MethodVersionAttachment extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'method_version_id', 'display_name', 'original_filename', 'stored_path',
        'mime_type', 'extension', 'size_bytes', 'position', 'uploaded_by',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'position' => 'integer',
    ];

    /** @return BelongsTo<MethodVersion, $this> */
    public function methodVersion(): BelongsTo
    {
        return $this->belongsTo(MethodVersion::class);
    }

    /**
     * Siehe ReferenceData\Models\Phase::newFactory() fuer die Begruendung
     * der expliziten Zuordnung (flache Factory-Namespaces statt
     * gespiegelter Struktur).
     *
     * @return Factory<MethodVersionAttachment>
     */
    protected static function newFactory(): Factory
    {
        return MethodVersionAttachmentFactory::new();
    }
}
