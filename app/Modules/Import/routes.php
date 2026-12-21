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
| Zweite Unterfeature-PR: Datei-Upload, Vorschau mit Korrektur/
| Duplikatentscheidung und Bestaetigung (Ausfuehrung). Statische Pfade
| ("hochladen", "vorlage.xlsx" etc.) muessen vor dem Routenparameter
| {batch} stehen, sonst wuerden sie als Batch-ID interpretiert (analog zu
| app/Modules/Methods/routes.php).
*/
Route::middleware(['web', RequiresPortalSession::class])->name('import.')->group(function () {
    Route::get('/import', [ImportController::class, 'index'])->name('index');
    Route::get('/import/historie', [ImportController::class, 'history'])->name('history');
    Route::get('/import/vorlage.xlsx', [ImportController::class, 'templateXlsx'])->name('template.xlsx');
    Route::get('/import/vorlage.csv', [ImportController::class, 'templateCsv'])->name('template.csv');
    Route::get('/import/dokumentation.md', [ImportController::class, 'documentationMarkdown'])->name('documentation.md');
    Route::get('/import/dokumentation.pdf', [ImportController::class, 'documentationPdf'])->name('documentation.pdf');

    Route::post('/import/hochladen', [ImportController::class, 'upload'])->name('upload');
    Route::get('/import/vorschau/{batch}', [ImportController::class, 'preview'])->name('preview');
    Route::patch('/import/vorschau/{batch}/zeilen/{row}', [ImportController::class, 'updateRow'])
        ->whereNumber('row')->name('rows.update');
    Route::patch('/import/vorschau/{batch}/zeilen/{row}/entscheidung', [ImportController::class, 'decideRow'])
        ->whereNumber('row')->name('rows.decide');
    Route::post('/import/vorschau/{batch}/bestaetigen', [ImportController::class, 'confirm'])->name('confirm');
    Route::delete('/import/vorschau/{batch}', [ImportController::class, 'cancel'])->name('cancel');
});
