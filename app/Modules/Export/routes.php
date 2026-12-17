<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\Export\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-11 Export (M09)
|--------------------------------------------------------------------------
|
| Ueber ExportServiceProvider::boot()/loadRoutesFrom() geladen (analog zu
| app/Modules/Import/routes.php), daher "web"-Gruppe hier ebenfalls
| explizit erzwingen. Zugriffspruefung (ACCESS_READ, keine
| Verwaltungsrolle noetig) erfolgt im Controller, nicht ueber Middleware -
| identisch zu app/Modules/Search/routes.php. Statische Pfade
| ("/export/methoden/pdf") muessen vor dem Routenparameter
| "{method}/word" stehen koennen, da Laravel hier aber nach
| Segmentanzahl unterscheidet, ist die Reihenfolge nicht sicherheitskritisch
| (analog zu app/Modules/Import/routes.php).
*/
Route::middleware(['web', RequiresPortalSession::class])->name('export.')->group(function () {
    Route::get('/export/methoden', [ExportController::class, 'methods'])->name('methods');
    Route::get('/export/methoden/pdf', [ExportController::class, 'methodsPdf'])->name('methods.pdf');
    Route::get('/export/methoden/{method}/word', [ExportController::class, 'methodWord'])->name('methods.word');
    Route::get('/export/methoden/{method}/entwurf/word-vorschau', [ExportController::class, 'methodWordDraftPreview'])
        ->name('methods.word.draft-preview');
});
