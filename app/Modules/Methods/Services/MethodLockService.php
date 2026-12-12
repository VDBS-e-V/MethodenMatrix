<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Exceptions\LockConflictException;
use App\Modules\Methods\Models\MethodVersion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Bearbeitungssperre pro Entwurf mit automatischem Ablauf bei Inaktivitaet
 * und serverseitigem Konfliktschutz auch nach Ablauf der Sperre
 * (PROJECT_SPEC.md Abschnitt 5, "Umsetzungsvorschlag M03
 * Sperre/Eigentuemerschaft"). Getrennt von der Eigentuemerschaftspruefung
 * ("fremder Entwurf", siehe RoleAuthorizer::canManageForeignDrafts()/
 * MethodLifecycleService): diese Klasse schuetzt ausschliesslich vor dem
 * stillen Ueberschreiben zwischen zwei (legitimen) Bearbeitungssitzungen
 * derselben Person oder nach Admin-Uebernahme, z. B. zwei offenen Tabs
 * oder einer Rueckkehr nach Sitzungsablauf.
 */
final class MethodLockService
{
    /**
     * Sperre fuer die angegebene Person erwerben bzw. uebernehmen. Schlaegt
     * fehl, wenn eine andere Person die Sperre gerade aktiv (nicht
     * abgelaufen) haelt und kein Admin-Override vorliegt.
     *
     * @return array{token: string, expires_at: Carbon}
     */
    public function acquire(MethodVersion $draft, string $portalUserSub, bool $allowOverride = false): array
    {
        if ($draft->hasActiveLock() && $draft->locked_by !== $portalUserSub && ! $allowOverride) {
            throw new LockConflictException('Dieser Entwurf wird gerade in einer anderen Sitzung bearbeitet.');
        }

        $token = (string) Str::uuid();
        $expiresAt = now()->addMinutes(MethodVersion::LOCK_TIMEOUT_MINUTES);

        $draft->forceFill([
            'locked_by' => $portalUserSub,
            'lock_token' => $token,
            'locked_at' => now(),
            'lock_expires_at' => $expiresAt,
        ])->save();

        return ['token' => $token, 'expires_at' => $expiresAt];
    }

    /**
     * Vorgelegten Token gegen den aktuell gueltigen pruefen. Wirft bei
     * Abweichung (eine andere Sitzung hat die Sperre inzwischen
     * uebernommen), unabhaengig davon, ob die eigene Sperre selbst noch
     * nicht abgelaufen war - der Token ist die allein massgebliche Quelle
     * der Wahrheit fuer Konflikte, nicht die Ablaufzeit.
     */
    public function assertTokenValid(MethodVersion $draft, string $token): void
    {
        if ($draft->lock_token === null || ! hash_equals($draft->lock_token, $token)) {
            throw new LockConflictException;
        }
    }

    /**
     * Sperre nach erfolgreicher Aktion verlaengern (Autosave/Speichern).
     * Muss nach {@see assertTokenValid()} aufgerufen werden.
     */
    public function renew(MethodVersion $draft): void
    {
        $draft->forceFill([
            'locked_at' => now(),
            'lock_expires_at' => now()->addMinutes(MethodVersion::LOCK_TIMEOUT_MINUTES),
        ])->save();
    }

    /**
     * Sperre freigeben (Abbrechen/Verwerfen/Veroeffentlichen). `$token`
     * optional: bei Admin-Zwangsfreigabe ohne eigenen Token.
     */
    public function release(MethodVersion $draft, ?string $token = null): void
    {
        if ($token !== null) {
            $this->assertTokenValid($draft, $token);
        }

        $draft->forceFill([
            'locked_by' => null,
            'lock_token' => null,
            'locked_at' => null,
            'lock_expires_at' => null,
        ])->save();
    }
}
