<?php

namespace App\Modules\Import\Services;

use App\Modules\Import\Models\ImportBatchLog;
use App\Modules\Methods\Models\Tag;
use App\Modules\Methods\Services\MethodLifecycleService;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Modules\ReferenceData\Services\WorkshopSeriesService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * F-08 Orchestrierung des Imports (M07, IMPORT_CONTRACT.md). Ein
 * hochgeladener Stapel ("Batch") existiert ausschliesslich zwischen
 * Hochladen und Bestaetigen/Verwerfen - kein dauerhaftes Datenmodell,
 * sondern ein zeitlich begrenzter Cache-Eintrag (2 Stunden TTL, Laravels
 * Standard-"file"-Cache-Treiber, kein Zusatz-Worker, siehe
 * docs/DECISIONS.md). Ein Batch gehoert ausschliesslich der
 * hochladenden Person (analog zum Fremdentwurfsschutz aus M03) - eine
 * andere Verwaltungsrolle sieht ihn nicht, selbst wenn sie die Batch-ID
 * erraet.
 *
 * Zeilen werden per Index (Position im Array, nicht die urspruengliche
 * Tabellenzeilennummer) referenziert, da diese stabil bleibt, auch wenn
 * zwei Rohzeilen zufaellig dieselbe Tabellenzeilennummer trügen (kann bei
 * XLSX mit uebersprungenen Leerzeilen nicht vorkommen, ist aber dennoch
 * die robustere Wahl).
 */
final class ImportBatchService
{
    private const CACHE_PREFIX = 'import:batch:';

    private const TTL_MINUTES = 120;

    public const DECISION_IMPORT_ANYWAY = 'import_anyway';

    public const DECISION_SKIP = 'skip';

    /**
     * Operative Obergrenze (M09 Baustein 5), keine Vertragsänderung: ein
     * Batch lebt ausschließlich als Cache-Eintrag (siehe Klassendoc) - ohne
     * Obergrenze könnte eine sehr große Datei einen unverhältnismäßig
     * großen Cache-Eintrag erzeugen und die Vorschauseite unbedienbar
     * machen. 500 Zeilen sind für den bisherigen Nutzungsumfang (einzelne
     * Methodenbestände, keine Massendatenmigration) großzügig bemessen.
     */
    private const MAX_ROWS = 500;

    public function __construct(
        private readonly ImportParsingService $parsing,
        private readonly ImportRowValidator $rowValidator,
        private readonly DuplicateDetectionService $duplicates,
        private readonly MethodLifecycleService $lifecycle,
        private readonly WorkshopSeriesService $workshopSeriesService,
    ) {}

    public function createFromUpload(UploadedFile $file, string $ownerSub): string
    {
        $rawRows = $this->parsing->parse($file);

        if ($rawRows === []) {
            throw new RuntimeException(
                'Die Datei enthält keine Datenzeilen (nur eine Kopfzeile oder komplett leer).'
            );
        }

        if (count($rawRows) > self::MAX_ROWS) {
            throw new RuntimeException(
                'Die Datei enthält '.count($rawRows).' Zeilen, maximal '.self::MAX_ROWS.' Zeilen je Import sind '
                .'unterstützt. Bitte in mehrere kleinere Dateien aufteilen.'
            );
        }

        $rows = [];
        foreach ($rawRows as $rawRow) {
            $validated = $this->rowValidator->validate($rawRow['raw']);
            $rows[] = $this->freshRow($rawRow['row'], $rawRow['raw'], $validated['fields'], $validated['errors']);
        }

        $this->recomputeDuplicates($rows);

        $batchId = (string) Str::uuid();
        $this->store($batchId, $ownerSub, $rows, $file->getClientOriginalName());

        return $batchId;
    }

    /** @return array{owner: string, createdAt: string, rows: list<array<string, mixed>>, originalFilename?: string|null}|null */
    public function find(string $batchId, string $ownerSub): ?array
    {
        /** @var array{owner: string, createdAt: string, rows: list<array<string, mixed>>, originalFilename?: string|null}|null $batch */
        $batch = Cache::get($this->cacheKey($batchId));

        if ($batch === null || $batch['owner'] !== $ownerSub) {
            return null;
        }

        return $batch;
    }

