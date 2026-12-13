<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\Import\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-08 Methodenimport (M07)
|--------------------------------------------------------------------------
|
| Ueber ImportServiceProvider::boot()/loadRoutesFrom() geladen (analog zu
| app/Modules/Management/routes.php), daher "web"-Gruppe hier ebenfalls
| explizit erzwingen. Nur Verwaltungsrollen (ImportController::
| ensureManager()), wie der uebrige Inhaltsverwaltungsbereich
| (PROJECT_SPEC.md Abschnitt 11: Import zaehlt zur Inhaltsverwaltung).
|
| Erste Unterfeature-PR (Grundgeruest/Vorlage/Dokumentation, siehe
| docs/PROGRESS.md M07): nur Vorlage-/Dokumentations-Downloads, noch kein
| Datei-Upload/keine Importausfuehrung.
*/
Route::middleware(['web', RequiresPortalSession::class])->name('import.')->group(function () {
    Route::get('/import', [ImportController::class, 'index'])->name('index');
    Route::get('/import/vorlage.xlsx', [ImportController::class, 'templateXlsx'])->name('template.xlsx');
    Route::get('/import/vorlage.csv', [ImportController::class, 'templateCsv'])->name('template.csv');
    Route::get('/import/dokumentation.md', [ImportController::class, 'documentationMarkdown'])->name('documentation.md');
    Route::get('/import/dokumentation.pdf', [ImportController::class, 'documentationPdf'])->name('documentation.pdf');
});
