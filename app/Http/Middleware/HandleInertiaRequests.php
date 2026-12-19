<?php

namespace App\Http\Middleware;

use App\Modules\Auth\Support\RoleAuthorizer;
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
     * Als Closure (nicht eager berechnet): diese Middleware läuft über die
     * globale "web"-Gruppe, also *vor* der routenspezifischen
     * RequiresPortalSession – das `portal_user`-Attribut existiert zum
     * Zeitpunkt von share() also noch gar nicht. Inertia löst Closures
     * erst beim tatsächlichen Rendern der Antwort auf (in Inertia::render()
     * im Controller, nachdem die gesamte Middleware-Kette inkl.
     * RequiresPortalSession bereits durchlaufen ist) – ohne die Closure
     * wäre `auth.user` immer `null`, unabhängig vom Anmeldestatus
     * (Regression, siehe tests/Feature/Auth/LoginTest.php).
     *
     * `status` (M03): einzeilige Erfolgs-/Hinweismeldung aus
     * `back()->with('status', ...)`, z. B. "Entwurf gespeichert." oder der
     * Sperren-Konflikthinweis in MethodController::update(). `errors`
     * selbst wird bereits von Inertia\Middleware::share() bereitgestellt.
     *
     * `auth.user.canManage` (M04): abgeleitet aus `RoleAuthorizer::contentAccess()`,
     * damit die Navigation Verwaltungs-Links (z. B. Referenzdaten) nur für
     * Verwaltungsrollen zeigt, ohne die Rollenlogik ein zweites Mal in JS
     * nachzubilden.
     *
     * `auth_error` (M02): Fehlermeldung aus den `with('auth_error', ...)`-
     * Flashes in AuthController/RequiresPortalSession (z. B. "Sitzung
     * abgelaufen", "Anmeldung abgebrochen") – ohne diesen Share blieben
     * diese Meldungen unsichtbar, da nur `errors` automatisch geteilt wird.
     *
     * `import_result` (M07): strukturiertes Ergebnis einer Importbestätigung
     * (`ImportController::confirm()`, Anzahl angelegter Entwürfe,
     * übersprungene Zeilen mit Fehlergrund, neu angelegte Workshop-Reihen)
     * - analog zu `status`/`auth_error` als Flash geteilt, aber bewusst ein
     * eigener, strukturierter Schlüssel statt der einzeiligen `status`-
     * Meldung, da ImportIndex die übersprungenen Zeilen einzeln auflistet.
     *
     * `import_error` (M09 Baustein 5): einzeilige Fehlermeldung, wenn ein
     * Importvorgang (Batch) nicht mehr existiert - abgelaufen (2 Stunden
     * TTL) oder bereits bestätigt/verworfen (`ImportController::
     * batchNotFoundRedirect()`). Eigener Schlüssel statt `status`, damit
     * ImportIndex sie als Fehlermeldung statt als Erfolgsmeldung
     * darstellen kann.
     *
     * `privacyPolicyUrl` (M08): konfigurierbarer Link zur echten
     * Datenschutzerklärung des VDBS e. V. (config/legal.php). `null`,
     * solange keine URL hinterlegt ist - PublicLayout blendet den Link in
     * diesem Fall aus, statt ins Leere zu verweisen.
     *
     * `vereinsportalUrl`: Basis-URL des Vereinsportals (dieselbe
     * `services.vereinsportal.base_url`-Konfiguration wie die SSO-
     * Anbindung, siehe AuthServiceProvider/AuthController). Die Bildmarke
     * oben links in der Navigation führt dorthin zurück (MethodenMatrix
     * ist aus Sicht des Vereinsportals ein angebundenes System, nicht der
     * Ausgangspunkt - Vorbild: `portal-header.blade.php` im
     * Vereinsportal, dessen Bildmarke auf dessen eigene Startseite
     * verweist). Leer, falls nicht konfiguriert; Navigation.jsx fällt
     * dann auf die eigene Startseite zurück, statt ins Leere zu
     * verweisen.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => function () use ($request) {
                    /** @var array<string, mixed>|null $portalUser */
                    $portalUser = $request->attributes->get('portal_user');

                    if ($portalUser === null) {
                        return null;
                    }

                    $roles = array_values(array_filter((array) ($portalUser['roles'] ?? []), 'is_string'));

                    return [
                        'name' => is_string($portalUser['name'] ?? null) ? $portalUser['name'] : null,
                        'roles' => $roles,
                        // M04: zentrale Verwaltungsseiten (Phasen/Sozialformen) nur
                        // für Verwaltungsrollen in der Navigation verlinken; dieselbe
                        // Rollenlogik wie serverseitig (RoleAuthorizer), nicht separat
                        // in JS nachgebildet – vermeidet abweichende Mappings.
                        'canManage' => RoleAuthorizer::contentAccess($roles) === RoleAuthorizer::ACCESS_MANAGE,
                    ];
                },
            ],
            'status' => fn () => $request->session()->get('status'),
            'auth_error' => fn () => $request->session()->get('auth_error'),
            'import_result' => fn () => $request->session()->get('import_result'),
            'import_error' => fn () => $request->session()->get('import_error'),
            'privacyPolicyUrl' => fn () => config('legal.privacy_policy_url'),
            'vereinsportalUrl' => fn () => rtrim((string) config('services.vereinsportal.base_url'), '/') ?: null,
        ];
    }
}
