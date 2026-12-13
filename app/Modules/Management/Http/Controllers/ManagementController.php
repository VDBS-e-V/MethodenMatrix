<?php

namespace App\Modules\Management\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F-05 Zentrale Verwaltungsübersicht (M04, siehe README.md dieses
 * Moduls). Reine Aggregation/Navigation - Aktionen auf archivierten
 * Methoden (wiederherstellen/endgueltig loeschen) laufen bewusst ueber
 * die bereits bestehenden `MethodController`-Routen (`methods.unarchive`/
 * `methods.destroy`) statt hier dupliziert zu werden.
 */
class ManagementController extends Controller
{
    use InteractsWithPortalUser;

    public function index(Request $request): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draftsQuery = MethodVersion::query()->where('status', MethodVersion::STATUS_DRAFT);

        if (! RoleAuthorizer::canManageForeignDrafts($roles)) {
            $draftsQuery->where('created_by', $sub);
        }

        $recentlyEdited = Method::query()
            ->notArchived()
            ->with(['published', 'draft'])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Method $method) => [
                'id' => $method->id,
                'title' => $this->titleFor($method),
                'status' => $method->draft !== null ? 'Entwurf' : 'Veroeffentlicht',
                'updatedAt' => $method->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('Management/Index', [
            'counts' => [
                'methods' => Method::query()->notArchived()->count(),
                'drafts' => $draftsQuery->count(),
                'workshopSeries' => WorkshopSeries::query()->count(),
                'phases' => Phase::query()->count(),
                'archivedMethods' => Method::query()->archived()->count(),
            ],
            'recentlyEdited' => $recentlyEdited,
        ]);
    }

    public function archivedMethods(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        $methods = Method::query()
            ->archived()
            ->with(['published', 'draft'])
            ->orderByDesc('archived_at')
            ->get()
            ->map(fn (Method $method) => [
                'id' => $method->id,
                'title' => $this->titleFor($method),
                'archivedAt' => $method->archived_at?->toIso8601String(),
            ]);

        return Inertia::render('Management/Archived', ['methods' => $methods]);
    }

    /**
     * Anzeigetitel ohne Nullsafe-Verkettung vor `??` (Larastan
     * nullsafe.neverNull, siehe DECISIONS.md): bewusst mit expliziten
     * `!== null`-Prüfungen statt `?->`, da `published`/`draft` echte,
     * zur Laufzeit tatsächlich nullbare HasOne-Beziehungen sind (anders
     * als z. B. in WorkshopSeriesController::show(), wo eine
     * vorausgehende DB-Filterung bereits Nicht-Null garantiert).
     */
    private function titleFor(Method $method): string
    {
        if ($method->published !== null) {
            return $method->published->title;
        }

        if ($method->draft !== null) {
            return $method->draft->title;
        }

        return '(ohne Titel)';
    }
}
