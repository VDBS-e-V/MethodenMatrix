<?php

namespace App\Modules\ReferenceData\Models;

use App\Modules\Methods\Models\MethodVersion;
use Database\Factories\PhaseFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F-09 Phasen (globale, unabhaengige Liste). Schema/Standardwerte seit
 * M01.4; Verwaltungsoberflaeche (M04) in
 * App\Modules\ReferenceData\Http\Controllers\ReferenceDataController,
 * persoenliche Reihenfolge in PhasePreferenceService. `HasFactory` seit
 * M03 ausschliesslich fuer Testdaten (M03-Methodenstaende referenzieren
 * eine Phase); keine funktionale Erweiterung dieses Moduls.
 */
class Phase extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'sort_order'];

    /**
     * Methodenstaende (jeder Status: Entwurf/veroeffentlicht/historisch),
     * die auf diese Phase verweisen – Grundlage fuer den Loeschschutz in
     * ReferenceDataService::deletePhase() und die Methodenzahl-Anzeige in
     * der Verwaltungsuebersicht.
     *
     * @return HasMany<MethodVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(MethodVersion::class);
    }

    /**
     * Laravels Standard-Namensratelogik erwartet die Factory unter
     * Database\Factories\ReferenceData\Models\PhaseFactory (gespiegelte
     * App-Namespace-Struktur ohne "App"); unsere Factories liegen aber
     * flach direkt unter Database\Factories, daher explizite Zuordnung.
     *
     * @return Factory<Phase>
     */
    protected static function newFactory(): Factory
    {
        return PhaseFactory::new();
    }
}
