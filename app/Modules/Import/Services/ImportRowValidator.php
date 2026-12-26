<?php

namespace App\Modules\Import\Services;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Services\HtmlSanitizerService;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;

/**
 * F-08 Zeilenvalidierung (M07, IMPORT_CONTRACT.md "Validierung"):
 * normalisiert eine Rohzeile ({@see ImportParsingService}) in strukturierte
 * Felder und sammelt Feldfehler. "Unvollstaendige Angaben als Entwurf
 * zulaessig, ungueltige Datentypen und unbekannte Phasen/Sozialformen als
 * Fehler markieren" (IMPORT_CONTRACT.md) - ein leeres Feld ist daher nie
 * ein Fehler, ein nicht-leeres, aber unlesbares/unbekanntes Feld immer.
 * Unbekannte Workshop-Reihen sind explizit **kein** Fehler (werden nach
 * Bestaetigung automatisch angelegt), sondern landen in
 * `unknown_workshop_series`.
 */
final class ImportRowValidator
{
    public function __construct(private readonly HtmlSanitizerService $sanitizer) {}

    /**
     * @param  array<string, string>  $raw
     * @return array{fields: array<string, mixed>, errors: array<string, string>}
     */
    public function validate(array $raw): array
    {
        $errors = [];
        $fields = [];

        $fields['title'] = $this->nullableString($raw['titel'] ?? null);
        $fields['material_html'] = $this->sanitizer->sanitize($raw['material'] ?? null);
        $fields['durchfuehrung_html'] = $this->sanitizer->sanitize($raw['durchfuehrung'] ?? null);

        // Formatversion 3 (docs/DECISIONS.md 2026-12-26): "kein Material
        // erforderlich" wie im Editor - bei "ja" wird ein ggf. trotzdem
        // ausgefülltes "material"-Feld ignoriert statt einen Fehler zu
        // erzeugen, analog zu gruppengroesse_max bei
        // gruppengroesse_unbegrenzt.
        [$fields['material_not_required'], $materialNotRequiredError] = $this->parseYesNo($raw['material_nicht_erforderlich'] ?? null);
        $this->addIfPresent($errors, 'material_nicht_erforderlich', $materialNotRequiredError);

        if ($fields['material_not_required']) {
            $fields['material_html'] = null;
        }

        [$fields['duration_min_minutes'], $durationMinError] = $this->parsePositiveInteger($raw['dauer_min'] ?? null, 'Dauer (Minimum)');
        [$fields['duration_max_minutes'], $durationMaxError] = $this->parsePositiveInteger($raw['dauer_max'] ?? null, 'Dauer (Maximum)');
        $this->addIfPresent($errors, 'dauer_min', $durationMinError);
        $this->addIfPresent($errors, 'dauer_max', $durationMaxError);

        if ($durationMinError === null && $durationMaxError === null
            && $fields['duration_min_minutes'] !== null && $fields['duration_max_minutes'] !== null
            && $fields['duration_max_minutes'] < $fields['duration_min_minutes']) {
            $errors['dauer_max'] = 'Maximale Dauer muss mindestens der minimalen Dauer entsprechen.';
        }

        [$fields['group_size_no_max'], $groupSizeNoMaxError] = $this->parseYesNo($raw['gruppengroesse_unbegrenzt'] ?? null);
        $this->addIfPresent($errors, 'gruppengroesse_unbegrenzt', $groupSizeNoMaxError);

        [$fields['group_size_min'], $groupSizeMinError] = $this->parsePositiveInteger($raw['gruppengroesse_min'] ?? null, 'Gruppengröße (Minimum)');
        $this->addIfPresent($errors, 'gruppengroesse_min', $groupSizeMinError);

        if ($fields['group_size_no_max']) {
            $fields['group_size_max'] = null;
        } else {
            [$fields['group_size_max'], $groupSizeMaxError] = $this->parsePositiveInteger($raw['gruppengroesse_max'] ?? null, 'Gruppengröße (Maximum)');
            $this->addIfPresent($errors, 'gruppengroesse_max', $groupSizeMaxError);

            if ($groupSizeMinError === null && $groupSizeMaxError === null
                && $fields['group_size_min'] !== null && $fields['group_size_max'] !== null
                && $fields['group_size_max'] < $fields['group_size_min']) {
                $errors['gruppengroesse_max'] = 'Maximale Gruppengröße muss mindestens der minimalen Gruppengröße entsprechen.';
            }
        }

        [$fields['phase_id'], $fields['phase_name'], $phaseError] = $this->resolvePhase($raw['phase'] ?? null);
        $this->addIfPresent($errors, 'phase', $phaseError);

        [$fields['social_form_ids'], $fields['social_form_names'], $socialFormError] = $this->resolveSocialForms($raw['sozialformen'] ?? null);
        $this->addIfPresent($errors, 'sozialformen', $socialFormError);

        $fields['workshop_series_names'] = $this->splitMultiValue($raw['workshop_reihen'] ?? null);

        // M10 (docs/DECISIONS.md 2026-12-21): vier neue, optionale
        // Metadatenspalten (Formatversion 2).
        $fields['short_description'] = $this->nullableString($raw['kurzbeschreibung'] ?? null);

        if ($fields['short_description'] !== null && mb_strlen($fields['short_description']) > 300) {
            $errors['kurzbeschreibung'] = 'Kurzbeschreibung darf höchstens 300 Zeichen lang sein.';
        }

        [$fields['method_type_id'], $fields['method_type_name'], $methodTypeError] = $this->resolveMethodType($raw['methodentyp'] ?? null);
        $this->addIfPresent($errors, 'methodentyp', $methodTypeError);

        [$fields['location'], $locationError] = $this->resolveLocation($raw['durchfuehrungsort'] ?? null);
        $this->addIfPresent($errors, 'durchfuehrungsort', $locationError);

        $fields['tag_names'] = $this->splitMultiValue($raw['schlagwoerter'] ?? null);

        return ['fields' => $fields, 'errors' => $errors];
    }

