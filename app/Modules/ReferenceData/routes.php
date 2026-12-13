<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\ReferenceData\Http\Controllers\PhasePreferenceController;
use App\Modules\ReferenceData\Http\Controllers\ReferenceDataController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| F-09 Phasen und Sozialformen: zentrale Verwaltung und persoenliche
| Reihenfolge (M04)
|--------------------------------------------------------------------------
|
| Ueber ReferenceDataServiceProvider::boot()/loadRoutesFrom() geladen
| (analog zu app/Modules/Methods/routes.php), daher "web"-Gruppe hier
| ebenfalls explizit erzwingen.
|
| Zwei getrennte Zugriffsebenen (siehe Controller-Docblocks):
| - /referenzdaten/*: zentrale Verwaltung, nur ACCESS_MANAGE-Rollen.
| - /meine-phasenreihenfolge: persoenliche Einstellung, jede
|   authentifizierte Person.
|
*/
Route::middleware(['web', RequiresPortalSession::class])->group(function () {
    Route::get('/referenzdaten', [ReferenceDataController::class, 'index'])->name('reference-data.index');

    Route::post('/referenzdaten/phasen', [ReferenceDataController::class, 'storePhase'])->name('reference-data.phases.store');
    Route::patch('/referenzdaten/phasen/reihenfolge', [ReferenceDataController::class, 'reorderPhases'])->name('reference-data.phases.reorder');
    Route::patch('/referenzdaten/phasen/{phase}', [ReferenceDataController::class, 'updatePhase'])->name('reference-data.phases.update');
    Route::delete('/referenzdaten/phasen/{phase}', [ReferenceDataController::class, 'destroyPhase'])->name('reference-data.phases.destroy');

    Route::post('/referenzdaten/sozialformen', [ReferenceDataController::class, 'storeSocialForm'])->name('reference-data.social-forms.store');
    Route::patch('/referenzdaten/sozialformen/{socialForm}', [ReferenceDataController::class, 'updateSocialForm'])->name('reference-data.social-forms.update');
    Route::delete('/referenzdaten/sozialformen/{socialForm}', [ReferenceDataController::class, 'destroySocialForm'])->name('reference-data.social-forms.destroy');

    Route::get('/meine-phasenreihenfolge', [PhasePreferenceController::class, 'edit'])->name('phase-preferences.edit');
    Route::put('/meine-phasenreihenfolge', [PhasePreferenceController::class, 'update'])->name('phase-preferences.update');
    Route::delete('/meine-phasenreihenfolge', [PhasePreferenceController::class, 'reset'])->name('phase-preferences.reset');
});
