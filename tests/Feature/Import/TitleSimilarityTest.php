<?php

namespace Tests\Feature\Import;

use App\Modules\Import\Services\TitleSimilarityService;
use Tests\TestCase;

/**
 * F-08 Fehlertoleranter Titelvergleich (M07-A05, IMPORT_CONTRACT.md
 * "Validierung", DECISIONS.md 2026-12-13 "M07 (Import, O14)"):
 * dokumentiert den gewaehlten Schwellenwert (0,85) anhand konkreter
 * Testdaten - exakte, normalisiert identische und aehnlich geschriebene
 * sowie eindeutig unterschiedliche Titel.
 */
class TitleSimilarityTest extends TestCase
{
    private TitleSimilarityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new TitleSimilarityService;
    }

    public function test_exact_match_is_identical(): void
    {
        $this->assertSame(
            TitleSimilarityService::IDENTICAL,
            $this->service->classify('Blitzlichtrunde', 'Blitzlichtrunde')
        );
    }

    public function test_only_case_and_whitespace_differences_are_identical(): void
    {
        $this->assertSame(
            TitleSimilarityService::IDENTICAL,
            $this->service->classify('  Blitzlichtrunde  ', 'blitzlichtrunde')
        );
        $this->assertSame(
            TitleSimilarityService::IDENTICAL,
            $this->service->classify('Kennenlern   Bingo', 'kennenlern bingo')
        );
    }

    public function test_similarly_spelled_titles_are_similar(): void
    {
        $this->assertSame(
            TitleSimilarityService::SIMILAR,
            $this->service->classify('Blitzlichtrunde', 'Blitzlicht-Runde')
        );
    }

    public function test_clearly_different_titles_are_different(): void
    {
        $this->assertSame(
            TitleSimilarityService::DIFFERENT,
            $this->service->classify('Kennenlern-Bingo', 'Montagsplanung')
        );
    }

    public function test_empty_title_is_never_a_match(): void
    {
        $this->assertSame(TitleSimilarityService::DIFFERENT, $this->service->classify('', 'Blitzlichtrunde'));
        $this->assertSame(TitleSimilarityService::DIFFERENT, $this->service->classify('Blitzlichtrunde', ''));
    }

    public function test_threshold_boundary_just_above_and_below(): void
    {
        // "Teamtag" (7 Zeichen) vs. "Teamtagx" (8 Zeichen, ein eingefuegtes
        // Zeichen): Distanz 1, Aehnlichkeit 1 - 1/8 = 0,875 >= 0,85 => similar.
        $this->assertSame(TitleSimilarityService::SIMILAR, $this->service->classify('Teamtag', 'Teamtagx'));

        // "Teamtag" vs. "Teamtxyz": Levenshtein-Distanz 3 (2 Ersetzungen,
        // 1 Einfuegung), Aehnlichkeit 1 - 3/8 = 0,625 < 0,85 => different.
        $this->assertSame(TitleSimilarityService::DIFFERENT, $this->service->classify('Teamtag', 'Teamtxyz'));
    }
}
