<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * `auth.user`: die von RequiresPortalSession frisch geprüften Angaben
     * (`$request->attributes->get('portal_user')`) – nur auf Routen
     * gesetzt, die diese Middleware durchlaufen haben; auf der
     * öffentlichen Seite bleibt es `null` (F-01: unangemeldet keine
     * Methodeninhalte, aber auch kein falscher "angemeldet"-Zustand in
     * der Navigation). Bewusst ein Request-Attribut statt Session, damit
     * kein anfrageübergreifender Berechtigungs-Cache entsteht
     * (SSO_CONTRACT.md) – dieser Share liest nur das, was die Middleware
     * für genau diese Anfrage bereits geprüft hat.
     *
     * `status` (M03): einzeilige Erfolgs-/Hinweismeldung aus
     * `back()->with('status', ...)`, z. B. "Entwurf gespeichert." oder der
     * Sperren-Konflikthinweis in MethodController::update(). `errors`
     * selbst wird bereits von Inertia\Middleware::share() bereitgestellt.
     *
     * `auth_error` (M02): Fehlermeldung aus den `with('auth_error', ...)`-
     * Flashes in AuthController/RequiresPortalSession (z. B. "Sitzung
     * abgelaufen", "Anmeldung abgebrochen") – ohne diesen Share blieben
     * diese Meldungen unsichtbar, da nur `errors` automatisch geteilt wird.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var array<string, mixed>|null $portalUser */
        $portalUser = $request->attributes->get('portal_user');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $portalUser !== null ? [
                    'name' => is_string($portalUser['name'] ?? null) ? $portalUser['name'] : null,
                    'roles' => array_values(array_filter((array) ($portalUser['roles'] ?? []), 'is_string')),
                ] : null,
            ],
            'status' => fn () => $request->session()->get('status'),
            'auth_error' => fn () => $request->session()->get('auth_error'),
        ];
    }
}
