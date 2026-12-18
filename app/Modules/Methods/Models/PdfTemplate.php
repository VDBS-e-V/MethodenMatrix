<?php

namespace App\Modules\Methods\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-11 Export, Deckblatt-Vorlage (M09): einzeilige Einstellungstabelle
 * (immer `id=1`, siehe Migration 2026_12_18_000001) - Zugriff
 * ausschließlich über {@see \App\Modules\Methods\Services\PdfTemplateService},
 * nicht direkt über dieses Model.
 */
class PdfTemplate extends Model
{
    /** @var list<string> */
    protected $fillable = ['stored_path', 'original_filename', 'size_bytes', 'uploaded_by'];

    protected $casts = [
        'size_bytes' => 'integer',
    ];
}
