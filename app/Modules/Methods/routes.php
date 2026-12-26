<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\Methods\Http\Controllers\MethodAttachmentController;
use App\Modules\Methods\Http\Controllers\MethodController;
use App\Modules\Methods\Http\Controllers\MethodPdfController;
use App\Modules\Methods\Http\Controllers\MethodQualityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-03/F-04 Methodenverwaltung (M03)
|--------------------------------------------------------------------------
|
| Ueber MethodsServiceProvider::boot()/loadRoutesFrom() geladen (analog zu
| app/Modules/Auth/routes.php), daher "web"-Gruppe hier ebenfalls explizit
| erzwingen. RequiresPortalSession prueft Rollen/Kontostatus bei jeder
| Anfrage frisch (SSO_CONTRACT.md, kein anfrageuebergreifender Cache).
|
| Reihenfolge wichtig: statische Pfade (entwuerfe, neu) vor dem
| Routenparameter {method}, sonst wuerden sie als Methoden-ID interpretiert.
|
*/
Route::middleware(['web', RequiresPortalSession::class])->name('methods.')->group(function () {
    Route::get('/methoden', [MethodController::class, 'index'])->name('index');
    Route::get('/methoden/entwuerfe', [MethodController::class, 'drafts'])->name('drafts');
    Route::get('/qualitaet', [MethodQualityController::class, 'index'])->name('quality');
    Route::post('/methoden', [MethodController::class, 'store'])->name('store');

    // Massenverwaltung (Methodenübersicht/Entwürfe): statische Pfade,
    // daher wie oben beschrieben vor {method} registriert.
    Route::post('/methoden/massenaktionen/archivieren', [MethodController::class, 'bulkArchive'])->name('bulk-archive');
    Route::delete('/methoden/massenaktionen/entwuerfe', [MethodController::class, 'bulkDiscard'])->name('bulk-discard');
    Route::post('/methoden/massenaktionen/veroeffentlichen', [MethodController::class, 'bulkPublish'])->name('bulk-publish');
    Route::post('/methoden/massenaktionen/entwurf-oeffnen', [MethodController::class, 'bulkOpenDraft'])->name('bulk-open-draft');

    Route::get('/methoden/{method}', [MethodController::class, 'show'])->name('show');
    Route::get('/methoden/{method}/bearbeiten', [MethodController::class, 'edit'])->name('edit');
    Route::patch('/methoden/{method}/entwurf', [MethodController::class, 'update'])->name('update');
    Route::delete('/methoden/{method}/entwurf', [MethodController::class, 'discard'])->name('discard');
    Route::post('/methoden/{method}/entwurf/veroeffentlichen', [MethodController::class, 'publish'])->name('publish');
    Route::post('/methoden/{method}/entwurf/sperre/freigeben', [MethodController::class, 'releaseLock'])->name('release-lock');
    Route::post('/methoden/{method}/entwurf/bilder', [MethodController::class, 'uploadImage'])->name('upload-image');
    Route::get('/methoden/{method}/bilder/{version}/{filename}', [MethodController::class, 'showImage'])
        ->where('filename', '.*')
        ->name('image');
    Route::post('/methoden/{method}/duplizieren', [MethodController::class, 'duplicate'])->name('duplicate');
    Route::post('/methoden/{method}/archivieren', [MethodController::class, 'archive'])->name('archive');
    Route::post('/methoden/{method}/wiederherstellen', [MethodController::class, 'unarchive'])->name('unarchive');
    Route::delete('/methoden/{method}', [MethodController::class, 'destroy'])->name('destroy');
    Route::post('/methoden/{method}/historie/{version}/wiederherstellen', [MethodController::class, 'restoreHistorical'])->name('restore-historical');

    // F-07 Anhaenge (M06): Upload/Umbenennen/Entfernen nur auf dem
    // aktiven Entwurf (MethodAttachmentController-Docblock); Download
    // fuer jeden erreichbaren Stand ueber einen Routenparameter
    // {version}, analog zu methods.image.
    Route::post('/methoden/{method}/entwurf/anhaenge', [MethodAttachmentController::class, 'store'])->name('attachments.store');
    Route::patch('/methoden/{method}/entwurf/anhaenge/{attachment}', [MethodAttachmentController::class, 'update'])->name('attachments.update');
    Route::delete('/methoden/{method}/entwurf/anhaenge/{attachment}', [MethodAttachmentController::class, 'destroy'])->name('attachments.destroy');
    Route::get('/methoden/{method}/staende/{version}/anhaenge/{attachment}', [MethodAttachmentController::class, 'download'])->name('attachments.download');

    // F-06 PDF (M06): statischer Pfad vor {method}/bearbeiten-Stil-Routen
    // ist hier nicht relevant (beide Pfade sind bereits eindeutig
    // statisch unter /methoden/{method}/...).
    Route::get('/methoden/{method}/pdf', [MethodPdfController::class, 'published'])->name('pdf');
    Route::get('/methoden/{method}/entwurf/pdf-vorschau', [MethodPdfController::class, 'draftPreview'])->name('pdf.draft-preview');
});
