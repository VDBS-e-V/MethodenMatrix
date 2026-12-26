<?php

use App\Http\Controllers\Installer\InstallerController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Update\UpdateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web-Routen
|--------------------------------------------------------------------------
|
| F-01: Unangemeldet zeigt "/" die oeffentliche Informationsseite mit
| Login-Button, keine Methodeninhalte. Mit bestehender Sitzung leitet
| PublicPageController stattdessen zur echten Startseite (/dashboard)
| weiter, statt die oeffentliche Seite weiter anzuzeigen. Geschuetzter
| Bereich/SSO-Routen liegen in app/Modules/Auth/routes.php und den
| uebrigen Modul-Routen (siehe ROADMAP.md, SSO_CONTRACT.md).
|
*/

Route::get('/', PublicPageController::class)->name('home');

/*
|--------------------------------------------------------------------------
| Installer (M01.4)
|--------------------------------------------------------------------------
|
| Solange keine storage/app/installed.lock existiert, leitet
| InstallerGate jede Anfrage hierher um; danach ist dieser Bereich
| gesperrt (siehe app/Http/Middleware/InstallerGate.php,
| docs/ACCEPTANCE_TESTS.md M01-A02/M01-A03/M01-A04).
|
*/
Route::prefix('install')->name('installer.')->group(function () {
    Route::get('/', [InstallerController::class, 'showSecretForm'])->name('start');
    Route::post('/secret', [InstallerController::class, 'verifySecret'])->name('secret.verify');

    Route::get('/requirements', [InstallerController::class, 'showRequirements'])->name('requirements');
    Route::post('/requirements', [InstallerController::class, 'confirmRequirements'])->name('requirements.confirm');

    Route::get('/configuration', [InstallerController::class, 'showConfigurationForm'])->name('configuration');
    Route::post('/configuration', [InstallerController::class, 'testAndSaveConfiguration'])->name('configuration.save');

    Route::get('/migrate', [InstallerController::class, 'showMigrate'])->name('migrate');
    Route::post('/migrate', [InstallerController::class, 'runMigrate'])->name('migrate.run');

    Route::get('/portal', [InstallerController::class, 'showPortalForm'])->name('portal');
    Route::post('/portal', [InstallerController::class, 'savePortalConfiguration'])->name('portal.save');

    Route::get('/finish', [InstallerController::class, 'showFinish'])->name('finish');
});

/*
|--------------------------------------------------------------------------
| Browser-Update-Assistent (M08)
|--------------------------------------------------------------------------
|
| Eigenes, wiederverwendbares Zugangsgeheimnis (App\Support\Update\
| UpdateSecret) - unabhängig vom normalen Vereinsportal-SSO, da ein
| Update auch bei einer teilweise funktionsunfähigen Instanz (z. B.
| fehlende Migrationen, siehe docs/DECISIONS.md "M04 (Produktivfehler,
| Migration)") erreichbar bleiben muss.
|
*/
Route::prefix('update')->name('update.')->group(function () {
    Route::get('/', [UpdateController::class, 'showSecretForm'])->name('start');
    Route::post('/secret', [UpdateController::class, 'verifySecret'])->name('secret.verify');

    Route::get('/dashboard', [UpdateController::class, 'showDashboard'])->name('dashboard');
    Route::post('/migrations/run', [UpdateController::class, 'runPendingMigrations'])->name('migrations.run');
    Route::post('/maintenance/enable', [UpdateController::class, 'enableMaintenanceMode'])->name('maintenance.enable');
    Route::post('/maintenance/disable', [UpdateController::class, 'disableMaintenanceMode'])->name('maintenance.disable');
    Route::post('/paket', [UpdateController::class, 'uploadPackage'])->name('package.upload');
    Route::get('/sicherung', [UpdateController::class, 'downloadBackup'])->name('backup.download');
    Route::post('/wiederherstellung', [UpdateController::class, 'restoreBackup'])->name('backup.restore');
});

/*
|--------------------------------------------------------------------------
| Fallback fuer ungematchte URLs (z. B. vertippte Adresse)
|--------------------------------------------------------------------------
|
| Ohne diese Route faellt eine nicht existierende URL direkt auf die
| Routing-Ebene durch, BEVOR die "web"-Middlewaregruppe (u. a. StartSession)
| ueberhaupt laeuft - die in bootstrap/app.php registrierte Fehlerbehandlung
| koennte den Anmeldestatus fuer den Fehlerseiten-Header dann nicht einmal
| bestmoeglich nacherfassen (PortalUserResolver braucht eine gestartete
| Session). Dieser Fallback ist eine echte, gematchte Route innerhalb der
| "web"-Gruppe (siehe withRouting() in bootstrap/app.php) und sorgt dafuer,
| dass die Session zuverlaessig existiert, bevor der 404 ausgeloest wird.
|
*/
Route::fallback(function () {
    abort(404);
});
