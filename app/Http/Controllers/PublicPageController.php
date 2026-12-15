<?php

namespace App\Http\Controllers;

use App\Modules\Auth\Services\PortalSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F-01 Startseite und Navigation (Grundgerüst, M01.3).
 *
 * Unangemeldet: öffentliche Informationsseite mit Login-Button, keine
 * Methodeninhalte (siehe PROJECT_SPEC.md).
 *
 * Angemeldet: Weiterleitung zur echten Startseite (`/dashboard`, seit M05
 * Suche/Workshop-Reihen/Phasen statt nur der M02-Zwischenseite) - sonst
 * bliebe "/" nach dem Login dauerhaft die leere öffentliche Infoseite
 * samt Login-Button in der Navigation, obwohl bereits angemeldet. Nur ein
 * schneller `hasTokens()`-Blick in die Session, keine eigene
 * Portal-Prüfung hier: `RequiresPortalSession` auf `/dashboard` macht die
 * eigentliche, serverseitige Prüfung (frisches Userinfo, kein
 * anfrageübergreifender Cache) bereits und behandelt eine ungültig
 * gewordene Sitzung fail-closed (Session-Clear + Rücksprung hierher mit
 * `auth_error`, siehe RequiresPortalSession) - kein Risiko einer
 * Weiterleitungsschleife.
 */
class PublicPageController extends Controller
{
    public function __construct(private readonly PortalSession $portalSession) {}

    public function __invoke(Request $request): Response|RedirectResponse
    {
        if ($this->portalSession->hasTokens()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Public/Information');
    }
}
