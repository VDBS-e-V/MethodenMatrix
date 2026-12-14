<?php

namespace App\Modules\Import\Services;

use App\Modules\Methods\Models\MethodVersion;

/**
 * F-08 Duplikaterkennung (M07-A05, IMPORT_CONTRACT.md "Validierung"):
 * vergleicht Titel gegen den Bestand und innerhalb derselben Importdatei.
 * Die Warnung nennt ausschliesslich den kollidierenden Titel, nie
 * Eigentuemer/-in oder Status (Schutz fremder Entwuerfe, identisch fuer
 * eigene wie fremde Entwuerfe) - diese Klasse liefert daher bewusst
 * ausschliesslich den Titeltext zurueck, nie die zugehoerige
 * Methoden-/Stand-ID.
 *
 * Verglichen wird gegen `draft`- und `published`-Staende - **nicht** gegen
 * `historical`, da ein historischer Stand stets durch einen neueren,
 * bereits erfassten `published`-Stand derselben Methode abgeloest wurde
 * und ein zusaetzlicher Treffer dort nur eine Dublette der ohnehin schon
 * gefundenen Kollision waere (kleine Entscheidung, siehe docs/DECISIONS.md).
 */
final class DuplicateDetectionService
{
    public function __construct(private readonly TitleSimilarityService $similarity) {}

    /**
     * @param  list<string>  $otherTitlesInFile  Titel der uebrigen Zeilen derselben Importdatei (ohne die eigene Zeile).
     * @return array{classification: string, matchedTitle: string, source: string}|null
     */
    public function detect(?string $title, array $otherTitlesInFile): ?array
    {
        if ($title === null || trim($title) === '') {
            return null;
        }

        $bestandsTitel = MethodVersion::query()
            ->whereIn('status', [MethodVersion::STATUS_DRAFT, MethodVersion::STATUS_PUBLISHED])
            ->whereNotNull('title')
            ->pluck('title')
            ->all();

        $best = null;

        foreach ($bestandsTitel as $candidate) {
            $best = $this->consider($best, $title, $candidate, 'bestand');
        }

        foreach ($otherTitlesInFile as $candidate) {
            $best = $this->consider($best, $title, $candidate, 'datei');
        }

        return $best;
    }

    /**
     * @param  array{classification: string, matchedTitle: string, source: string}|null  $current
     * @return array{classification: string, matchedTitle: string, source: string}|null
     */
    private function consider(?array $current, string $title, string $candidate, string $source): ?array
    {
        $classification = $this->similarity->classify($title, $candidate);

        if ($classification === TitleSimilarityService::DIFFERENT) {
            return $current;
        }

        // "identical" wiegt schwerer als "similar"; bei gleichem Gewicht
        // gewinnt der zuerst gefundene Treffer (Bestand vor Datei).
        if ($current !== null && $current['classification'] === TitleSimilarityService::IDENTICAL) {
            return $current;
        }

        return ['classification' => $classification, 'matchedTitle' => $candidate, 'source' => $source];
    }
}
