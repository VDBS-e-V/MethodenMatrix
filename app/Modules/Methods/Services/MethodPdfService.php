<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use LogicException;
use setasign\Fpdi\Fpdi;

/**
 * F-06 PDF (M06, PROJECT_SPEC.md Abschnitt 7): automatisch erzeugtes
 * A4-PDF eines Methodenstandes samt QR-Code (Fußzeile, verlinkt auf die
 * Detailseite - "keine Umgehung von Login", d. h. ein ganz normaler,
 * weiterhin durch RequiresPortalSession geschützter Link, kein
 * Bypass-Token) und als zusätzliche Seiten angehängten PDF-Anhängen.
 * Bewusst **keine** Workshop-Reihen im PDF (PROJECT_SPEC.md Abschnitt 7
 * explizit ausgeschlossen).
 *
 * Erzeugung in zwei Schritten: (1) Dompdf rendert die eigentlichen
 * Inhaltsseiten aus einer Blade-Vorlage (HTML/Tabellen/Bilder aus dem
 * Rich-Text-Editor werden nativ unterstützt); (2) FPDI importiert sowohl
 * diese erzeugten Seiten als auch die Seiten jedes PDF-Anhangs
 * unverändert in ein gemeinsames Ausgabedokument - der in der Praxis
 * übliche Weg, HTML-Generierung mit dem Anhängen bestehender PDF-Dateien
 * zu kombinieren, da weder Dompdf fremde PDFs importieren noch FPDI
 * selbst HTML rendern kann.
 */
final class MethodPdfService
{
    public function __construct(private readonly PdfTemplateService $template = new PdfTemplateService) {}

    public function generateForPublished(Method $method): string
    {
        $published = $method->published;

        if ($published === null) {
            throw new LogicException('Methode hat keinen veröffentlichten Stand.');
        }

        return $this->generate($published, $method, isDraftPreview: false);
    }

    public function generateDraftPreview(MethodVersion $draft, Method $method): string
    {
        return $this->generate($draft, $method, isDraftPreview: true);
    }

    private function generate(MethodVersion $version, Method $method, bool $isDraftPreview): string
    {
        $basePdf = $this->renderBasePdf($version, $method, $isDraftPreview);

        $pdfAttachmentPaths = $version->attachments
            ->where('extension', 'pdf')
            ->map(fn ($attachment) => Storage::disk('protected')->path($attachment->stored_path))
            ->filter(fn (string $path) => file_exists($path))
            ->values()
            ->all();

        if ($pdfAttachmentPaths === []) {
            return $basePdf;
        }

        return $this->mergePdfs($basePdf, $pdfAttachmentPaths);
    }

