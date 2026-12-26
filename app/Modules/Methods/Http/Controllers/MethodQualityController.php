<?php

namespace App\Modules\Methods\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Methods\Services\MethodQualityService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Qualitätsanalyse und -kontrolle (2026-12-26, auf Wunsch des
 * Projektverantwortlichen ergänzt): eigener Verwaltungsreiter, der nicht
 * archivierte Methoden auf Pflichtangaben und Unstimmigkeiten prüft
 * (siehe MethodQualityService) - reine Lese-/Übersichtsseite, Korrekturen
 * laufen weiterhin über den normalen Editor.
 */
class MethodQualityController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly MethodQualityService $quality) {}

    public function index(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        $results = $this->quality->analyze();

        return Inertia::render('Methods/Quality', [
            'methods' => $results,
            'errorCount' => collect($results)->sum(fn (array $r) => collect($r['issues'])->where('severity', 'error')->count()),
            'warningCount' => collect($results)->sum(fn (array $r) => collect($r['issues'])->where('severity', 'warning')->count()),
        ]);
    }
}
