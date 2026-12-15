<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserSettingsController;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| "web"-Gruppe erzwingen
|--------------------------------------------------------------------------
|
| Diese Datei wird ueber AuthServiceProvider::boot()/loadRoutesFrom()
| geladen, nicht ueber bootstrap/app.php withRouting(), bekommt die
| "web"-Gruppe (Session, CSRF, HandleInertiaRequests, ...) also nicht
| automatisch. Session (PortalSession) und Inertia werden hier zwingend
| gebraucht, daher explizit erzwingen.
|
*/
Route::middleware('web')->group(function () {
    /*
    |----------------------------------------------------------------------
    | SSO-Routen (M02)
    |----------------------------------------------------------------------
    |
    | Login/Callback/Logout gegen das Vereinsportal, siehe SSO_CONTRACT.md.
    | Kein lokaler Login/Passwort (PROJECT_SPEC.md F-10).
    |
    */
    Route::name('auth.')->group(function () {
        Route::get('/login', [AuthController::class, 'login'])->name('login');
        Route::get('/auth/callback', [AuthController::class, 'callback'])->name('callback');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });

    /*
    |----------------------------------------------------------------------
    | Geschuetzter Bereich (M02-Platzhalter)
    |----------------------------------------------------------------------
    |
    | Nur die einfache Zwischenseite aus Task "Login-Button und
    | authentifizierte Statusseite"; die echte Methodensammlung (Suche,
    | Workshop-Reihen, Phasen, Verwaltung) folgt ab M03/M05 in eigenen
    | Modulen/Routen.
    |
    */
    Route::middleware(RequiresPortalSession::class)->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        // Nutzereinstellungen: buendelt die persoenlichen Anzeige-
        // Praeferenzen (vormals "Meine Phasenreihenfolge" als eigener
        // Navigationspunkt und "Startseite anpassen" eingebettet im
        // Dashboard) auf einer Seite, siehe UserSettingsController.
        Route::get('/nutzereinstellungen', [UserSettingsController::class, 'edit'])->name('user-settings.edit');
    });
});
