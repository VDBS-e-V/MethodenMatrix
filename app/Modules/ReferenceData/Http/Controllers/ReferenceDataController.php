<?php

namespace App\Modules\ReferenceData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Modules\ReferenceData\Services\ReferenceDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * F-09 zentrale Verwaltung von Phasen und Sozialformen (M04,
 * PROJECT_SPEC.md Abschnitt 10). Nur fuer Verwaltungsrollen
 * (RoleAuthorizer::ACCESS_MANAGE) – anders als die persoenliche
 * Phasenreihenfolge (siehe PhasePreferenceController), die jeder
 * authentifizierten Person offensteht.
 */
class ReferenceDataController extends Controller
{
    use InteractsWithPortalUser;

    public function __construct(private readonly ReferenceDataService $service) {}

    public function index(Request $request): Response
    {
        $this->ensureManager($this->roles($request));

        $phases = Phase::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Phase $phase) => [
                'id' => $phase->id,
                'name' => $phase->name,
                'methodsCount' => $phase->versions()->count(),
            ]);

        $socialForms = SocialForm::query()
            ->orderBy('name')
            ->get()
            ->map(function (SocialForm $socialForm) {
                $methodsCount = DB::table('method_version_social_form')
                    ->where('social_form_id', $socialForm->id)
                    ->count();

                return [
                    'id' => $socialForm->id,
                    'name' => $socialForm->name,
                    'methodsCount' => $methodsCount,
                ];
            });

        $methodTypes = MethodType::query()
            ->orderBy('name')
            ->get()
            ->map(fn (MethodType $methodType) => [
                'id' => $methodType->id,
                'name' => $methodType->name,
                'methodsCount' => $methodType->versions()->count(),
            ]);

        return Inertia::render('ReferenceData/Index', [
            'phases' => $phases,
            'socialForms' => $socialForms,
            'methodTypes' => $methodTypes,
        ]);
    }

    public function storePhase(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        try {
            $this->service->createPhase($data['name']);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Phase angelegt.');
    }

    public function updatePhase(Request $request, Phase $phase): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        try {
            $this->service->renamePhase($phase, $data['name']);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Phase umbenannt.');
    }

    public function reorderPhases(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'orderedIds' => ['required', 'array'],
            'orderedIds.*' => ['integer'],
        ]);

        try {
            $this->service->reorderPhases($data['orderedIds']);
        } catch (LogicException $e) {
            return back()->withErrors(['orderedIds' => $e->getMessage()]);
        }

        return back()->with('status', 'Reihenfolge gespeichert.');
    }

    public function destroyPhase(Request $request, Phase $phase): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        try {
            $this->service->deletePhase($phase);
        } catch (LogicException $e) {
            return back()->withErrors(['phase' => $e->getMessage()]);
        }

        return back()->with('status', 'Phase gelöscht.');
    }

    public function storeSocialForm(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        try {
            $this->service->createSocialForm($data['name']);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Sozialform angelegt.');
    }

    public function updateSocialForm(Request $request, SocialForm $socialForm): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        try {
            $this->service->renameSocialForm($socialForm, $data['name']);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Sozialform umbenannt.');
    }

    public function destroySocialForm(Request $request, SocialForm $socialForm): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        try {
            $this->service->deleteSocialForm($socialForm);
        } catch (LogicException $e) {
            return back()->withErrors(['socialForm' => $e->getMessage()]);
        }

        return back()->with('status', 'Sozialform gelöscht.');
    }

    public function storeMethodType(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        try {
            $this->service->createMethodType($data['name']);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Methodentyp angelegt.');
    }

    public function updateMethodType(Request $request, MethodType $methodType): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        try {
            $this->service->renameMethodType($methodType, $data['name']);
        } catch (LogicException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Methodentyp umbenannt.');
    }

    public function destroyMethodType(Request $request, MethodType $methodType): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        try {
            $this->service->deleteMethodType($methodType);
        } catch (LogicException $e) {
            return back()->withErrors(['methodType' => $e->getMessage()]);
        }

        return back()->with('status', 'Methodentyp gelöscht.');
    }
}
