<?php

namespace App\Modules\ReferenceData\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-09 Phasen (globale, unabhaengige Liste). Schema/Standardwerte seit
 * M01.4; Verwaltungsoberflaeche und persoenliche Reihenfolge folgen in
 * M03/M04 (siehe app/Modules/ReferenceData/README.md).
 */
class Phase extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'sort_order'];
}
