<?php

namespace App\Modules\ReferenceData\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * F-09 Sozialformen (verwaltbare Liste). Schema/Standardwerte seit
 * M01.4; Verwaltungsoberflaeche folgt in M03/M04 (siehe
 * app/Modules/ReferenceData/README.md). `HasFactory` seit M03
 * ausschliesslich fuer Testdaten (M03-Methodenstaende referenzieren
 * Sozialformen); keine funktionale Erweiterung dieses Moduls.
 */
class SocialForm extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name'];
}
