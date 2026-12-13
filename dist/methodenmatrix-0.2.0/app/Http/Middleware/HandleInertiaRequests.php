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
     * Rollen/Qualifikationen aus dem Portal werden hier ab M02 ergaenzt
     * (siehe SSO_CONTRACT.md: "pro geschuetzter Backend-Anfrage aktuell
     * abrufen, kein anfrageuebergreifender Berechtigungs-Cache").
     *
     * `status` (M03): einzeilige Erfolgs-/Hinweismeldung aus
     * `back()->with('status', ...)`, z. B. "Entwurf gespeichert." oder der
     * Sperren-Konflikthinweis in MethodController::update(). `errors`
     * selbst wird bereits von Inertia\Middleware::share() bereitgestellt.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => null, // ersetzt in M02 durch Portal-Identität
            ],
            'status' => fn () => $request->session()->get('status'),
        ];
    }
}
