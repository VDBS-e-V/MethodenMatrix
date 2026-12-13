<?php

namespace App\Modules\Methods\Support;

use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;

/**
 * Entwurfseigentum ("fremder Entwurf", PROJECT_SPEC.md Abschnitt 4):
 * gemeinsam von MethodController und MethodAttachmentController
 * genutzt (M06 extrahiert die zuvor nur in MethodController vorhandene
 * Prüfung hierher, statt sie ein zweites Mal zu duplizieren).
 */
trait InteractsWithDraftOwnership
{
    private function ownedDraftOrAbort(Method $method, string $sub, array $roles): MethodVersion
    {
        $draft = $method->versions()->where('status', MethodVersion::STATUS_DRAFT)->first();

        if ($draft === null) {
            abort(404);
        }

        if ($draft->created_by !== $sub && ! RoleAuthorizer::canManageForeignDrafts($roles)) {
            abort(404);
        }

        return $draft;
    }
}
