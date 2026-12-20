<?php

use App\Modules\Auth\Http\Middleware\RequiresPortalSession;
use App\Modules\ReferenceData\Http\Controllers\HomepagePreferenceController;
use App\Modules\ReferenceData\Http\Controllers\PhasePreferenceController;
use App\Modules\ReferenceData\Http\Controllers\ReferenceDataController;
use App\Modules\ReferenceData\Http\Controllers\WorkshopSeriesController;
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

    // F-09 Methodentyp (M10): verwaltbare, aber optionale Liste (siehe
    // MethodType-Docblock) - gleiches Muster wie Sozialformen, keine
    // eigene Reihenfolge.
    Route::post('/referenzdaten/methodentypen', [ReferenceDataController::class, 'storeMethodType'])->name('reference-data.method-types.store');
    Route::patch('/referenzdaten/methodentypen/{methodType}', [ReferenceDataController::class, 'updateMethodType'])->name('reference-data.method-types.update');
    Route::delete('/referenzdaten/methodentypen/{methodType}', [ReferenceDataController::class, 'destroyMethodType'])->name('reference-data.method-types.destroy');

    // Die frühere Ansichtsseite (`GET /meine-phasenreihenfolge`) ist seit
    // der Einführung der Nutzereinstellungen Teil von
    // UserSettingsController::edit() (`/nutzereinstellungen`); diese
    // beiden Schreib-Endpunkte bleiben unverändert bestehen.
    Route::put('/meine-phasenreihenfolge', [PhasePreferenceController::class, 'update'])->name('phase-preferences.update');
    Route::delete('/meine-phasenreihenfolge', [PhasePreferenceController::class, 'reset'])->name('phase-preferences.reset');

    // F-09 Workshop-Reihen (M04): Uebersicht/Detailseite lesbar fuer jede
    // authentifizierte Person, Verwaltungsaktionen nur ACCESS_MANAGE
    // (siehe WorkshopSeriesController-Docblock). Statische Pfade
    // ("workshop-reihen") vor {workshopSeries}, analog zu
    // app/Modules/Methods/routes.php.
    Route::get('/workshop-reihen', [WorkshopSeriesController::class, 'index'])->name('workshop-series.index');
    Route::post('/workshop-reihen', [WorkshopSeriesController::class, 'store'])->name('workshop-series.store');
    Route::get('/workshop-reihen/{workshopSeries}', [WorkshopSeriesController::class, 'show'])->name('workshop-series.show');
    Route::patch('/workshop-reihen/{workshopSeries}', [WorkshopSeriesController::class, 'update'])->name('workshop-series.update');
    Route::delete('/workshop-reihen/{workshopSeries}', [WorkshopSeriesController::class, 'destroy'])->name('workshop-series.destroy');
    Route::post('/workshop-reihen/{workshopSeries}/qualifikationen', [WorkshopSeriesController::class, 'storeQualification'])->name('workshop-series.qualifications.store');
    Route::delete('/workshop-reihen/{workshopSeries}/qualifikationen/{qualification}', [WorkshopSeriesController::class, 'destroyQualification'])->name('workshop-series.qualifications.destroy');
    Route::post('/workshop-reihen/{workshopSeries}/methoden', [WorkshopSeriesController::class, 'storeMethod'])->name('workshop-series.methods.store');
    Route::delete('/workshop-reihen/{workshopSeries}/methoden/{method}', [WorkshopSeriesController::class, 'destroyMethod'])->name('workshop-series.methods.destroy');

    // F-01 Startseiten-Darstellungspraeferenz (M05): jede authentifizierte
    // Person, keine Verwaltungsrolle erforderlich (siehe
    // HomepagePreferenceController-Docblock).
    Route::put('/start/phasen', [HomepagePreferenceController::class, 'updatePhases'])->name('homepage-preferences.phases.update');
    Route::delete('/start/phasen', [HomepagePreferenceController::class, 'resetPhases'])->name('homepage-preferences.phases.reset');
    Route::put('/start/reihen', [HomepagePreferenceController::class, 'updateWorkshopSeries'])->name('homepage-preferences.workshop-series.update');
    Route::delete('/start/reihen', [HomepagePreferenceController::class, 'resetWorkshopSeries'])->name('homepage-preferences.workshop-series.reset');
});
