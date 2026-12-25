<?php

namespace App\Modules\Import\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-08 Import-Historie/Protokoll (M09 Baustein 6) - siehe
 * Migrations-Docblock. Unveränderlicher Zusammenfassungs-Eintrag je
 * bestätigtem Importlauf, geschrieben in ImportBatchService::confirm().
 */
class ImportBatchLog extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'imported_by',
        'original_filename',
        'total_rows',
        'imported_count',
        'skipped_count',
        'created_workshop_series_count',
        'created_tags_count',
    ];
}
