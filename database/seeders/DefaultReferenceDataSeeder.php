<?php

namespace Database\Seeders;

use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use Illuminate\Database\Seeder;

/**
 * Zentrale Standardwerte fuer Phasen, Sozialformen und Methodentypen
 * (F-09). Phasen/Sozialformen 1:1 aus PROJECT_SPEC.md Abschnitt 10
 * uebernommen. Keine Beispielmethoden oder sonstigen Testdaten
 * (AGENTS.md, docs/ROADMAP.md M01, docs/ACCEPTANCE_TESTS.md M01-A04:
 * "Standardwerte einmalig, null Beispielmethoden"). updateOrCreate +
 * eindeutiger name-Index (Migrationen) machen einen wiederholten
 * Installer-/Migrationslauf duplikatsicher.
 *
 * Methodentypen sind, anders als Phasen/Sozialformen, **keine**
 * PROJECT_SPEC.md-Vorgabe, sondern ein bewusst zurueckhaltender
 * Startbestand (M10, docs/DECISIONS.md 2026-12-21) - ueber die
 * Referenzdatenverwaltung jederzeit umbenennbar/erweiterbar/loeschbar,
 * kein Pflichtfeld.
 */
class DefaultReferenceDataSeeder extends Seeder
{
    /** @var list<string> */
    private const PHASES = [
        'Kennenlernen',
        'Warm-up',
        'Erarbeitung',
        'Vertiefung',
        'Reflexion',
        'Abschluss',
    ];

    /** @var list<string> */
    private const SOCIAL_FORMS = [
        'Einzelarbeit',
        'Partnerarbeit',
        'Kleingruppenarbeit',
        'Plenum',
    ];

    /** @var list<string> */
    private const METHOD_TYPES = [
        'Energizer',
        'Kennenlernspiel',
        'Wissensvermittlung',
        'Diskussion/Reflexion',
        'Kreativmethode',
        'Bewegungsspiel',
    ];

    public function run(): void
    {
        foreach (self::PHASES as $index => $name) {
            Phase::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index]
            );
        }

        foreach (self::SOCIAL_FORMS as $name) {
            SocialForm::query()->updateOrCreate(['name' => $name], []);
        }

        foreach (self::METHOD_TYPES as $name) {
            MethodType::query()->updateOrCreate(['name' => $name], []);
        }
    }
}
