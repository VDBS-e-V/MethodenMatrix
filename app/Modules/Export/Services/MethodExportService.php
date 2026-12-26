<?php

namespace App\Modules\Export\Services;

use App\Modules\Import\Services\ImportTemplateService;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Support\MethodLabels;
use App\Modules\Search\Services\MethodSearchService;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * F-11 Export, Baustein 1 (M09, EXPORT_CONTRACT.md Abschnitt 1):
 * Excel-/CSV-Export der aktuell sichtbaren/gefilterten Methodenliste.
 * Nutzt bewusst dieselbe Filter-/Sichtbarkeitslogik wie die Suche
 * ({@see MethodSearchService::filteredQuery()}) statt einer eigenen
 * Query, damit Export und Suchergebnis nie auseinanderlaufen können -
 * siehe EXPORT_CONTRACT.md: "gleiche Filterlogik wie Suche".
 *
 * Spaltenschema identisch zu {@see ImportTemplateService::COLUMNS}
 * (Rückimport-Fähigkeit, EXPORT_CONTRACT.md), ergänzt um die beiden
 * reinen Exportspalten `status`/`zuletzt_geaendert`, die beim Reimport
 * ignoriert werden (siehe IMPORT_CONTRACT.md Schema - unbekannte Spalten
 * werden dort schon heute von ImportParsingService übersprungen).
 */
final class MethodExportService
{
    /** @var list<string> */
    public const EXPORT_ONLY_COLUMNS = ['status', 'zuletzt_geaendert'];

    public function __construct(private readonly MethodSearchService $search) {}

    /**
     * @param  array{
     *     query?: ?string,
     *     phaseIds?: list<int>,
     *     socialFormIds?: list<int>,
     *     workshopSeriesIds?: list<int>,
     *     durationBudget?: ?int,
     *     groupSize?: ?int,
     *     sort?: ?string,
     * }  $filters
     */
    public function rows(array $filters): Collection
    {
        return $this->search->filteredQuery($filters)->get()->map(fn (MethodVersion $version) => [
            'titel' => $version->title,
            'material' => $version->material_html,
            'durchfuehrung' => $version->durchfuehrung_html,
            'dauer_min' => $version->duration_min_minutes,
            'dauer_max' => $version->duration_max_minutes,
            'gruppengroesse_min' => $version->group_size_min,
            'gruppengroesse_max' => $version->group_size_no_max ? null : $version->group_size_max,
            'gruppengroesse_unbegrenzt' => $version->group_size_no_max ? 'ja' : 'nein',
            'sozialformen' => $version->socialForms->pluck('name')->implode(';'),
            'phase' => $version->phase?->name,
            'workshop_reihen' => $version->method->workshopSeries->pluck('name')->implode(';'),
            'kurzbeschreibung' => $version->short_description,
            'methodentyp' => $version->methodType?->name,
            'durchfuehrungsort' => MethodLabels::locationImportValue($version),
            'schlagwoerter' => $version->tags->pluck('name')->implode(';'),
            'material_nicht_erforderlich' => $version->material_not_required ? 'ja' : 'nein',
            // Nur im Export (EXPORT_CONTRACT.md Abschnitt 1): filteredQuery()
            // liefert ausschliesslich veroeffentlichte Staende (gleiche
            // Sichtbarkeit wie Suche/Methodenuebersicht), daher hier immer
            // "Veroeffentlicht" - das Feld macht die Tabelle dennoch
            // selbsterklaerend und ist zukunftsoffen, falls Export spaeter
            // auch Entwuerfe umfassen sollte.
            'status' => 'Veröffentlicht',
            'zuletzt_geaendert' => $version->updated_at?->toIso8601String(),
        ]);
    }

    /** @return list<string> */
    public function columns(): array
    {
        return [...ImportTemplateService::COLUMNS, ...self::EXPORT_ONLY_COLUMNS];
    }

    /**
     * CSV: UTF-8 mit BOM, Komma als Feldtrennzeichen - identisch zur
     * Konvention aus IMPORT_CONTRACT.md/ImportTemplateService, damit eine
     * exportierte Datei ohne Anpassung wieder importierbar ist.
     *
     * @param  array<string, mixed>  $filters
     */
    public function csv(array $filters): string
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new RuntimeException('Konnte temporären Stream für CSV-Export nicht öffnen.');
        }

        fwrite($stream, "\u{FEFF}");
        fputcsv($stream, $this->columns(), ',', '"', '\\');

        foreach ($this->rows($filters) as $row) {
            fputcsv($stream, array_values($row), ',', '"', '\\');
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv === false ? '' : $csv;
    }

    /** @param  array<string, mixed>  $filters */
    public function xlsx(array $filters): string
    {
        $columns = $this->columns();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Export');
        $sheet->fromArray([$columns], null, 'A1');

        $rowIndex = 2;

        foreach ($this->rows($filters) as $row) {
            $sheet->fromArray([array_values($row)], null, "A{$rowIndex}");
            $rowIndex++;
        }

        foreach (range('A', Coordinate::stringFromColumnIndex(count($columns))) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        ob_start();
        $writer->save('php://output');

        return (string) ob_get_clean();
    }
}
