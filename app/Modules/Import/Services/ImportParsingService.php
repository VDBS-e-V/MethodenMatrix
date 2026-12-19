<?php

namespace App\Modules\Import\Services;

use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;

/**
 * F-08 Rohzeilen-Einlesen (M07, IMPORT_CONTRACT.md "Technische Umsetzung").
 * Liefert ausschliesslich rohe, noch unvalidierte Zeilen als assoziative
 * Arrays (Spaltenname => Rohwert als String) - jede fachliche Pruefung
 * (Typen, Referenzdaten, Duplikate) erfolgt separat in
 * {@see ImportRowValidator}/{@see DuplicateDetectionService}, damit diese
 * Klasse allein fuer das Dateiformat zustaendig bleibt.
 *
 * CSV: UTF-8 mit BOM, Komma-Feldtrennzeichen, erste Zeile ist die
 * auskommentierte Formatversion ("# format_version=..."), wird beim
 * Einlesen uebersprungen (IMPORT_CONTRACT.md). XLSX: erstes Tabellenblatt
 * ("Import", siehe ImportTemplateService) - das zweite Blatt "Hinweise"
 * ist reine Ausfuellhilfe und wird nicht eingelesen.
 */
final class ImportParsingService
{
    /**
     * @return list<array{row: int, raw: array<string, string>}>
     *
     * @throws RuntimeException wenn die Datei nicht lesbar ist oder keine
     *                          erkennbare Kopfzeile besitzt.
     */
    public function parse(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        return match ($extension) {
            'csv' => $this->parseCsv($file->getRealPath()),
            'xlsx' => $this->parseXlsx($file->getRealPath()),
            default => throw new RuntimeException('Nicht unterstuetztes Dateiformat - nur .csv oder .xlsx.'),
        };
    }

    /** @return list<array{row: int, raw: array<string, string>}> */
    private function parseCsv(string|false $path): array
    {
        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('Hochgeladene Datei konnte nicht gelesen werden.');
        }

        $stream = fopen($path, 'r');

        if ($stream === false) {
            throw new RuntimeException('Hochgeladene Datei konnte nicht geoeffnet werden.');
        }

        try {
            $header = null;
            $rows = [];
            $rowNumber = 1; // Zeile 1 = Formatversion-Kommentar (ueberspringen), Zeile 2 = Kopfzeile.

            while (($fields = fgetcsv($stream, 0, ',', '"', '\\')) !== false) {
                $rowNumber++;

                if ($fields === [null]) {
                    continue;
                }

                // Formatversions-Kommentarzeile ("# format_version=1" oder
                // UTF-8-BOM davor) ueberspringen - erkennbar daran, dass das
                // erste Feld (nach BOM-Bereinigung) mit "#" beginnt.
                $firstField = ltrim((string) ($fields[0] ?? ''), "\u{FEFF}");
                if (str_starts_with($firstField, '#')) {
                    continue;
                }

                if ($header === null) {
                    $header = array_map(
                        static fn (?string $value): string => trim(ltrim((string) $value, "\u{FEFF}")),
                        $fields
                    );
                    $this->assertHeaderMatchesTemplate($header);

                    continue;
                }

                $rows[] = ['row' => $rowNumber, 'raw' => $this->combineRow($header, $fields)];
            }

            if ($header === null) {
                throw new RuntimeException('Keine Kopfzeile in der CSV-Datei gefunden.');
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    /** @return list<array{row: int, raw: array<string, string>}> */
    private function parseXlsx(string|false $path): array
    {
        if ($path === false || ! is_readable($path)) {
            throw new RuntimeException('Hochgeladene Datei konnte nicht gelesen werden.');
        }

        try {
            $spreadsheet = IOFactory::load($path);
        } catch (Throwable $e) {
            // phpspreadsheet wirft je nach Defekt unterschiedliche Exception-
            // Typen (ungueltiges ZIP, fehlendes Arbeitsblatt, …) - fuer die
            // anfragende Person zaehlt nur, dass die Datei nicht als Excel-
            // Datei lesbar war, nicht die konkrete Ursache.
            throw new RuntimeException(
                'Datei konnte nicht als Excel-Datei (.xlsx) gelesen werden - ist sie beschädigt oder kein echtes .xlsx?'
            );
        }

        $sheet = $spreadsheet->getSheetByName('Import') ?? $spreadsheet->getSheet(0);
        $data = $sheet->toArray(null, true, true, false);

        if ($data === [] || ! isset($data[0])) {
            throw new RuntimeException('Keine Kopfzeile im Tabellenblatt gefunden.');
        }

        $header = array_map(
            static fn (mixed $value): string => trim((string) $value),
            array_shift($data)
        );
        $this->assertHeaderMatchesTemplate($header);

        $rows = [];
        $rowNumber = 1;

        foreach ($data as $fields) {
            $rowNumber++;

            // Leere Zeilen (z.B. nachlaufende, ungenutzte Zeilen am
            // Tabellenende) ueberspringen statt als leeren Entwurf zu
            // werten.
            if ($this->isBlankRow($fields)) {
                continue;
            }

            $fields = array_map(
                static fn (mixed $value): string => trim((string) ($value ?? '')),
                $fields
            );

            $rows[] = ['row' => $rowNumber, 'raw' => $this->combineRow($header, $fields)];
        }

        return $rows;
    }

    /**
     * @param  list<string>  $header
     * @param  list<string|null>  $fields
     * @return array<string, string>
     */
    private function combineRow(array $header, array $fields): array
    {
        $raw = [];

        foreach ($header as $index => $column) {
            if ($column === '') {
                continue;
            }

            $raw[$column] = trim((string) ($fields[$index] ?? ''));
        }

        return $raw;
    }

    /**
     * Fängt den häufigsten, nicht fachlichen Bedienfehler früh und mit
     * einer einzigen, klaren Meldung ab: eine Datei, deren Kopfzeile
     * keine einzige erwartete Spalte enthält (z. B. eine fachfremde
     * Tabelle statt der ausgefüllten Vorlage). Ohne diese Prüfung würde
     * stattdessen jede einzelne Zeile mit mehreren "Pflichtfeld
     * fehlt"-Fehlern in der Vorschau erscheinen, ohne dass die eigentliche
     * Ursache (falsche Datei) erkennbar wird - ändert nichts am Schema
     * selbst, nur an der Fehlerdarstellung (M09 Baustein 5,
     * IMPORT_CONTRACT.md bleibt unverändert).
     *
     * @param  list<string>  $header
     */
    private function assertHeaderMatchesTemplate(array $header): void
    {
        $normalizedHeader = array_map(static fn (string $column): string => trim($column), $header);

        if (array_intersect(ImportTemplateService::COLUMNS, $normalizedHeader) !== []) {
            return;
        }

        throw new RuntimeException(
            'Kopfzeile stimmt mit keiner erwarteten Spalte der Importvorlage überein. '
            .'Erwartete Spalten: '.implode(', ', ImportTemplateService::COLUMNS).'. '
            .'Bitte die aktuelle Vorlage verwenden.'
        );
    }

    /** @param  list<mixed>  $fields */
    private function isBlankRow(array $fields): bool
    {
        foreach ($fields as $value) {
            if (trim((string) ($value ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }
}
