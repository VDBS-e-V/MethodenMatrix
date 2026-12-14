<?php

namespace App\Modules\Import\Services;

/**
 * F-08 Fehlertoleranter Titelvergleich (M07-A05, IMPORT_CONTRACT.md
 * "Validierung", DECISIONS.md 2026-12-13 "M07 (Import, O14)"):
 * Normalisierung (Kleinschreibung, Trimmen, Mehrfach-Leerzeichen
 * zusammengefasst), danach drei Stufen - normalisiert identisch =>
 * "identical"; normalisierte Levenshtein-Aehnlichkeit
 * `1 - levenshtein(a,b)/max(strlen(a),strlen(b))` >= 0,85 und nicht
 * bereits identisch => "similar"; darunter => "different" (keine
 * Warnung). Schwellenwert anhand von Testdaten gewaehlt, siehe
 * tests/Feature/Import/TitleSimilarityTest.php.
 */
final class TitleSimilarityService
{
    public const THRESHOLD = 0.85;

    public const IDENTICAL = 'identical';

    public const SIMILAR = 'similar';

    public const DIFFERENT = 'different';

    public function classify(string $a, string $b): string
    {
        $normalizedA = $this->normalize($a);
        $normalizedB = $this->normalize($b);

        if ($normalizedA === '' || $normalizedB === '') {
            return self::DIFFERENT;
        }

        if ($normalizedA === $normalizedB) {
            return self::IDENTICAL;
        }

        if ($this->similarity($normalizedA, $normalizedB) >= self::THRESHOLD) {
            return self::SIMILAR;
        }

        return self::DIFFERENT;
    }

    public function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function similarity(string $normalizedA, string $normalizedB): float
    {
        $maxLength = max(mb_strlen($normalizedA), mb_strlen($normalizedB));

        if ($maxLength === 0) {
            return 1.0;
        }

        // levenshtein() arbeitet byteweise; fuer Umlaute/Sonderzeichen in
        // Titeln ausreichend praezise fuer eine reine Warnschwelle (keine
        // harte Blockade), Alternative (mb-sichere Implementierung) waere
        // deutlich aufwendiger ohne spuerbaren Praezisionsgewinn fuer
        // diesen Zweck.
        $distance = levenshtein($normalizedA, $normalizedB);

        return 1 - ($distance / $maxLength);
    }
}
