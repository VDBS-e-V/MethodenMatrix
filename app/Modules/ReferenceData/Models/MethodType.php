<?php

namespace App\Modules\ReferenceData\Models;

use App\Modules\Methods\Models\MethodVersion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F-03/F-09 Methodentyp (M10): verwaltbare, aber **optionale** Liste
 * (anders als Phase kein Pflichtfeld bei Veröffentlichung, siehe
 * Migrations-Docblock). Verwaltungsoberfläche in
 * App\Modules\ReferenceData\Http\Controllers\ReferenceDataController,
 * analog zu Phase/SocialForm.
 */
class MethodType extends Model
{
    /** @var list<string> */
    protected $fillable = ['name'];

    /**
     * Methodenstaende (jeder Status: Entwurf/veroeffentlicht/historisch),
     * die auf diesen Methodentyp verweisen - Grundlage fuer den
     * Loeschschutz in ReferenceDataService::deleteMethodType() und die
     * Methodenzahl-Anzeige in der Verwaltungsuebersicht.
     *
     * @return HasMany<MethodVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(MethodVersion::class);
    }
}