    /**
     * @param  array<string, string>  $corrections
     * @return array{owner: string, createdAt: string, rows: list<array<string, mixed>>, originalFilename?: string|null}|null
     */
    public function updateRow(string $batchId, string $ownerSub, int $rowIndex, array $corrections): ?array
    {
        $batch = $this->find($batchId, $ownerSub);

        if ($batch === null || ! isset($batch['rows'][$rowIndex])) {
            return null;
        }

        $raw = array_merge(
            $batch['rows'][$rowIndex]['raw'],
            array_map('strval', array_intersect_key($corrections, array_flip(ImportTemplateService::COLUMNS)))
        );
        $validated = $this->rowValidator->validate($raw);

        // Nach jeder Korrektur ist eine zuvor getroffene Duplikat-
        // Entscheidung hinfaellig - erneute, bewusste Entscheidung noetig
        // (IMPORT_CONTRACT.md "erneute Validierung vor Bestaetigung").
        $batch['rows'][$rowIndex] = $this->freshRow($batch['rows'][$rowIndex]['row'], $raw, $validated['fields'], $validated['errors']);

        $this->recomputeDuplicates($batch['rows']);
        $this->store($batchId, $ownerSub, $batch['rows'], $batch['originalFilename'] ?? null);

        return $this->find($batchId, $ownerSub);
    }

    /** @return array{owner: string, createdAt: string, rows: list<array<string, mixed>>, originalFilename?: string|null}|null */
    public function decideRow(string $batchId, string $ownerSub, int $rowIndex, string $decision): ?array
    {
        if (! in_array($decision, [self::DECISION_IMPORT_ANYWAY, self::DECISION_SKIP], true)) {
            throw new InvalidArgumentException('Ungültige Duplikatentscheidung.');
        }

        $batch = $this->find($batchId, $ownerSub);

        if ($batch === null || ! isset($batch['rows'][$rowIndex])) {
            return null;
        }

        $batch['rows'][$rowIndex]['decision'] = $decision;
        $this->store($batchId, $ownerSub, $batch['rows'], $batch['originalFilename'] ?? null);

        return $this->find($batchId, $ownerSub);
    }

    public function discard(string $batchId, string $ownerSub): void
    {
        if ($this->find($batchId, $ownerSub) !== null) {
            Cache::forget($this->cacheKey($batchId));
        }
    }

    /**
     * Fuehrt den Import aus: nur Zeilen ohne verbleibende Fehler und ohne
     * offene Duplikatentscheidung werden als neue Entwuerfe angelegt
     * (zeilenweiser Teilimport, IMPORT_CONTRACT.md). Referenzdaten werden
     * unmittelbar vor der Ausfuehrung ein letztes Mal frisch validiert,
     * falls sich Phasen/Sozialformen seit dem Hochladen geaendert haben.
     * Jede Zeile wird in einer eigenen Transaktion angelegt, damit ein
     * Fehler bei einer Zeile nicht bereits erfolgreich importierte Zeilen
     * zurueckrollt.
     *
     * @return array{created: int, skipped: list<array{row: int, title: ?string, reason: string}>, createdWorkshopSeries: list<string>}|null
     */
    public function confirm(string $batchId, string $ownerSub): ?array
    {
        $batch = $this->find($batchId, $ownerSub);

        if ($batch === null) {
            return null;
        }

        $rows = $batch['rows'];
        foreach ($rows as &$row) {
            $validated = $this->rowValidator->validate($row['raw']);
            $row['fields'] = $validated['fields'];
            $row['errors'] = $validated['errors'];
        }
        unset($row);
        $this->recomputeDuplicates($rows);

        $created = 0;
        $skipped = [];
        $seriesCache = [];
        $createdWorkshopSeries = [];
        // M10 (docs/DECISIONS.md 2026-12-21): Tags werden - anders als
        // Workshop-Reihen - ohne eigene Verwaltung/Cache direkt von
        // TagService::resolveOrCreateMany() je Zeile aufgeloest; die
        // tatsaechlich neu angelegte Anzahl wird daher einfacher ueber
        // die Differenz des Gesamtbestands vor/nach dem Lauf ermittelt,
        // statt TagService um eine eigene Tracking-Rueckgabe zu
        // erweitern (die auch vom manuellen Bearbeiten-Formular genutzt
        // wird, wo diese Zahl nicht gebraucht wird).
        $tagsCountBefore = Tag::query()->count();

        foreach ($rows as $row) {
            $skipReason = $this->skipReason($row);

            if ($skipReason !== null) {
                $skipped[] = ['row' => $row['row'], 'title' => $row['fields']['title'] ?? null, 'reason' => $skipReason];

                continue;
            }

            DB::transaction(function () use ($row, $ownerSub, &$seriesCache, &$createdWorkshopSeries) {
                $method = $this->lifecycle->createWithDraft($ownerSub);
                $this->lifecycle->saveDraft(
                    $method->draft,
                    $row['fields'],
                    $row['fields']['social_form_ids'],
                    $ownerSub,
                    $row['fields']['tag_names'],
                );

                foreach ($row['fields']['workshop_series_names'] as $name) {
                    $series = $this->resolveOrCreateWorkshopSeries($name, $seriesCache, $createdWorkshopSeries);
                    $this->workshopSeriesService->attachMethod($series, $method);
                }
            });

            $created++;
        }

        $createdTagsCount = Tag::query()->count() - $tagsCountBefore;
        $createdWorkshopSeriesNames = array_values(array_unique($createdWorkshopSeries));

        ImportBatchLog::query()->create([
            'imported_by' => $ownerSub,
            'original_filename' => $batch['originalFilename'] ?? null,
            'total_rows' => count($rows),
            'imported_count' => $created,
            'skipped_count' => count($skipped),
            'created_workshop_series_count' => count($createdWorkshopSeriesNames),
            'created_tags_count' => $createdTagsCount,
        ]);

        $this->discard($batchId, $ownerSub);

        return [
            'created' => $created,
            'skipped' => $skipped,
            'createdWorkshopSeries' => $createdWorkshopSeriesNames,
        ];
    }

