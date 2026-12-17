<?php

namespace Database\Seeders;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use Illuminate\Database\Seeder;

/**
 * Muster-/Beispieldaten fuer die lokale Entwicklung und manuelle UI-Tests
 * (Suche, Dashboard, Workshop-Reihen, Verwaltung mit echten Inhalten statt
 * leeren Listen).
 *
 * WICHTIG (AGENTS.md: "Testdaten sind kuenstlich und ausschliesslich in
 * Testumgebungen. Keine Beispieldaten im ausgelieferten Installer."):
 * - Dieser Seeder wird vom Installer/Update-Workflow an keiner Stelle
 *   aufgerufen (anders als {@see DefaultReferenceDataSeeder}, der die
 *   verbindlichen Standardwerte fuer Phasen/Sozialformen liefert).
 * - Es gibt bewusst keine `DatabaseSeeder`-Klasse in diesem Projekt, die
 *   `php artisan db:seed` ohne Angabe automatisch ausfuehren wuerde.
 * - Aufruf ausschliesslich manuell in einer lokalen Entwicklungs-/
 *   Testumgebung: `php artisan db:seed --class="Database\\Seeders\\DemoMethodsSeeder"`.
 * - Alle Namen/Inhalte sind frei erfunden, keine echten Personen- oder
 *   Vereinsdaten.
 *
 * Legt zusaetzlich zu den Standard-Phasen/Sozialformen (siehe
 * {@see DefaultReferenceDataSeeder}, wird hier idempotent mit ausgefuehrt)
 * einige veroeffentlichte Beispielmethoden, zwei Workshop-Reihen, einen
 * offenen Entwurf und eine archivierte Methode an.
 */
