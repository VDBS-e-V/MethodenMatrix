<?php

namespace App\Modules\ReferenceData\Services;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\PhasePreference;
use App\Modules\ReferenceData\Models\SocialForm;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * F-09 zentrale Verwaltung von Phasen und Sozialformen (M04,
 * PROJECT_SPEC.md Abschnitt 10). Nur fuer Verwaltungsrollen
 * (RoleAuthorizer::ACCESS_MANAGE) – die Rollenpruefung selbst erfolgt im
 * Controller (gleiches Muster wie MethodController::ensureManager()),
 * dieser Service kennt keine Rollen.
 */
class ReferenceDataService
{
    public function createPhase(string $name): Phase
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name der Phase darf nicht leer sein.');
        }

        if (Phase::query()->where('name', $name)->exists()) {
            throw new LogicException('Es gibt bereits eine Phase mit diesem Namen.');
        }

        $nextOrder = (int) (Phase::query()->max('sort_order') ?? 0) + 1;

        return Phase::query()->create([
            'name' => $name,
            'sort_order' => $nextOrder,
        ]);
    }

    public function renamePhase(Phase $phase, string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name der Phase darf nicht leer sein.');
        }

        if (Phase::query()->where('name', $name)->where('id', '!=', $phase->id)->exists()) {
            throw new LogicException('Es gibt bereits eine Phase mit diesem Namen.');
        }

        // Position bleibt unveraendert (PROJECT_SPEC.md: "Phase umbenannt
        // → Position bleibt unverändert", Testfall M04-A06) – reines
        // Umbenennen, `sort_order` wird hier nicht angefasst.
        $phase->update(['name' => $name]);
    }

    /**
     * Zentrale Umsortierung. Ueberschreibt bewusst **nicht** die
     * persoenlichen Reihenfolgen (PhasePreference bleibt unberuehrt) –
     * PROJECT_SPEC.md Abschnitt 10, Testfall M04-A06: "Zentrale
     * Reihenfolge ändern → persönlich unverändert". Da persoenliche
     * Reihenfolgen ausschliesslich ueber Phasen-IDs referenzieren (nicht
     * ueber Positionen), ist das automatisch der Fall.
     *
     * @param  list<int>  $orderedPhaseIds  Muss exakt die Menge aller
     *                                      aktuell existierenden Phasen-IDs sein.
     */
    public function reorderPhases(array $orderedPhaseIds): void
    {
        $existingIds = Phase::query()->pluck('id')->all();

        sort($existingIds);
        $sortedGiven = $orderedPhaseIds;
        sort($sortedGiven);

        if ($existingIds !== $sortedGiven) {
            throw new LogicException('Die Reihenfolge muss genau alle vorhandenen Phasen genau einmal enthalten.');
        }

        DB::transaction(function () use ($orderedPhaseIds): void {
            foreach ($orderedPhaseIds as $index => $phaseId) {
                Phase::query()->where('id', $phaseId)->update(['sort_order' => $index + 1]);
            }
        });
    }

    /**
     * Phasen duerfen nur geloescht werden, wenn kein Methodenstand
     * (Entwurf, veroeffentlicht oder historisch) mehr darauf verweist
     * (PROJECT_SPEC.md Abschnitt 6/10; `method_versions.phase_id` ist
     * ausserdem per `restrictOnDelete()` DB-seitig abgesichert, siehe
     * Migration). Nach zulaessigem Loeschen wird die Phase zusaetzlich
     * aus allen persoenlichen Reihenfolgen entfernt (M04-A06: "zulässig
     * gelöscht → wird aus persönlicher Reihenfolge entfernt").
     *
     * @throws LogicException
     */
    public function deletePhase(Phase $phase): void
    {
        $inUse = MethodVersion::query()->where('phase_id', $phase->id)->exists();

        if ($inUse) {
            throw new LogicException('Die Phase wird noch von mindestens einem Methodenstand verwendet und kann nicht gelöscht werden.');
        }

        DB::transaction(function () use ($phase): void {
            $phase->delete();

            /** @var PhasePreference $preference */
            foreach (PhasePreference::query()->cursor() as $preference) {
                /** @var list<int> $storedOrder */
                $storedOrder = array_map('intval', (array) $preference->phase_order);
                $order = array_values(array_filter(
                    $storedOrder,
                    static fn (int $id): bool => $id !== $phase->id,
                ));

                if ($order !== $storedOrder) {
                    $preference->update(['phase_order' => $order]);
                }
            }
        });
    }

    public function createSocialForm(string $name): SocialForm
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name der Sozialform darf nicht leer sein.');
        }

        if (SocialForm::query()->where('name', $name)->exists()) {
            throw new LogicException('Es gibt bereits eine Sozialform mit diesem Namen.');
        }

        return SocialForm::query()->create(['name' => $name]);
    }

    public function renameSocialForm(SocialForm $socialForm, string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name der Sozialform darf nicht leer sein.');
        }

        if (SocialForm::query()->where('name', $name)->where('id', '!=', $socialForm->id)->exists()) {
            throw new LogicException('Es gibt bereits eine Sozialform mit diesem Namen.');
        }

        $socialForm->update(['name' => $name]);
    }

    /**
     * Sozialformen duerfen nur geloescht werden, wenn kein Methodenstand
     * mehr darauf verweist (PROJECT_SPEC.md Abschnitt 6/10; die
     * Pivot-Tabelle `method_version_social_form` ist zusaetzlich per
     * `restrictOnDelete()` DB-seitig abgesichert).
     *
     * @throws LogicException
     */
    public function deleteSocialForm(SocialForm $socialForm): void
    {
        $inUse = DB::table('method_version_social_form')
            ->where('social_form_id', $socialForm->id)
            ->exists();

        if ($inUse) {
            throw new LogicException('Die Sozialform wird noch von mindestens einem Methodenstand verwendet und kann nicht gelöscht werden.');
        }

        $socialForm->delete();
    }

    public function createMethodType(string $name): MethodType
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name des Methodentyps darf nicht leer sein.');
        }

        if (MethodType::query()->where('name', $name)->exists()) {
            throw new LogicException('Es gibt bereits einen Methodentyp mit diesem Namen.');
        }

        return MethodType::query()->create(['name' => $name]);
    }

    public function renameMethodType(MethodType $methodType, string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new LogicException('Der Name des Methodentyps darf nicht leer sein.');
        }

        if (MethodType::query()->where('name', $name)->where('id', '!=', $methodType->id)->exists()) {
            throw new LogicException('Es gibt bereits einen Methodentyp mit diesem Namen.');
        }

        $methodType->update(['name' => $name]);
    }

    /**
     * Methodentypen duerfen nur geloescht werden, wenn kein Methodenstand
     * mehr darauf verweist (`method_versions.method_type_id` ist
     * ausserdem per `restrictOnDelete()` DB-seitig abgesichert, siehe
     * Migration) - gleiches Prinzip wie bei Phase/SocialForm, obwohl der
     * Methodentyp selbst kein Pflichtfeld ist.
     *
     * @throws LogicException
     */
    public function deleteMethodType(MethodType $methodType): void
    {
        $inUse = MethodVersion::query()->where('method_type_id', $methodType->id)->exists();

        if ($inUse) {
            throw new LogicException('Der Methodentyp wird noch von mindestens einem Methodenstand verwendet und kann nicht gelöscht werden.');
        }

        $methodType->delete();
    }
}
