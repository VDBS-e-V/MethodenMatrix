<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\Export\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-11 Export, Baustein 1 (M09)
|--------------------------------------------------------------------------
|
| Ueber ExportServiceProvider::boot()/loadRoutesFrom() geladen (analog zu
| app/Modules/Import/routes.php), daher "web"-Gruppe hier ebenfalls
| explizit erzwingen. Zugriffspruefung (ACCESS_READ, keine
| Verwaltungsrolle noetig) erfolgt im Controller, nicht ueber Middleware -
| identisch zu app/Modules/Search/routes.php.
*/
Route::middleware(['web', RequiresPortalSession::class])->name('export.')->group(function () {
    Route::get('/export/methoden', [ExportController::class, 'methods'])->name('methods');
    Route::get('/export/methoden/pdf', [ExportController::class, 'methodsPdf'])->name('methods.pdf');
});
