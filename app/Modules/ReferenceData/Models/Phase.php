<?php

namespace App\Modules\ReferenceData\Models;

use Database\Factories\PhaseFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * F-09 Phasen (globale, unabhaengige Liste). Schema/Standardwerte seit
 * M01.4; Verwaltungsoberflaeche und persoenliche Reihenfolge folgen in
 * M03/M04 (siehe app/Modules/ReferenceData/README.md). `HasFactory` seit
 * M03 ausschliesslich fuer Testdaten (M03-Methodenstaende referenzieren
 * eine Phase); keine funktionale Erweiterung dieses Moduls.
 */
class Phase extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'sort_order'];

    /**
     * Laravels Standard-Namensratelogik erwartet die Factory unter
     * Database\Factories\ReferenceData\Models\PhaseFactory (gespiegelte
     * App-Namespace-Struktur ohne "App"); unsere Factories liegen aber
     * flach direkt unter Database\Factories, daher explizite Zuordnung.
     *
     * @return Factory<static>
     */
    protected static function newFactory(): Factory
    {
        return PhaseFactory::new();
    }
}
