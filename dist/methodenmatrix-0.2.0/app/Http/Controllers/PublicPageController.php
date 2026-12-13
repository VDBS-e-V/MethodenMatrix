<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F-01 Startseite und Navigation (Grundgerüst, M01.3).
 *
 * Unangemeldet: öffentliche Informationsseite mit Login-Button, keine
 * Methodeninhalte (siehe PROJECT_SPEC.md). Der tatsächliche Login-Flow
 * (OIDC Authorization Code + PKCE) folgt in M02 gemäß SSO_CONTRACT.md.
 */
class PublicPageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Public/Information');
    }
}
