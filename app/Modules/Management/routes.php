<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\Management\Http\Controllers\ManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-05 Zentrale Verwaltungsuebersicht (M04)
|--------------------------------------------------------------------------
|
| Ueber ManagementServiceProvider::boot()/loadRoutesFrom() geladen (analog
| zu app/Modules/ReferenceData/routes.php), daher "web"-Gruppe hier
| ebenfalls explizit erzwingen. Alle Routen sind manager-gated
| (ManagementController::ensureManager()); Aktionen auf archivierten
| Methoden laufen ueber die bestehenden methods.unarchive/methods.destroy
| Routen (siehe README.md dieses Moduls).
*/
Route::middleware(['web', RequiresPortalSession::class])->name('management.')->group(function () {
    Route::get('/verwaltung', [ManagementController::class, 'index'])->name('index');
    Route::get('/verwaltung/archiv', [ManagementController::class, 'archivedMethods'])->name('archived');
    Route::put('/verwaltung/anhang-groessenlimit', [ManagementController::class, 'updateAttachmentSettings'])->name('attachment-settings.update');
    Route::post('/verwaltung/pdf-vorlage', [ManagementController::class, 'uploadPdfTemplate'])->name('pdf-template.upload');
    Route::delete('/verwaltung/pdf-vorlage', [ManagementController::class, 'deletePdfTemplate'])->name('pdf-template.delete');
    Route::post('/verwaltung/word-vorlage', [ManagementController::class, 'uploadWordTemplate'])->name('word-template.upload');
    Route::delete('/verwaltung/word-vorlage', [ManagementController::class, 'deleteWordTemplate'])->name('word-template.delete');
    Route::get('/verwaltung/word-vorlage/beispiel', [ManagementController::class, 'downloadWordTemplateSample'])->name('word-template.sample');
});
