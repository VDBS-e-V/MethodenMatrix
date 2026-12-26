<?php

namespace App\Modules\Methods\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-11 Export, Word-Platzhalter-Vorlage (2026-12-26): einzeilige
 * Einstellungstabelle (immer `id=1`, siehe Migration
 * 2026_12_26_000001) - Zugriff ausschließlich über
 * WordTemplateService, nicht direkt über dieses Model (analog zu
 * PdfTemplate).
 */
class WordExportTemplate extends Model
{
    /** @var list<string> */
    protected $fillable = ['stored_path', 'original_filename', 'size_bytes', 'uploaded_by'];

    protected $casts = [
        'size_bytes' => 'integer',
    ];
}
