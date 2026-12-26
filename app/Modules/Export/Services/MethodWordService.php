<?php

namespace App\Modules\Export\Services;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Services\EditorImageInlinerService;
use App\Modules\Methods\Services\MethodWordTemplateService;
use App\Modules\Methods\Services\WordTemplateService;
use App\Modules\Methods\Support\MethodLabels;
use LogicException;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;

/**
 * F-11 Export, Baustein 4 (M09, EXPORT_CONTRACT.md Abschnitt 3):
 * Word-Export (.docx) einer Einzelmethode, inhaltlich deckungsgleich zum
 * Einzel-PDF (F-06, `MethodPdfService`):
 * alle MVP-Felder und Phase, keine Workshop-Reihen, Bilder/Tabellen/
 * Formatierungen übernommen, Entwurf deutlich markiert. Bewusst **kein**
 * QR-Code (ergibt in einem bearbeitbaren Format keinen Sinn) und **kein**
 * automatisches Einbetten von PDF-Anhängen als Seiten - Anhänge bleiben
 * separat herunterladbar.
 *
 * Seit 2026-12-26 (siehe docs/DECISIONS.md): Ist eine
 * Platzhalter-Vorlage hinterlegt ({@see WordTemplateService}), wird
 * stattdessen {@see MethodWordTemplateService} verwendet und die
 * Verwaltung bestimmt Layout/Positionierung selbst über die hochgeladene
 * .docx-Datei - das hier fest aufgebaute Layout bleibt der
 * Rückfallpfad ohne hinterlegte Vorlage.
 */
final class MethodWordService
{
    public function __construct(
        private readonly EditorImageInlinerService $images = new EditorImageInlinerService,
        private readonly WordTemplateService $template = new WordTemplateService,
        private readonly MethodWordTemplateService $templateFiller = new MethodWordTemplateService,
    ) {}

    public function generateForPublished(Method $method): string
    {
        $published = $method->published;

        if ($published === null) {
            throw new LogicException('Methode hat keinen veröffentlichten Stand.');
        }

        return $this->generate($published, isDraftPreview: false);
    }

    public function generateDraftPreview(MethodVersion $draft): string
    {
        return $this->generate($draft, isDraftPreview: true);
    }

    private function generate(MethodVersion $version, bool $isDraftPreview): string
    {
        $templatePath = $this->template->path();

        if ($templatePath !== null) {
            return $this->templateFiller->fill($templatePath, $version, $isDraftPreview);
        }

        $phpWord = new PhpWord;
        $section = $phpWord->addSection();

        if ($isDraftPreview) {
            $section->addText('ENTWURF – nicht veröffentlicht', ['bold' => true, 'color' => '92400E']);
            $section->addTextBreak();
        }

        $title = $version->title ?: '(ohne Titel)';
        $section->addTitle($title, 1);

        if ($version->short_description) {
            $section->addText($version->short_description, ['italic' => true, 'color' => '4B5563']);
        }

        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '9CA3AF', 'cellMargin' => 80]);

        $table->addRow();
        $table->addCell(2500)->addText('Phase', ['bold' => true]);
        $table->addCell(6500)->addText($version->phase?->name ?: '–');
        $table->addRow();
        $table->addCell(2500)->addText('Dauer', ['bold' => true]);
        $table->addCell(6500)->addText(MethodLabels::duration($version));
        $table->addRow();
        $table->addCell(2500)->addText('Gruppengröße', ['bold' => true]);
        $table->addCell(6500)->addText(MethodLabels::groupSize($version));
        $table->addRow();
        $table->addCell(2500)->addText('Sozialform', ['bold' => true]);
        $table->addCell(6500)->addText($version->socialForms->pluck('name')->implode(', ') ?: '–');
        $table->addRow();
        $table->addCell(2500)->addText('Durchführungsort', ['bold' => true]);
        $table->addCell(6500)->addText(MethodLabels::location($version));

        $tagNames = $version->tags->pluck('name')->implode(', ');

        if ($tagNames !== '') {
            $section->addText("Schlagwörter: {$tagNames}", ['size' => 9, 'color' => '6B7280']);
        }

        $section->addTitle('Material', 2);

        if ($version->material_not_required) {
            $section->addText('Kein Material erforderlich.');
        } else {
            Html::addHtml($section, $this->images->inline((string) $version->material_html), false, false);
        }

        $section->addTitle('Durchführung', 2);
        Html::addHtml($section, $this->images->inline((string) $version->durchfuehrung_html), false, false);

        $tempPath = tempnam(sys_get_temp_dir(), 'methodenmatrix-word-');

        if ($tempPath === false) {
            throw new LogicException('Konnte temporäre Datei für Word-Export nicht anlegen.');
        }

        try {
            IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

            return (string) file_get_contents($tempPath);
        } finally {
            @unlink($tempPath);
        }
    }
}
