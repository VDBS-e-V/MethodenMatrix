<?php

namespace App\Modules\Methods\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Exceptions\ForeignDraftException;
use App\Modules\Methods\Exceptions\LockConflictException;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\MethodVersionAttachment;
use App\Modules\Methods\Models\Tag;
use App\Modules\Methods\Services\MethodLifecycleService;
use App\Modules\Methods\Services\MethodLockService;
use App\Modules\Methods\Support\InteractsWithDraftOwnership;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F-03/F-04 Methodenverwaltung (M03). Rollen/Qualifikationen werden pro
 * Anfrage frisch aus `portal_user` (RequiresPortalSession) gelesen, nie
 * gecacht (SSO_CONTRACT.md). Entwurfseigentum ("fremder Entwurf") ist
 * strikt von der allgemeinen Inhaltsverwaltungsberechtigung
 * (RoleAuthorizer::ACCESS_MANAGE) getrennt.
 */
class MethodController extends Controller
{
    use InteractsWithDraftOwnership;
    use InteractsWithPortalUser;

    public function __construct(
        private readonly MethodLifecycleService $lifecycle,
        private readonly MethodLockService $locks,
    ) {}

    public function index(Request $request): Response
    {
        $roles = $this->roles($request);

        $methods = Method::query()
            ->notArchived()
            ->whereHas('versions', fn ($q) => $q->where('status', MethodVersion::STATUS_PUBLISHED))
            ->with(['published.phase'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (Method $method) => [
                'id' => $method->id,
                'title' => $method->published?->title,
                'phase' => $method->published?->phase?->name,
            ]);

        return Inertia::render('Methods/Index', [
            'methods' => $methods,
            'canManage' => RoleAuthorizer::contentAccess($roles) === RoleAuthorizer::ACCESS_MANAGE,
        ]);
    }

    public function drafts(Request $request): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $query = MethodVersion::query()->where('status', MethodVersion::STATUS_DRAFT)->with('method');

        if (! RoleAuthorizer::canManageForeignDrafts($roles)) {
            $query->where('created_by', $sub);
        }

        $drafts = $query->orderByDesc('updated_at')->get()->map(fn (MethodVersion $draft) => [
            'methodId' => $draft->method_id,
            'title' => $draft->title ?: '(ohne Titel)',
            'ownDraft' => $draft->created_by === $sub,
            'updatedAt' => $draft->updated_at?->toIso8601String(),
        ]);

        return Inertia::render('Methods/Drafts', ['drafts' => $drafts]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $method = $this->lifecycle->createWithDraft($this->sub($request));

        return redirect()->route('methods.edit', $method);
    }

    public function show(Request $request, Method $method): Response
    {
        $method->loadMissing('published.phase', 'published.socialForms', 'published.attachments', 'published.methodType', 'published.tags');

        if ($method->published === null) {
            abort(404);
        }

        return Inertia::render('Methods/Show', [
            'method' => $this->presentVersion($method->published, $method),
            'canManage' => RoleAuthorizer::contentAccess($this->roles($request)) === RoleAuthorizer::ACCESS_MANAGE,
        ]);
    }

    public function edit(Request $request, Method $method): Response
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        try {
            $draft = $this->lifecycle->openDraft($method, $sub, $roles);
        } catch (ForeignDraftException) {
            abort(404);
        }

        $lock = $this->locks->acquire($draft, $sub, RoleAuthorizer::canManageForeignDrafts($roles));

        return Inertia::render('Methods/Edit', [
            'method' => $this->presentVersion($draft, $method, lockToken: $lock['token']),
            'phases' => Phase::orderBy('sort_order')->get(['id', 'name']),
            'socialForms' => SocialForm::orderBy('name')->get(['id', 'name']),
            'methodTypes' => MethodType::orderBy('name')->get(['id', 'name']),
            'allTagNames' => Tag::orderBy('name')->pluck('name'),
            'history' => $method->historicalVersions()->get()->filter->isAccessible()->values()->map(fn (MethodVersion $v) => [
                'id' => $v->id,
                'title' => $v->title,
                'publishedAt' => $v->published_at?->toIso8601String(),
                'retireAt' => $v->retire_at?->toIso8601String(),
            ]),
        ]);
    }