    /** @return array<string, mixed> */
    private function freshRow(int $rowNumber, array $raw, array $fields, array $errors): array
    {
        return [
            'row' => $rowNumber,
            'raw' => $raw,
            'fields' => $fields,
            'errors' => $errors,
            'duplicate' => null,
            'decision' => null,
        ];
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function recomputeDuplicates(array &$rows): void
    {
        $titles = [];
        foreach ($rows as $index => $row) {
            $titles[$index] = $row['fields']['title'] ?? null;
        }

        foreach ($rows as $index => &$row) {
            $otherTitles = [];
            foreach ($titles as $otherIndex => $otherTitle) {
                if ($otherIndex !== $index && $otherTitle !== null) {
                    $otherTitles[] = $otherTitle;
                }
            }

            $row['duplicate'] = $this->duplicates->detect($row['fields']['title'] ?? null, $otherTitles);
        }
        unset($row);
    }

    /** @param  array<string, mixed>  $row */
    private function skipReason(array $row): ?string
    {
        if ($row['errors'] !== []) {
            return 'Nicht behobene Fehler: '.implode('; ', array_values($row['errors'])).'.';
        }

        if ($row['duplicate'] !== null && $row['decision'] !== self::DECISION_IMPORT_ANYWAY) {
            return $row['decision'] === self::DECISION_SKIP
                ? 'Bewusst übersprungen (Duplikatwarnung).'
                : 'Duplikatwarnung - Entscheidung noch ausstehend.';
        }

        return null;
    }

    /**
     * @param  array<string, WorkshopSeries>  $cache
     * @param  list<string>  $createdNames
     */
    private function resolveOrCreateWorkshopSeries(string $name, array &$cache, array &$createdNames): WorkshopSeries
    {
        $key = mb_strtolower(trim($name));

        if (isset($cache[$key])) {
            return $cache[$key];
        }

        // "LIKE" statt LOWER()-Vergleich (siehe ImportRowValidator::resolvePhase()
        // fuer die Begruendung).
        $existing = WorkshopSeries::query()->where('name', 'LIKE', trim($name))->first();

        if ($existing !== null) {
            $cache[$key] = $existing;

            return $existing;
        }

        $series = $this->workshopSeriesService->create($name, null);
        $cache[$key] = $series;
        $createdNames[] = $series->name;

        return $series;
    }

    /** @param  list<array<string, mixed>>  $rows */
    private function store(string $batchId, string $ownerSub, array $rows, ?string $originalFilename = null): void
    {
        Cache::put($this->cacheKey($batchId), [
            'owner' => $ownerSub,
            'createdAt' => now()->toIso8601String(),
            'rows' => $rows,
            'originalFilename' => $originalFilename,
        ], now()->addMinutes(self::TTL_MINUTES));
    }

    private function cacheKey(string $batchId): string
    {
        return self::CACHE_PREFIX.$batchId;
    }
}
