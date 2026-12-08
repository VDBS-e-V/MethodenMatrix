<?php

namespace App\Modules\ReferenceData\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * F-09 Sozialformen (verwaltbare Liste). Schema/Standardwerte seit
 * M01.4; Verwaltungsoberflaeche folgt in M03/M04 (siehe
 * app/Modules/ReferenceData/README.md).
 */
class SocialForm extends Model
{
    /** @var list<string> */
    protected $fillable = ['name'];
}
