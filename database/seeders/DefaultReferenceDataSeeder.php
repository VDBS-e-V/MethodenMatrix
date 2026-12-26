<?php

namespace Database\Seeders;

use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use Illuminate\Database\Seeder;

/**
 * Zentrale Standardwerte fuer Phasen und Sozialformen (F-09), 1:1 aus
 * PROJECT_SPEC.md Abschnitt 10 uebernommen. Keine Beispielmethoden oder
 * sonstigen Testdaten (AGENTS.md, docs/ROADMAP.md M01,
 * docs/ACCEPTANCE_TESTS.md M01-A04: "Standardwerte einmalig, null
 * Beispielmethoden"). updateOrCreate + eindeutiger name-Index
 * (Migrationen) machen einen wiederholten Installer-/Migrationslauf
 * duplikatsicher.
 *
 * Methodentypen (M10, bewusst zurueckhaltender Startbestand ohne
 * PROJECT_SPEC.md-Vorgabe) wurden hier bis 2026-12-25 ebenfalls
 * geseedet - das Feature wurde an diesem Tag vollstaendig entfernt
 * (siehe docs/DECISIONS.md: "sinnlos ... wird nie verwendet").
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
    }
}
