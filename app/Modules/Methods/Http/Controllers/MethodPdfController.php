<?php

namespace App\Modules\Methods\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Services\MethodPdfService;
use App\Modules\Methods\Support\InteractsWithDraftOwnership;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * F-06 PDF (M06, PROJECT_SPEC.md Abschnitt 7). Zwei getrennte Endpunkte:
 * der veröffentlichte Stand (jede Person mit Inhaltsrecht, identische
 * Sichtbarkeit wie MethodController::show()) und eine Entwurfsvorschau
 * (nur Ersteller*in mit Verwaltungsrecht/Administration, deutlich als
 * Entwurf markiert - PROJECT_SPEC.md Abschnitt 7).
 */
class MethodPdfController extends Controller
{
    use InteractsWithDraftOwnership;
    use InteractsWithPortalUser;

    public function __construct(private readonly MethodPdfService $pdf) {}

    public function published(Request $request, Method $method): Response
    {
        if (RoleAuthorizer::contentAccess($this->roles($request)) === RoleAuthorizer::ACCESS_NONE) {
            abort(403);
        }

        $method->loadMissing('published.phase', 'published.socialForms', 'published.attachments');

        if ($method->published === null) {
            abort(404);
        }

        $pdf = $this->pdf->withCoverTemplate($this->pdf->generateForPublished($method));

        return $this->pdfResponse($pdf, $method->published->title ?: 'methode');
    }

    public function draftPreview(Request $request, Method $method): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);
        $draft->loadMissing('phase', 'socialForms', 'attachments');

        $pdf = $this->pdf->withCoverTemplate($this->pdf->generateDraftPreview($draft, $method));

        return $this->pdfResponse($pdf, ($draft->title ?: 'entwurf').'-vorschau');
    }

    private function pdfResponse(string $pdf, string $titleForFilename): Response
    {
        $filename = Str::slug($titleForFilename).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
