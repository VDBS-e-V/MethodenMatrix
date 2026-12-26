<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use Illuminate\Support\Collection;

/**
 * Qualitätsprüfung für den Verwaltungsbereich (2026-12-26). Prüft je
 * nicht archivierter Methode den jeweils aktuellsten Stand (Entwurf, sonst
 * veröffentlichter Stand) auf Pflichtangaben und Unstimmigkeiten. Die
 * Pflichtprüfung spiegelt die Regeln aus
 * {@see MethodLifecycleService::validateForPublication()} wider, damit
 * eine Methode hier genau dann als "unvollständig" erscheint, wenn sie
 * sich nicht veröffentlichen ließe. Warnungen (Kurzbeschreibung, Schlag-
 * wörter, alte Entwürfe, doppelte Titel) sind rein informativ.
 */
final class MethodQualityService
{
    public const STALE_DRAFT_DAYS = 30;

    /**
     * @return list<array{id: int, title: string, status: string, issues: list<array{severity: string, message: string}>}>
     */
    public function analyze(): array
    {
        $methods = Method::query()
            ->notArchived()
            ->with(['published.phase', 'published.socialForms', 'published.tags', 'draft.phase', 'draft.socialForms', 'draft.tags'])
            ->get();

        $titleCounts = $methods
            ->map(fn (Method $method) => $this->currentVersion($method)?->title)
            ->filter()
            ->countBy(fn (string $title) => mb_strtolower(trim($title)));

        return $methods
            ->map(fn (Method $method) => $this->analyzeMethod($method, $titleCounts))
            ->filter(fn (array $row) => $row['issues'] !== [])
            ->values()
            ->all();
    }

    /**
     * @return array{id: int, title: string, status: string, issues: list<array{severity: string, message: string}>}
     */
    private function analyzeMethod(Method $method, Collection $titleCounts): array
    {
        $version = $this->currentVersion($method);
        $issues = [];

        if ($version !== null) {
            $issues = [...$this->errors($version), ...$this->warnings($version, $titleCounts)];
        }

        return [
            'id' => $method->id,
            'title' => $version?->title ?: '(ohne Titel)',
            'status' => $method->draft !== null ? 'Entwurf' : 'Veröffentlicht',
            'issues' => $issues,
        ];
    }

    private function currentVersion(Method $method): ?MethodVersion
    {
        return $method->draft ?? $method->published;
    }

    /**
     * @return list<array{severity: string, message: string}>
     */
    private function errors(MethodVersion $version): array
    {
        $issues = [];

        if (blank($version->title)) {
            $issues[] = $this->issue('error', 'Titel fehlt.');
        }

        if ($version->phase_id === null) {
            $issues[] = $this->issue('error', 'Phase fehlt.');
        }

        if ($version->socialForms->isEmpty()) {
            $issues[] = $this->issue('error', 'Keine Sozialform gewählt.');
        }

        if (blank($version->durchfuehrung_html)) {
            $issues[] = $this->issue('error', 'Durchführung fehlt.');
        }

        if (! $version->material_not_required && blank($version->material_html)) {
            $issues[] = $this->issue('error', 'Material fehlt (oder "kein Material erforderlich" wählen).');
        }

        if ($version->duration_min_minutes === null || $version->duration_max_minutes === null) {
            $issues[] = $this->issue('error', 'Dauer fehlt.');
        }

        if ($version->group_size_min === null || (! $version->group_size_no_max && $version->group_size_max === null)) {
            $issues[] = $this->issue('error', 'Gruppengröße fehlt.');
        }

        return $issues;
    }

    /**
     * @param  Collection<string, int>  $titleCounts
     * @return list<array{severity: string, message: string}>
     */
    private function warnings(MethodVersion $version, Collection $titleCounts): array
    {
        $issues = [];

        if (blank($version->short_description)) {
            $issues[] = $this->issue('warning', 'Kurzbeschreibung fehlt.');
        }

        if ($version->tags->isEmpty()) {
            $issues[] = $this->issue('warning', 'Keine Schlagwörter.');
        }

        if ($version->location === null) {
            $issues[] = $this->issue('warning', 'Durchführungsort nicht angegeben.');
        }

        if ($version->status === MethodVersion::STATUS_DRAFT
            && $version->updated_at !== null
            && $version->updated_at->lt(now()->subDays(self::STALE_DRAFT_DAYS))
        ) {
            $issues[] = $this->issue('warning', 'Entwurf seit über '.self::STALE_DRAFT_DAYS.' Tagen unverändert.');
        }

        if (filled($version->title)
            && ($titleCounts[mb_strtolower(trim($version->title))] ?? 0) > 1
        ) {
            $issues[] = $this->issue('warning', 'Titel kommt mehrfach vor.');
        }

        return $issues;
    }

    /**
     * @return array{severity: string, message: string}
     */
    private function issue(string $severity, string $message): array
    {
        return ['severity' => $severity, 'message' => $message];
    }
}
