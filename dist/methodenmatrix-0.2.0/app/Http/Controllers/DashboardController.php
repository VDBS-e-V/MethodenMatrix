<?php

namespace App\Http\Controllers;

use App\Modules\Auth\Support\RoleAuthorizer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Einfache authentifizierte Zwischenseite (M02): zeigt Name, Rollen und
 * Qualifikationen aus dem frisch geprüften Userinfo-Abruf und einen
 * Logout-Button. Echte Inhalte (Suche, Workshop-Reihen, Phasen,
 * Verwaltung) folgen ab M03/M05 – keine funktionslosen Menüpunkte dafür
 * schon jetzt (siehe M01.3-Konvention in routes/web.php).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var array<string, mixed> $portalUser gesetzt von RequiresPortalSession */
        $portalUser = $request->attributes->get('portal_user', []);

        /** @var list<string> $roles */
        $roles = array_values(array_filter((array) ($portalUser['roles'] ?? []), 'is_string'));

        return Inertia::render('Dashboard', [
            'name' => is_string($portalUser['name'] ?? null) ? $portalUser['name'] : null,
            'roles' => $roles,
            'qualifications' => array_values(array_filter((array) ($portalUser['qualifications'] ?? []), 'is_string')),
            'contentAccess' => RoleAuthorizer::contentAccess($roles),
        ]);
    }
}
