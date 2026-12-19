<?php

namespace App\Modules\Export\Services;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Services\MethodPdfService;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * F-11 Export, Baustein 2 (M09, EXPORT_CONTRACT.md Abschnitt 2):
 * Sammel-PDF mehrerer ausgewählter Methoden. Erzeugt je Methode ein
 * eigenes PDF über den bestehenden {@see MethodPdfService} (F-06) und
 * führt die Ergebnisse in Auswahlreihenfolge zu einem Gesamtdokument
 * zusammen.
 *
 * **Umfang dieser PR (Teilumsetzung, siehe docs/DECISIONS.md):** nur
 * veröffentlichte Methoden, ausgewählt auf der Methodenübersicht
 * (`Methods/Index.jsx`). Die in EXPORT_CONTRACT.md Abschnitt 2
 * zusätzlich vorgesehene Auswahl von Entwürfen (gemischt mit
 * veröffentlichten Ständen) ist technisch/UI-seitig noch offen (woher
 * kommt die Auswahl - eigene Entwurfsliste, Verwaltungsübersicht? - und
 * wie wird pro Auswahlzeile zwischen veröffentlichtem Stand und Entwurf
 * derselben Methode unterschieden?) und folgt als eigener, kleinerer
 * Baustein nach Klärung.
 */
final class MethodBatchPdfService
{
    public function __construct(private readonly MethodPdfService $pdf) {}

    /**
     * @param  list<int>  $methodIds
     * @return array{pdf: ?string, included: list<string>, skipped: list<string>}
     */
    public function generate(array $methodIds): array
    {
        $order = array_flip($methodIds);

        $methods = Method::query()
            ->notArchived()
            ->whereIn('id', $methodIds)
            ->whereHas('versions', fn ($q) => $q->where('status', MethodVersion::STATUS_PUBLISHED))
            ->with(['published.phase', 'published.socialForms', 'published.attachments'])
            ->get()
            ->sortBy(fn (Method $method) => $order[$method->id] ?? PHP_INT_MAX)
            ->values();

        $included = [];
        $skipped = [];
        $documents = [];

        foreach ($methods as $method) {
            $title = $method->published->title ?: "Methode #{$method->id}";

            try {
                $documents[] = $this->pdf->generateForPublished($method);
                $included[] = $title;
            } catch (Throwable $exception) {
                // Einzelne fehlgeschlagene Methode wird vermerkt statt den
                // gesamten Sammel-PDF-Vorgang abzubrechen (EXPORT_CONTRACT.md
                // Abschnitt 2, konsistent zum zeilenweisen Teilimport bei F-08).
                Log::warning('Sammel-PDF: Methode konnte nicht gerendert werden.', [
                    'method_id' => $method->id,
                    'exception' => $exception->getMessage(),
                ]);
                $skipped[] = $title;
            }
        }

        $requestedButNotFound = count($methodIds) - $methods->count();

        if ($requestedButNotFound > 0) {
            $skipped[] = "{$requestedButNotFound} nicht gefundene(s)/nicht veröffentlichte(s) Auswahl(en)";
        }

        if ($documents === []) {
            return ['pdf' => null, 'included' => $included, 'skipped' => $skipped];
        }

        // withCoverTemplate() hier genau einmal auf das bereits fertig
        // zusammengefuehrte Gesamtdokument angewandt (nicht in der
        // generateForPublished()-Schleife oben), sonst bekaeme das
        // Sammel-PDF ein Deckblatt je Methode statt einmal insgesamt.
        return [
            'pdf' => $this->pdf->withCoverTemplate($this->pdf->mergeDocuments($documents)),
            'included' => $included,
            'skipped' => $skipped,
        ];
    }
}