    private function renderBasePdf(MethodVersion $version, Method $method, bool $isDraftPreview): string
    {
        $title = $version->title ?: '(ohne Titel)';

        $html = view('pdf.method', [
            'title' => $title,
            'phase' => $version->phase?->name,
            'durationLabel' => $this->durationLabel($version),
            'groupSizeLabel' => $this->groupSizeLabel($version),
            'socialFormNames' => $version->socialForms->pluck('name')->implode(', ') ?: '–',
            'materialNotRequired' => $version->material_not_required,
            'materialHtml' => $this->inlineEditorImages((string) $version->material_html),
            'durchfuehrungHtml' => $this->inlineEditorImages((string) $version->durchfuehrung_html),
            'isDraftPreview' => $isDraftPreview,
            'qrDataUri' => $this->qrCodeDataUri(route('methods.show', $method)),
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml($html);
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Eingebettete Editor-Bilder (F-04) werden ausschließlich über eine
     * durch RequiresPortalSession geschützte Route ausgeliefert (siehe
     * MethodController::showImage()) - ein serverseitiger PDF-Renderer
     * hat keine Sitzung und könnte sie so nicht laden. Ersetzt die
     * Bild-URLs daher durch Base64-Data-URIs direkt aus dem
     * `protected`-Disk, anhand der in der URL selbst enthaltenen
     * Methoden-/Stand-/Dateinamen-Angaben (nicht zwingend der aktuell
     * gerenderte Stand - kopierte Entwürfe verweisen auf die
     * Bild-Dateien ihres Ursprungsstandes, siehe
     * MethodLifecycleService::copyableAttributes()).
     */
    private function inlineEditorImages(string $html): string
    {
        return preg_replace_callback(
            '#src="[^"]*/methoden/(\d+)/bilder/(\d+)/([^"]+)"#',
            function (array $matches): string {
                [, $methodId, $versionId, $filename] = $matches;
                $path = "methoden/{$methodId}/{$versionId}/{$filename}";

                if (! Storage::disk('protected')->exists($path)) {
                    return $matches[0];
                }

                $contents = Storage::disk('protected')->get($path);
                $mimeType = Storage::disk('protected')->mimeType($path) ?: 'image/png';
                $base64 = base64_encode((string) $contents);

                return 'src="data:'.$mimeType.';base64,'.$base64.'"';
            },
            $html
        ) ?? $html;
    }

    private function qrCodeDataUri(string $url): string
    {
        $renderer = new ImageRenderer(new RendererStyle(160), new SvgImageBackEnd);
        $writer = new Writer($renderer);
        $svg = $writer->writeString($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Stellt dem übergebenen, bereits vollständig erzeugten Export (Einzel-
     * oder Sammel-PDF) die von der Verwaltung hochgeladene Deckblatt-Vorlage
     * voran, falls eine hinterlegt ist (M09, siehe PdfTemplateService).
     * Bewusst keine eigene Methode in {@see generate()} selbst, da
     * {@see MethodBatchPdfService} intern {@see generateForPublished()} je
     * Methode aufruft - ein Einbau dort würde im Sammel-PDF ein Deckblatt
     * pro Methode statt einmal für das Gesamtdokument erzeugen. Aufrufer
     * (MethodPdfController, MethodBatchPdfService) entscheiden daher
     * jeweils selbst, an welcher Stelle genau einmal angewandt wird.
     */
    public function withCoverTemplate(string $pdf): string
    {
        $templateBytes = $this->template->bytes();

        if ($templateBytes === null) {
            return $pdf;
        }

        return $this->mergeDocuments([$templateBytes, $pdf]);
    }

    /**
     * Fasst mehrere bereits erzeugte PDF-Binärdateien zu einem
     * gemeinsamen Dokument zusammen, in der übergebenen Reihenfolge -
     * Grundlage für das Sammel-PDF (F-11, M09, EXPORT_CONTRACT.md
     * Abschnitt 2). Nutzt dieselbe FPDI-Zusammenführung wie
     * {@see mergePdfs()} (dort: ein Methodenstand plus seine
     * PDF-Anhänge), hier: mehrere bereits vollständige Methoden-PDFs.
     *
     * @param  list<string>  $pdfs
     */
    public function mergeDocuments(array $pdfs): string
    {
        $pdf = new Fpdi;

        foreach ($pdfs as $document) {
            $this->appendAllPages($pdf, 'data://application/pdf;base64,'.base64_encode($document));
        }

        return (string) $pdf->Output('S');
    }

    /** @param  list<string>  $pdfAttachmentPaths */
    private function mergePdfs(string $basePdf, array $pdfAttachmentPaths): string
    {
        $pdf = new Fpdi;

        $this->appendAllPages($pdf, 'data://application/pdf;base64,'.base64_encode($basePdf));

        foreach ($pdfAttachmentPaths as $path) {
            $this->appendAllPages($pdf, $path);
        }

        return (string) $pdf->Output('S');
    }

    private function appendAllPages(Fpdi $pdf, string $sourceFile): void
    {
        $pageCount = $pdf->setSourceFile($sourceFile);

        for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
            $templateId = $pdf->importPage($pageNumber);
            $size = $pdf->getTemplateSize($templateId);

            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);
        }
    }

    private function durationLabel(MethodVersion $version): string
    {
        if ($version->duration_min_minutes === null) {
            return '–';
        }

        if ($version->duration_min_minutes === $version->duration_max_minutes) {
            return "{$version->duration_min_minutes} Minuten";
        }

        return "{$version->duration_min_minutes}–{$version->duration_max_minutes} Minuten";
    }

    private function groupSizeLabel(MethodVersion $version): string
    {
        if ($version->group_size_min === null) {
            return '–';
        }

        if ($version->group_size_no_max) {
            return "ab {$version->group_size_min} Personen";
        }

        return "{$version->group_size_min}–{$version->group_size_max} Personen";
    }
}
