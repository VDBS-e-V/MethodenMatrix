<?php

namespace App\Modules\Auth\Support;

/**
 * Rollen-Vereinigungsprinzip für Inhaltsrechte (PROJECT_SPEC.md F-10,
 * SSO_CONTRACT.md "Rollenmapping im MVP"). Reine Entscheidungslogik ohne
 * Seiteneffekte; globale Konto-/Sitzungs-/Client-Sperren (gesperrtes Konto,
 * Portal nicht erreichbar, Client gesperrt) werden **vor** dem Aufruf dieser
 * Klasse durchgesetzt (Middleware), nicht hier noch einmal geprüft.
 *
 * `school` ist laut O19/DECISIONS.md bewusst **keine** MVP-Rolle und wird
 * hier nicht als bekannte Rolle behandelt, selbst wenn das Portal sie
 * irrtümlich im `roles`-Claim lieferte.
 */
final class RoleAuthorizer
{
    public const ACCESS_NONE = 'none';

    public const ACCESS_READ = 'read';

    public const ACCESS_MANAGE = 'manage';

    private const MVP_ROLES = ['administration', 'coordination', 'education_coordination', 'team'];

    /**
     * Höchstes Inhaltsrecht aus allen aktiven Rollen nach dem
     * Vereinigungsprinzip. Unbekannte Rollen (inkl. `school`) tragen nichts
     * bei; keine bekannte MVP-Rolle ergibt `ACCESS_NONE`.
     *
     * @param  list<string>  $roles
     */
    public static function contentAccess(array $roles): string
    {
        $known = array_values(array_intersect($roles, self::MVP_ROLES));

        if ($known === []) {
            return self::ACCESS_NONE;
        }

        if (in_array('administration', $known, true) || in_array('coordination', $known, true) || in_array('education_coordination', $known, true)) {
            return self::ACCESS_MANAGE;
        }

        // Nur 'team' übrig (und ggf. unbekannte Rollen, die nichts beitragen).
        return self::ACCESS_READ;
    }

    /**
     * Fremde Entwürfe (nicht der eigene) ausschließlich für `administration`
     * (SSO_CONTRACT.md: "Fremde Entwürfe ausschließlich administration").
     *
     * @param  list<string>  $roles
     */
    public static function canManageForeignDrafts(array $roles): bool
    {
        return in_array('administration', $roles, true);
    }

    /**
     * Qualifikationskatalog (`GET /api/v1/qualifications`) ist Verwaltungsrollen
     * vorbehalten (SSO_CONTRACT.md: "nur für aktuell Verwaltungsberechtigte").
     *
     * @param  list<string>  $roles
     */
    public static function canAccessQualificationCatalog(array $roles): bool
    {
        return array_intersect($roles, ['administration', 'coordination', 'education_coordination']) !== [];
    }
}
