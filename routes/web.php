<?php

use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web-Routen
|--------------------------------------------------------------------------
|
| F-01: Unangemeldet gibt es ausschliesslich die oeffentliche
| Informationsseite mit Login-Button, keine Methodeninhalte. Der
| geschuetzte Bereich (Suche, Workshop-Reihen, Phasen, Verwaltung) sowie
| der echte SSO-Login/-Callback folgen in M02 (siehe ROADMAP.md,
| SSO_CONTRACT.md). Keine funktionslosen Menuepunkte fuer spaetere
| Features (M01.3).
|
*/

Route::get('/', PublicPageController::class)->name('home');
