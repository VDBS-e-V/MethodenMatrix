<?php

namespace App\Modules\Methods\Models;

use App\Modules\Methods\Services\AttachmentSettingsService;
use Illuminate\Database\Eloquent\Model;

/**
 * F-07 Anhänge (M06): einzeilige Einstellungstabelle (immer `id=1`,
 * siehe Migration 2026_12_13_000012) - Zugriff ausschließlich über
 * {@see AttachmentSettingsService}, nicht direkt über dieses Model.
 */
class AttachmentSetting extends Model
{
    /** @var list<string> */
    protected $fillable = ['max_size_bytes'];

    protected $casts = [
        'max_size_bytes' => 'integer',
    ];
}
