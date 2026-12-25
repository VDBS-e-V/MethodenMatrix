<?php

namespace App\Modules\Import\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * F-08 Vorlage-Erzeugung (M07, IMPORT_CONTRACT.md "Grundsätze": "Vorlage
 * ... direkt auf der Importseite herunterladbar; aktuelle Phasen,
 * Sozialformen und Reihen aus dem System berücksichtigen"). Schema und
 * Reihenfolge der Spalten identisch zu ImportDocumentationService, damit
 * Vorlage und Dokumentation nicht auseinanderlaufen.
 */
final class ImportTemplateService
{
    /**
     * Formatversion 2 (M10, docs/DECISIONS.md 2026-12-21): vier neue
     * Spalten am Ende angehängt statt die bestehende Reihenfolge
     * umzusortieren - rückwärtskompatibel zu bereits heruntergeladenen
     * Formatversion-1-Vorlagen (siehe ImportDocumentationService-Docblock).
     * `methodentyp` war eine dieser vier Spalten, wurde aber am
     * 2026-12-25 vollstaendig entfernt (siehe docs/DECISIONS.md) - die
     * Formatversion bleibt bei 2 (keine neue Spalte, nur eine entfernte;
     * `assertHeaderMatchesTemplate()`s Teilmengen-Pruefung akzeptiert
     * weiterhin auch aeltere Dateien mit einer "methodentyp"-Spalte,
     * deren Inhalt wird beim Import schlicht ignoriert).
     *
     * @var list<string>
     */
    public const COLUMNS = [
        'titel', 'material', 'durchfuehrung', 'dauer_min', 'dauer_max',
        'gruppengroesse_min', 'gruppengroesse_max', 'gruppengroesse_unbegrenzt',
        'sozialformen', 'phase', 'workshop_reihen',
        'kurzbeschreibung', 'durchfuehrungsort', 'schlagwoerter',
    ];

    public function __construct(private readonly ImportDocumentationService $documentation) {}

    /**
     * CSV: UTF-8 mit BOM, Komma als Feldtrennzeichen (siehe
     * IMPORT_CONTRACT.md/DECISIONS.md, 2026-12-13, "M07 (Import, O14)").
     * Erste Zeile ist eine auskommentierte Formatversion, die beim
     * Einlesen übersprungen wird, danach die Kopfzeile.
     */
    public function csv(): string
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new RuntimeException('Konnte temporären Stream für CSV-Vorlage nicht öffnen.');
        }

        fwrite($stream, "\u{FEFF}");
        fwrite($stream, '# format_version='.$this->documentation->formatVersion()."\n");
        fputcsv($stream, self::COLUMNS, ',', '"', '\\');

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? '' : $csv;
    }

    public function xlsx(): string
    {
        $spreadsheet = new Spreadsheet;

        $importSheet = $spreadsheet->getActiveSheet();
        $importSheet->setTitle('Import');
        $importSheet->fromArray([self::COLUMNS], null, 'A1');
        foreach (range('A', $this->lastColumnLetter()) as $column) {
            $importSheet->getColumnDimension($column)->setAutoSize(true);
        }

        $infoSheet = $spreadsheet->createSheet();
        $infoSheet->setTitle('Hinweise');
        $values = $this->documentation->currentReferenceValues();
        $rows = [
            ['Formatversion', (string) $this->documentation->formatVersion()],
            [],
            ['Aktuelle Phasen (genau ein Wert je Zeile in der Spalte "phase")'],
            ...array_map(static fn (string $name): array => [$name], $values['phases']),
            [],
            ['Aktuelle Sozialformen (mit Semikolon trennen, falls mehrere)'],
            ...array_map(static fn (string $name): array => [$name], $values['socialForms']),
            [],
            ['Aktuelle Workshop-Reihen (unbekannte werden nach Bestätigung neu angelegt)'],
            ...array_map(static fn (string $name): array => [$name], $values['workshopSeries']),
            [],
            ['Erlaubte Werte für "durchfuehrungsort"'],
            ['drinnen'],
            ['draußen'],
            ['beides'],
        ];
        $infoSheet->fromArray($rows, null, 'A1');
        $infoSheet->getColumnDimension('A')->setAutoSize(true);

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);

        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }

    private function lastColumnLetter(): string
    {
        return Coordinate::stringFromColumnIndex(count(self::COLUMNS));
    }
}