    public function update(Request $request, Method $method): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);

        $data = $request->validate([
            'lock_token' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:300'],
            'material_html' => ['nullable', 'string'],
            'material_not_required' => ['nullable', 'boolean'],
            'durchfuehrung_html' => ['nullable', 'string'],
            'duration_min_minutes' => ['nullable', 'integer', 'min:1'],
            'duration_max_minutes' => ['nullable', 'integer', 'min:1'],
            'group_size_min' => ['nullable', 'integer', 'min:1'],
            'group_size_max' => ['nullable', 'integer', 'min:1'],
            'group_size_no_max' => ['nullable', 'boolean'],
            'phase_id' => ['nullable', 'integer', 'exists:phases,id'],
            'method_type_id' => ['nullable', 'integer', 'exists:method_types,id'],
            'location' => ['nullable', 'string', Rule::in(MethodVersion::LOCATIONS)],
            'social_form_ids' => ['nullable', 'array'],
            'social_form_ids.*' => ['integer', 'exists:social_forms,id'],
            'tag_names' => ['nullable', 'array'],
            'tag_names.*' => ['string', 'max:60'],
        ]);

        try {
            $this->locks->assertTokenValid($draft, $data['lock_token']);
        } catch (LockConflictException $e) {
            // Als normaler Redirect mit Fehler-Bag statt HTTP 409: Inertia
            // behandelt nur eine feste Liste von Statuscodes als eigene
            // Fehlerantwort, ein roher 409 wuerde stattdessen einen vollen
            // Seitenneuladeversuch (window.location) auf eine normale
            // Laravel-Fehlerseite ausloesen statt im SPA sichtbar zu sein.
            return back()->withErrors(['lock' => $e->getMessage()])->with('status', 'conflict');
        }

        $this->lifecycle->saveDraft($draft, $data, $data['social_form_ids'] ?? [], $sub, $data['tag_names'] ?? []);
        $this->locks->renew($draft);

        return back()->with('status', 'Entwurf gespeichert.');
    }

    public function publish(Request $request, Method $method): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);

        try {
            $this->lifecycle->publish($draft, $sub);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->with('status', 'Veröffentlichung unvollständig.');
        }

        return redirect()->route('methods.show', $method)->with('status', 'Veröffentlicht.');
    }

    public function discard(Request $request, Method $method): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);
        $this->lifecycle->discardDraft($draft);

        return redirect()->route('methods.index')->with('status', 'Entwurf verworfen.');
    }

    /**
     * Massenverwaltung (M04-Ergänzung, Methodenübersicht): verwirft mehrere
     * ausgewählte Entwürfe in einem Rutsch, statt jeden einzeln über die
     * Zeilen-Schnellaktion. Anders als `discard()` bricht eine einzelne
     * nicht (mehr) zutreffende ID (bereits verworfen, fremder Entwurf ohne
     * Berechtigung) nicht die gesamte Anfrage ab, sondern wird übersprungen
     * - konsistent zum bereits bestehenden Teilfehlschlag-Prinzip bei
     * Sammel-PDF (EXPORT_CONTRACT.md) und Import (F-08).
     */
    public function bulkDiscard(Request $request): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $canManageForeign = RoleAuthorizer::canManageForeignDrafts($roles);
        $discarded = 0;

        foreach (Method::query()->whereIn('id', $data['ids'])->with('versions')->get() as $method) {
            $draft = $method->versions->firstWhere('status', MethodVersion::STATUS_DRAFT);

            if ($draft === null || ($draft->created_by !== $sub && ! $canManageForeign)) {
                continue;
            }

            $this->lifecycle->discardDraft($draft);
            $discarded++;
        }

        return redirect()->route('methods.drafts')
            ->with('status', $this->summarizeBulkAction($discarded, count($data['ids']) - $discarded, 'verworfen'));
    }

    public function duplicate(Request $request, Method $method): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $source = $method->published ?? $this->ownedDraftOrAbort($method, $sub, $roles);
        $copy = $this->lifecycle->duplicate($source, $sub);

        return redirect()->route('methods.edit', $copy);
    }

    public function archive(Request $request, Method $method): RedirectResponse
    {
        $this->ensureManager($this->roles($request));
        $this->lifecycle->archive($method);

        return back()->with('status', 'Archiviert.');
    }

    /**
     * Massenverwaltung (M04-Ergänzung, Methodenübersicht): archiviert
     * mehrere ausgewählte, veröffentlichte Methoden in einem Rutsch -
     * dieselbe Mehrfachauswahl, die seit M09 bereits für das Sammel-PDF
     * existiert (EXPORT_CONTRACT.md Abschnitt 2), jetzt zusätzlich für
     * eine echte Verwaltungsaktion nutzbar. Bereits archivierte oder
     * nicht (mehr) existierende IDs werden übersprungen statt die gesamte
     * Anfrage abzubrechen (siehe bulkDiscard()).
     */
    public function bulkArchive(Request $request): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $methods = Method::query()->whereIn('id', $data['ids'])->notArchived()->get();

        foreach ($methods as $method) {
            $this->lifecycle->archive($method);
        }

        return back()->with('status', $this->summarizeBulkAction($methods->count(), count($data['ids']) - $methods->count(), 'archiviert'));
    }

    /**
     * Massenaktion Entwurf -> Fertig: veröffentlicht die ausgewählten
     * Entwürfe. Unvollständige Entwürfe (ValidationException aus
     * MethodLifecycleService::publish()) und nicht zutreffende Auswahlen
     * werden übersprungen, nicht die ganze Anfrage abgebrochen.
     */
    public function bulkPublish(Request $request): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $canManageForeign = RoleAuthorizer::canManageForeignDrafts($roles);
        $published = 0;

        foreach (Method::query()->whereIn('id', $data['ids'])->with('versions')->get() as $method) {
            $draft = $method->versions->firstWhere('status', MethodVersion::STATUS_DRAFT);

            if ($draft === null || ($draft->created_by !== $sub && ! $canManageForeign)) {
                continue;
            }

            try {
                $this->lifecycle->publish($draft, $sub);
                $published++;
            } catch (ValidationException) {
                continue;
            }
        }

        return redirect()->route('methods.drafts')
            ->with('status', $this->summarizeBulkAction($published, count($data['ids']) - $published, 'veröffentlicht'));
    }

    /**
     * Massenaktion Fertig -> Entwurf: öffnet zu jeder ausgewählten
     * veröffentlichten Methode einen Entwurf (wie der Bearbeiten-Knopf).
     * Der veröffentlichte Stand bleibt bis zum Veröffentlichen sichtbar.
     * Methoden mit fremdem, bereits bestehendem Entwurf werden übersprungen.
     */
    public function bulkOpenDraft(Request $request): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $opened = 0;

        foreach (Method::query()->whereIn('id', $data['ids'])->notArchived()->get() as $method) {
            if ($method->published === null) {
                continue;
            }

            try {
                $this->lifecycle->openDraft($method, $sub, $roles);
                $opened++;
            } catch (ForeignDraftException) {
                continue;
            }
        }

        return redirect()->route('methods.index')
            ->with('status', $this->summarizeBulkAction($opened, count($data['ids']) - $opened, 'als Entwurf geöffnet'));
    }

    /**
     * Einheitliche Statusmeldung für die beiden obigen Massenaktionen -
     * benennt übersprungene Auswahlen explizit, statt sie stillschweigend
     * zu ignorieren (die anfragende Person soll merken, wenn z. B. eine
     * bereits archivierte Methode in der Auswahl war).
     */
    private function summarizeBulkAction(int $done, int $skipped, string $verb): string
    {
        $summary = $done === 1 ? "1 Methode {$verb}." : "{$done} Methoden {$verb}.";

        if ($skipped > 0) {
            $summary .= $skipped === 1
                ? ' 1 Auswahl übersprungen (nicht mehr zutreffend).'
                : " {$skipped} Auswahlen übersprungen (nicht mehr zutreffend).";
        }

        return $summary;
    }

    public function unarchive(Request $request, Method $method): RedirectResponse
    {
        $this->ensureManager($this->roles($request));
        $this->lifecycle->unarchive($method);

        return back()->with('status', 'Wiederhergestellt.');
    }

    public function destroy(Request $request, Method $method): RedirectResponse
    {
        $this->ensureManager($this->roles($request));

        try {
            $this->lifecycle->delete($method);
        } catch (LogicException $e) {
            return back()->withErrors(['method' => $e->getMessage()]);
        }

        return redirect()->route('methods.index')->with('status', 'Endgültig gelöscht.');
    }

    public function restoreHistorical(Request $request, Method $method, MethodVersion $version): RedirectResponse
    {
        $sub = $this->sub($request);
        $this->ensureManager($this->roles($request));

        if ($version->method_id !== $method->id) {
            abort(404);
        }

        try {
            $this->lifecycle->restoreHistorical($version, $sub);
        } catch (LogicException $e) {
            return back()->withErrors(['version' => $e->getMessage()]);
        }

        return redirect()->route('methods.show', $method)->with('status', 'Als neue Veröffentlichung wiederhergestellt.');
    }

    /**
     * Bild-Upload fuer den Rich-Text-Editor (F-04). Liegt auf dem
     * `protected`-Disk (ausserhalb des Webroots, wie bestehende Anhaenge/
     * Historie, siehe config/filesystems.php) statt einem oeffentlichen
     * Pfad, da unangemeldete Besucher laut PROJECT_SPEC.md Abschnitt 2
     * ueberhaupt keine Methodeninhalte sehen duerfen - Bilder also ebenso
     * wenig direkt/unauthentifiziert erreichbar sein duerfen wie der Text
     * selbst. Ausgeliefert ausschliesslich ueber {@see showImage()}.
     */
    public function uploadImage(Request $request, Method $method): JsonResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);
        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);

        $request->validate([
            // 2 MB: fester Vorschlag fuer eingebettete Editor-Bilder (M03).
            // Das administrierbare Groessenlimit aus F-07 betrifft separate
            // Anhaenge und wird erst mit deren Umsetzung in M06 eingefuehrt.
            'image' => ['required', 'image', 'max:2048'],
        ]);

        $filename = (string) Str::uuid().'.'.$request->file('image')->extension();
        $request->file('image')->storeAs("methoden/{$method->id}/{$draft->id}", $filename, 'protected');

        return response()->json([
            'url' => route('methods.image', ['method' => $method, 'version' => $draft, 'filename' => $filename]),
        ]);
    }

    public function showImage(Request $request, Method $method, MethodVersion $version, string $filename): StreamedResponse
    {
        if ($version->method_id !== $method->id) {
            abort(404);
        }

        $roles = $this->roles($request);

        if ($version->isDraft()) {
            $this->ownedDraftOrAbort($method, $this->sub($request), $roles);
        } elseif ($version->isPublished() || ($version->isHistorical() && $version->isAccessible())) {
            if (RoleAuthorizer::contentAccess($roles) === RoleAuthorizer::ACCESS_NONE) {
                abort(403);
            }
        } else {
            abort(404);
        }

        $path = "methoden/{$method->id}/{$version->id}/{$filename}";

        if (! Storage::disk('protected')->exists($path)) {
            abort(404);
        }

        return Storage::disk('protected')->response($path);
    }

    public function releaseLock(Request $request, Method $method): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);

        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);
        $this->locks->release($draft);

        return redirect()->route('methods.index');
    }

    /** @return array<string, mixed> */
    private function presentVersion(MethodVersion $version, Method $method, ?string $lockToken = null): array
    {
        return [
            'methodId' => $method->id,
            'versionId' => $version->id,
            'status' => $version->status,
            'title' => $version->title,
            'shortDescription' => $version->short_description,
            'materialHtml' => $version->material_html,
            'materialNotRequired' => $version->material_not_required,
            'durchfuehrungHtml' => $version->durchfuehrung_html,
            'durationMinMinutes' => $version->duration_min_minutes,
            'durationMaxMinutes' => $version->duration_max_minutes,
            'groupSizeMin' => $version->group_size_min,
            'groupSizeMax' => $version->group_size_max,
            'groupSizeNoMax' => $version->group_size_no_max,
            'phaseId' => $version->phase_id,
            'phase' => $version->phase?->name,
            'methodTypeId' => $version->method_type_id,
            'methodType' => $version->methodType?->name,
            'location' => $version->location,
            'socialFormIds' => $version->socialForms()->pluck('social_forms.id'),
            'socialFormNames' => $version->socialForms()->pluck('social_forms.name'),
            'tagNames' => $version->tags()->pluck('tags.name'),
            'lockToken' => $lockToken,
            'lockExpiresAt' => $version->lock_expires_at?->toIso8601String(),
            'attachments' => $version->attachments->map(fn (MethodVersionAttachment $attachment) => [
                'id' => $attachment->id,
                'displayName' => $attachment->display_name,
                'originalFilename' => $attachment->original_filename,
                'sizeBytes' => $attachment->size_bytes,
                'extension' => $attachment->extension,
                'downloadUrl' => route('methods.attachments.download', [
                    'method' => $method,
                    'version' => $version,
                    'attachment' => $attachment,
                ]),
            ])->values(),
        ];
    }
}