class DemoMethodsSeeder extends Seeder
{
    public function run(): void
    {
        (new DefaultReferenceDataSeeder)->run();

        $phase = fn (string $name) => Phase::query()->where('name', $name)->firstOrFail();
        $socialForm = fn (string $name) => SocialForm::query()->where('name', $name)->firstOrFail();

        $teamtage = WorkshopSeries::query()->firstOrCreate(
            ['name' => 'Teamtage Jugendgruppen'],
            ['description' => 'Zweitaegiges Format fuer neu zusammengestellte Jugendgruppen zu Saisonbeginn.']
        );

        $konflikt = WorkshopSeries::query()->firstOrCreate(
            ['name' => 'Konfliktmoderation Grundkurs'],
            ['description' => 'Einfuehrung in Moderationstechniken fuer Gruppenleitungen.']
        );

        $published = [
            [
                'title' => 'Vorstellungsrunde mit Gegenstand',
                'material' => '<p>Je Teilnehmendem ein mitgebrachter persoenlicher Gegenstand.</p>',
                'durchfuehrung' => '<p>Alle sitzen im Stuhlkreis. Reihum stellt jede Person einen mitgebrachten '
                    .'Gegenstand vor und erzaehlt in ein bis zwei Saetzen, warum er ihr wichtig ist. '
                    .'Die Gruppenleitung beginnt, um die Laenge der Beitraege vorzugeben.</p>',
                'duration' => [10, 20],
                'groupSize' => [6, 20, false],
                'phase' => 'Kennenlernen',
                'socialForms' => ['Plenum'],
                'series' => [$teamtage],
            ],
            [
                'title' => 'Partnerinterview',
                'material' => '<p>Keine Materialien erforderlich.</p>',
                'materialNotRequired' => true,
                'durchfuehrung' => '<p>Die Gruppe wird in Zweiergruppen aufgeteilt. Jede Person befragt ihr '
                    .'Gegenueber fuenf Minuten lang zu vorgegebenen Fragen (z. B. "Was erwartest du dir von '
                    .'der Gruppe?"), danach wird gewechselt. Zum Abschluss stellt jede Person ihr '
                    .'Interview-Gegenueber kurz im Plenum vor.</p>',
                'duration' => [15, 20],
                'groupSize' => [4, 24, false],
                'phase' => 'Warm-up',
                'socialForms' => ['Partnerarbeit'],
                'series' => [$teamtage],
            ],
            [
                'title' => 'Weltcafe zu Vereinszielen',
                'material' => '<p>Tischdecken aus Papier, dicke Stifte in mehreren Farben, '
                    .'ein Thementisch pro Kleingruppe.</p>',
                'durchfuehrung' => '<p>Die Teilnehmenden verteilen sich auf mehrere Tische mit je einer '
                    .'Leitfrage zu den Vereinszielen. In mehreren Runden wechseln alle bis auf eine '
                    .'"Tischgastgeberin" den Tisch, waehrend auf der Tischdecke mitgeschrieben wird. '
                    .'Am Ende stellt jede Tischgastgeberin die Ergebnisse im Plenum vor.</p>',
                'duration' => [45, 60],
                'groupSize' => [12, 30, false],
                'phase' => 'Erarbeitung',
                'socialForms' => ['Kleingruppenarbeit'],
                'series' => [$konflikt],
            ],
            [
                'title' => 'Stille Diskussion (Placemat)',
                'material' => '<p>Je Kleingruppe ein großes Blatt Papier, in Felder vorgefaltet, plus Stifte.</p>',
                'durchfuehrung' => '<p>Jede Kleingruppe erhaelt ein Placemat: ein zentrales Feld fuer die '
                    .'gemeinsame Fragestellung, umgeben von einem Feld je Person. Zunaechst schreibt jede '
                    .'Person still ihre eigene Position in ihr Feld, danach werden gemeinsame Punkte in die '
                    .'Mitte uebertragen und im Plenum verglichen.</p>',
                'duration' => [30, 45],
                'groupSize' => [8, 16, false],
                'phase' => 'Vertiefung',
                'socialForms' => ['Kleingruppenarbeit', 'Einzelarbeit'],
                'series' => [$konflikt, $teamtage],
            ],
            [
                'title' => 'Blitzlichtrunde zum Abschluss',
                'material' => '<p>Keine Materialien erforderlich.</p>',
                'materialNotRequired' => true,
                'durchfuehrung' => '<p>Im Stehkreis gibt jede Person reihum in ein bis zwei Saetzen ein kurzes '
                    .'Feedback zur Einheit, ohne dass darauf inhaltlich eingegangen oder diskutiert wird. '
                    .'Die Gruppenleitung schliesst die Runde mit einer eigenen Rueckmeldung ab.</p>',
                'duration' => [10, 15],
                'groupSize' => [4, 0, true],
                'phase' => 'Reflexion',
                'socialForms' => ['Plenum'],
                'series' => [],
            ],
            [
                'title' => 'Zukunftswerkstatt: Abschlusspraesentation',
                'material' => '<p>Moderationskarten, Pinnwaende je Kleingruppe, Praesentationsflaechen.</p>',
                'durchfuehrung' => '<p>Nach einer vorangegangenen Ideenphase arbeiten Kleingruppen ihre '
                    .'Vorschlaege zu konkreten Umsetzungsschritten aus und bereiten eine kurze Praesentation '
                    .'vor. Im Plenum stellt jede Kleingruppe ihre Ergebnisse vor, anschliessend werden '
                    .'naechste Schritte gemeinsam festgehalten.</p>',
                'duration' => [60, 90],
                'groupSize' => [10, 40, false],
                'phase' => 'Abschluss',
                'socialForms' => ['Kleingruppenarbeit', 'Plenum'],
                'series' => [$teamtage],
            ],
        ];

        foreach ($published as $data) {
            $method = Method::factory()->create();

            $version = MethodVersion::factory()->published()->create([
                'method_id' => $method->id,
                'title' => $data['title'],
                'material_html' => $data['material'],
                'material_not_required' => $data['materialNotRequired'] ?? false,
                'durchfuehrung_html' => $data['durchfuehrung'],
                'duration_min_minutes' => $data['duration'][0],
                'duration_max_minutes' => $data['duration'][1],
                'group_size_min' => $data['groupSize'][0],
                'group_size_max' => $data['groupSize'][2] ? null : $data['groupSize'][1],
                'group_size_no_max' => $data['groupSize'][2],
                'phase_id' => $phase($data['phase'])->id,
            ]);

            $version->socialForms()->attach(
                array_map(fn (string $name) => $socialForm($name)->id, $data['socialForms'])
            );

            if ($data['series'] !== []) {
                $method->workshopSeries()->attach(array_map(fn (WorkshopSeries $s) => $s->id, $data['series']));
            }
        }

        // Ein offener Entwurf (noch nicht veroeffentlicht) fuer Dashboard/Entwuerfe-Ansicht.
        $draftMethod = Method::factory()->create();
        MethodVersion::factory()->create([
            'method_id' => $draftMethod->id,
            'title' => 'Rollenspiel zu Konfliktsituationen (Entwurf)',
            'durchfuehrung_html' => '<p>Entwurf: Kleingruppen entwickeln kurze Rollenspielszenen zu '
                .'typischen Konfliktsituationen im Gruppenalltag und stellen sie anschliessend vor.</p>',
            'phase_id' => $phase('Vertiefung')->id,
        ]);

        // Eine archivierte Methode (mit veroeffentlichtem Stand vor dem Archivieren) fuer die Verwaltungsansicht.
        $archivedMethod = Method::factory()->archived()->create();
        MethodVersion::factory()->historical()->create([
            'method_id' => $archivedMethod->id,
            'title' => 'Alte Kennenlernuebung (archiviert)',
            'durchfuehrung_html' => '<p>Nicht mehr aktiv genutzte Kennenlernuebung, zu Dokumentationszwecken archiviert.</p>',
            'phase_id' => $phase('Kennenlernen')->id,
        ]);
    }
}
