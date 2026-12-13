<?php

namespace App\Modules\Methods\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Support\InteractsWithPortalUser;
use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\MethodVersionAttachment;
use App\Modules\Methods\Services\AttachmentService;
use App\Modules\Methods\Support\InteractsWithDraftOwnership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * F-07 Anhänge (M06, PROJECT_SPEC.md Abschnitt 8). Upload/Benennung/
 * Entfernung nur auf dem eigenen (bzw. als Administration jedem)
 * aktiven Entwurf - Permission-Muster identisch zu
 * MethodController::ownedDraftOrAbort()/uploadImage(). Download für
 * jeden Stand, dessen Sichtbarkeitsregeln MethodController::showImage()
 * bereits für Editor-Bilder umsetzt (Entwurf: nur Eigentümer/-in bzw.
 * Administration; veröffentlicht/historisch: jede Person mit
 * Inhaltsrecht).
 */
class MethodAttachmentController extends Controller
{
    use InteractsWithDraftOwnership;
    use InteractsWithPortalUser;

    public function __construct(private readonly AttachmentService $attachments) {}

    public function store(Request $request, Method $method): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);
        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:51200'],
            'display_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->attachments->store($draft, $data['file'], $data['display_name'] ?? null, $sub);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Anhang hochgeladen.');
    }

    public function update(Request $request, Method $method, MethodVersionAttachment $attachment): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);
        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);

        if ($attachment->method_version_id !== $draft->id) {
            abort(404);
        }

        $data = $request->validate(['display_name' => ['required', 'string', 'max:255']]);

        try {
            $this->attachments->rename($attachment, $data['display_name']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Anhang umbenannt.');
    }

    public function destroy(Request $request, Method $method, MethodVersionAttachment $attachment): RedirectResponse
    {
        $sub = $this->sub($request);
        $roles = $this->roles($request);
        $this->ensureManager($roles);
        $draft = $this->ownedDraftOrAbort($method, $sub, $roles);

        if ($attachment->method_version_id !== $draft->id) {
            abort(404);
        }

        $this->attachments->delete($attachment);

        return back()->with('status', 'Anhang entfernt.');
    }

    public function download(Request $request, Method $method, MethodVersion $version, MethodVersionAttachment $attachment): StreamedResponse
    {
        if ($version->method_id !== $method->id || $attachment->method_version_id !== $version->id) {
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

        if (! Storage::disk('protected')->exists($attachment->stored_path)) {
            abort(404);
        }

        return Storage::disk('protected')->download(
            $attachment->stored_path,
            $this->downloadFilename($attachment),
        );
    }

    /**
     * Download-Dateiname: Bezeichnung + Endung, aber nicht doppelt,
     * falls die Person die Endung bereits selbst in die Bezeichnung
     * geschrieben hat (z. B. "Material.pdf").
     */
    private function downloadFilename(MethodVersionAttachment $attachment): string
    {
        $suffix = '.'.$attachment->extension;

        if (str_ends_with(strtolower($attachment->display_name), strtolower($suffix))) {
            return $attachment->display_name;
        }

        return $attachment->display_name.$suffix;
    }
}
