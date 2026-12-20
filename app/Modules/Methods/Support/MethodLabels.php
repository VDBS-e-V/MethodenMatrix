<?php

namespace App\Modules\Methods\Support;

use App\Modules\Methods\Models\MethodVersion;

/**
 * Menschlich lesbare Dauer-/Gruppengrößenangaben für einen Methodenstand.
 * Ursprünglich nur in `MethodPdfService` (F-06), seit F-11/M09
 * (Word-Export) gemeinsam mit `MethodWordService` genutzt - in einen
 * eigenen Helfer ausgelagert statt dupliziert.
 */
final class MethodLabels
{
    public static function duration(MethodVersion $version): string
    {
        if ($version->duration_min_minutes === null) {
            return '–';
        }

        if ($version->duration_min_minutes === $version->duration_max_minutes) {
            return "{$version->duration_min_minutes} Minuten";
        }

        return "{$version->duration_min_minutes}–{$version->duration_max_minutes} Minuten";
    }

    public static function groupSize(MethodVersion $version): string
    {
        if ($version->group_size_min === null) {
            return '–';
        }

        if ($version->group_size_no_max) {
            return "ab {$version->group_size_min} Personen";
        }

        return "{$version->group_size_min}–{$version->group_size_max} Personen";
    }

    /** M10 (docs/DECISIONS.md 2026-12-21): optionales Feld, daher '–' ohne Angabe. */
    public static function location(MethodVersion $version): string
    {
        return match ($version->location) {
            'indoor' => 'Drinnen',
            'outdoor' => 'Draußen',
            'both' => 'Beides',
            default => '–',
        };
    }

    /**
     * Wie {@see location()}, aber als rückimportierbarer Rohwert für den
     * Excel-/CSV-Export (`durchfuehrungsort`-Spalte, IMPORT_CONTRACT.md) -
     * leer statt "–", kleingeschrieben statt der Anzeige-Großschreibung,
     * damit ein Export ohne Anpassung wieder importierbar ist
     * (ImportRowValidator::resolveLocation()).
     */
    public static function locationImportValue(MethodVersion $version): string
    {
        return match ($version->location) {
            'indoor' => 'drinnen',
            'outdoor' => 'draußen',
            'both' => 'beides',
            default => '',
        };
    }
}
