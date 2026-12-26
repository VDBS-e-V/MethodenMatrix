<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Support\MethodLabels;
use LogicException;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * F-11 Export, Word-Platzhalter-Vorlage (2026-12-26, siehe
 * docs/DECISIONS.md und EXPORT_CONTRACT.md Abschnitt 3): füllt die von
 * der Verwaltung hochgeladene .docx-Vorlage ({@see WordTemplateService})
 * mit den Feldern eines Methodenstandes. Wird von {@see MethodWordService}
 * genutzt, sofern eine Vorlage hinterlegt ist - ohne Vorlage bleibt dort
 * das bisherige, fest aufgebaute Layout die Grundlage.
 *
 * **Verfügbare Platzhalter** (siehe auch Management/Index.jsx, dort für
 * die Verwaltung dokumentiert): `${titel}`, `${kurzbeschreibung}`,
 * `${phase}`, `${dauer}`, `${gruppengroesse}`, `${sozialformen}`,
 * `${durchfuehrungsort}`, `${schlagwoerter}`, `${material}`,
 * `${durchfuehrung}`, `${entwurfshinweis}`. Jeder Platzhalter darf auch
 * mehrfach oder gar nicht in der Vorlage vorkommen (nicht verwendete
 * Platzhalter-Werte werden schlicht nicht eingesetzt); die Reihenfolge
 * und Position bestimmt ausschließlich die hochgeladene Word-Datei
 * selbst.
 *
 * **Bewusste Vereinfachung bei `material`/`durchfuehrung`:** Diese beiden
 * Felder sind im Editor Rich Text (fett, Listen, Links). Für die
 * Platzhalter-Vorlage werden sie auf reinen Text reduziert
 * (Formatierung geht verloren, Absatz-/Listenumbrüche bleiben als
 * Zeilenumbrüche erhalten) - anders als im bisherigen, fest aufgebauten
 * Layout ({@see MethodWordService}), das die Formatierung über
 * `Html::addHtml()` tatsächlich überträgt. Grund: Echtes Rich-Text an
 * einer vom Projektverantwortlichen frei platzierten Stelle einzusetzen,
 * bräuchte eine PHPWord-API, die sich in dieser Umgebung nicht gegen die
 * echte Bibliothek testen ließ (fehlende PHP-Erweiterung `gd`, siehe
 * docs/DECISIONS.md) - die hier gewählte Lösung ist dafür mit Sicherheit
 * korrekt und verliert nur Formatierung, nie Inhalt.
 */
final class MethodWordTemplateService
{
    /**
     * @param  string  $templatePath  Absoluter Pfad der hochgeladenen Vorlage (siehe WordTemplateService::path()).
     */
    public function fill(string $templatePath, MethodVersion $version, bool $isDraftPreview): string
    {
        $processor = new TemplateProcessor($templatePath);

        $values = [
            'titel' => $version->title ?: '(ohne Titel)',
            'kurzbeschreibung' => (string) $version->short_description,
            'phase' => $version->phase?->name ?: '–',
            'dauer' => MethodLabels::duration($version),
            'gruppengroesse' => MethodLabels::groupSize($version),
            'sozialformen' => $version->socialForms->pluck('name')->implode(', ') ?: '–',
            'durchfuehrungsort' => MethodLabels::location($version),
            'schlagwoerter' => $version->tags->pluck('name')->implode(', '),
            'material' => $version->material_not_required
                ? 'Kein Material erforderlich.'
                : $this->htmlToPlainText($version->material_html),
            'durchfuehrung' => $this->htmlToPlainText($version->durchfuehrung_html),
            'entwurfshinweis' => $isDraftPreview ? 'ENTWURF – nicht veröffentlicht' : '',
        ];

        foreach ($values as $macro => $value) {
            // Zeilenumbrueche als echte Word-Umbrueche einsetzen (nicht
            // nur als rohes "\n", das in OOXML-Textläufen ohne
            // xml:space="preserve" ignoriert würde) - in der
            // PHPWord-Community etablierte Technik für TemplateProcessor,
            // siehe Klassendoc oben zur fehlenden lokalen Testbarkeit.
            $replacement = str_replace(["\r\n", "\n"], '</w:t><w:br/><w:t>', $value);

            // -1 statt des Standardlimits 1: derselbe Platzhalter darf in
            // der Vorlage mehrfach vorkommen (z. B. Titel in Kopf- und
            // Fusszeile), alle Vorkommen bekommen denselben Wert.
            $processor->setValue($macro, $replacement, -1);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'methodenmatrix-word-template-');

        if ($tempPath === false) {
            throw new LogicException('Konnte temporäre Datei für Word-Platzhalter-Export nicht anlegen.');
        }

        try {
            $processor->saveAs($tempPath);

            return (string) file_get_contents($tempPath);
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * Reduziert Rich-Text-HTML (Material/Durchführung) auf reinen Text -
     * Absatz-/Zeilenumbruch-/Listengrenzen bleiben als Zeilenumbrüche
     * erhalten, anders als MethodSearchService::excerpt(), das bewusst
     * alles zu einer einzigen Zeile zusammenfasst (dort nur für eine
     * kurze Suchergebnis-Vorschau gedacht).
     */
    private function htmlToPlainText(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $withBreaks = preg_replace('/<li[^>]*>/i', "\n- ", $html);
        $withBreaks = preg_replace('/<\/(p|div|h[1-6])>/i', "\n\n", (string) $withBreaks);
        $withBreaks = preg_replace('/<br\s*\/?>/i', "\n", (string) $withBreaks);

        $plain = html_entity_decode(strip_tags((string) $withBreaks), ENT_QUOTES | ENT_HTML5);

        $lines = array_map(
            static fn (string $line): string => trim((string) preg_replace('/\s+/', ' ', $line)),
            explode("\n", $plain)
        );

        return trim((string) preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));
    }
}
