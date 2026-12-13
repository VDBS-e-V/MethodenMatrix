<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\Search\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-02 Suche (M05)
|--------------------------------------------------------------------------
|
| Ueber SearchServiceProvider::boot()/loadRoutesFrom() geladen (analog zu
| app/Modules/ReferenceData/routes.php), daher "web"-Gruppe hier
| ebenfalls explizit erzwingen.
*/
Route::middleware(['web', RequiresPortalSession::class])->name('search.')->group(function () {
    Route::get('/suche', [SearchController::class, 'index'])->name('index');
    Route::put('/suche/ansicht', [SearchController::class, 'updateView'])->name('update-view');
});