    private function nullableString(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /** @return array{0: ?int, 1: ?string} */
    private function parsePositiveInteger(?string $value, string $label): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [null, null];
        }

        if (! ctype_digit($value) || (int) $value < 1) {
            return [null, "{$label}: \"{$value}\" ist keine gültige positive Ganzzahl."];
        }

        return [(int) $value, null];
    }

    /** @return array{0: bool, 1: ?string} */
    private function parseYesNo(?string $value): array
    {
        $value = mb_strtolower(trim((string) $value));

        return match ($value) {
            '', 'nein' => [false, null],
            'ja' => [true, null],
            default => [false, "\"{$value}\" ist weder \"ja\" noch \"nein\"."],
        };
    }

    /** @return array{0: ?int, 1: ?string, 2: ?string} */
    private function resolvePhase(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [null, null, null];
        }

        // "LIKE" statt LOWER()-Vergleich fuer Gross-/Kleinschreibungs-
        // Toleranz, konsistent mit app/Modules/Search/Services/
        // MethodSearchService.php - MySQLs Standardkollation und SQLites
        // LIKE sind beide bereits ASCII-gross-/kleinschreibungstolerant,
        // ohne sich auf datenbankspezifisches Unicode-Verhalten von
        // LOWER() zu verlassen.
        $phase = Phase::query()->where('name', 'LIKE', $value)->first();

        if ($phase === null) {
            return [null, null, "Unbekannte Phase \"{$value}\"."];
        }

        return [$phase->id, $phase->name, null];
    }

    /** @return array{0: ?int, 1: ?string, 2: ?string} */
    private function resolveMethodType(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [null, null, null];
        }

        // "LIKE" statt LOWER()-Vergleich (siehe resolvePhase()).
        $methodType = MethodType::query()->where('name', 'LIKE', $value)->first();

        if ($methodType === null) {
            return [null, null, "Unbekannter Methodentyp \"{$value}\"."];
        }

        return [$methodType->id, $methodType->name, null];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function resolveLocation(?string $value): array
    {
        $normalized = mb_strtolower(trim((string) $value));

        return match ($normalized) {
            '' => [null, null],
            'drinnen', 'indoor' => [MethodVersion::LOCATIONS[0], null],
            'draussen', 'draußen', 'outdoor' => [MethodVersion::LOCATIONS[1], null],
            'beides', 'both' => [MethodVersion::LOCATIONS[2], null],
            default => [null, "\"{$value}\" ist weder \"drinnen\", \"draußen\" noch \"beides\"."],
        };
    }

    /** @return array{0: list<int>, 1: list<string>, 2: ?string} */
    private function resolveSocialForms(?string $value): array
    {
        $names = $this->splitMultiValue($value);

        if ($names === []) {
            return [[], [], null];
        }

        $ids = [];
        $resolvedNames = [];
        $unknown = [];

        foreach ($names as $name) {
            $socialForm = SocialForm::query()->where('name', 'LIKE', $name)->first();

            if ($socialForm === null) {
                $unknown[] = $name;

                continue;
            }

            $ids[] = $socialForm->id;
            $resolvedNames[] = $socialForm->name;
        }

        $error = $unknown === [] ? null : 'Unbekannte Sozialform(en): '.implode(', ', $unknown).'.';

        return [$ids, $resolvedNames, $error];
    }

    /** @return list<string> */
    private function splitMultiValue(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(';', $value)), static fn (string $part): bool => $part !== ''));
    }

    private function addIfPresent(array &$errors, string $key, ?string $message): void
    {
        if ($message !== null) {
            $errors[$key] = $message;
        }
    }
}
