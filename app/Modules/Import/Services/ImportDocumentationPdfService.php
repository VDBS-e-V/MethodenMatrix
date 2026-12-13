<?php

namespace App\Modules\Import\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Reines HTML-zu-PDF-Rendering der Importdokumentation (siehe
 * ImportDocumentationService::toHtml()) über Dompdf - dieselbe
 * Bibliothek wie bei MethodPdfService (M06), hier jedoch ohne
 * FPDI-Zusammenführung, da kein Anhang-PDF eingebunden werden muss.
 */
final class ImportDocumentationPdfService
{
    public function __construct(private readonly ImportDocumentationService $documentation) {}

    public function generate(): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml($this->documentation->toHtml());
        $dompdf->render();

        return $dompdf->output();
    }
}
