<?php

namespace Tests\Unit\Auth;

use App\Modules\Auth\Support\RoleAuthorizer;
use Tests\TestCase;

/**
 * M02-E01: testet das in SSO_CONTRACT.md ("Rollenmapping im MVP")
 * verbindlich festgelegte Vereinigungsprinzip für jede dort genannte
 * Rollenkombination, sowie die gesonderten Zugriffsregeln für fremde
 * Entwürfe und den Qualifikationskatalog. `school` wird dabei absichtlich
 * NIE als bekannte Rolle behandelt (DECISIONS.md O19) – auch nicht in
 * Kombination mit anderen Rollen.
 *
 * Reine Entscheidungslogik ohne Seiteneffekte: globale Konto-/Sitzungs-/
 * Clientsperren werden bereits vor Aufruf dieser Klasse durchgesetzt
 * (RequiresPortalSession) und hier bewusst nicht erneut geprüft.
 */
class RoleAuthorizerTest extends TestCase
{
    public function test_no_roles_grants_no_content_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_NONE, RoleAuthorizer::contentAccess([]));
    }

    public function test_unknown_roles_alone_grant_no_content_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_NONE, RoleAuthorizer::contentAccess(['irgendwas-unbekanntes']));
    }

    /**
     * `school` ist laut SSO_CONTRACT.md "(noch) keine MVP-Rolle" und daher
     * bei keiner Kombination zu behandeln wie eine echte MVP-Rolle –
     * insbesondere nicht raffiniert als Sonderfall "nur mit team" zu lesen
     * erlauben, da das Portal diesen Claim theoretisch schon liefern
     * könnte, bevor school regulär eingeführt wird (O18).
     */
    public function test_school_alone_grants_no_content_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_NONE, RoleAuthorizer::contentAccess(['school']));
    }

    public function test_team_alone_grants_read_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_READ, RoleAuthorizer::contentAccess(['team']));
    }

    /**
     * SSO_CONTRACT.md-Tabelle: `team` + `school` ⇒ Lesen. Da `school`
     * keine bekannte Rolle ist, traegt sie nichts zur Vereinigung bei;
     * das Ergebnis bleibt bei "Lesen" allein durch `team`.
     */
    public function test_team_combined_with_school_still_only_grants_read_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_READ, RoleAuthorizer::contentAccess(['team', 'school']));
    }

    public function test_coordination_alone_grants_manage_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_MANAGE, RoleAuthorizer::contentAccess(['coordination']));
    }

    public function test_education_coordination_alone_grants_manage_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_MANAGE, RoleAuthorizer::contentAccess(['education_coordination']));
    }

    public function test_administration_alone_grants_manage_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_MANAGE, RoleAuthorizer::contentAccess(['administration']));
    }

    /** SSO_CONTRACT.md-Tabelle: `team` + `coordination` ⇒ Inhaltsverwaltung. */
    public function test_team_combined_with_coordination_grants_manage_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_MANAGE, RoleAuthorizer::contentAccess(['team', 'coordination']));
    }

    /** SSO_CONTRACT.md-Tabelle: `coordination` + `education_coordination` ⇒ unveränderte Inhaltsverwaltung. */
    public function test_coordination_combined_with_education_coordination_grants_manage_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_MANAGE, RoleAuthorizer::contentAccess(['coordination', 'education_coordination']));
    }

    /** SSO_CONTRACT.md-Tabelle: `coordination` + `administration` ⇒ Adminrechte. */
    public function test_coordination_combined_with_administration_grants_manage_access(): void
    {
        $this->assertSame(RoleAuthorizer::ACCESS_MANAGE, RoleAuthorizer::contentAccess(['coordination', 'administration']));
    }

    public function test_unknown_roles_alongside_known_roles_do_not_change_the_result(): void
    {
        $this->assertSame(
            RoleAuthorizer::ACCESS_READ,
            RoleAuthorizer::contentAccess(['team', 'irgendwas-unbekanntes'])
        );
        $this->assertSame(
            RoleAuthorizer::ACCESS_MANAGE,
            RoleAuthorizer::contentAccess(['administration', 'irgendwas-unbekanntes'])
        );
    }

    public function test_only_administration_can_manage_foreign_drafts(): void
    {
        $this->assertTrue(RoleAuthorizer::canManageForeignDrafts(['administration']));
        $this->assertTrue(RoleAuthorizer::canManageForeignDrafts(['administration', 'team']));

        $this->assertFalse(RoleAuthorizer::canManageForeignDrafts(['coordination']));
        $this->assertFalse(RoleAuthorizer::canManageForeignDrafts(['education_coordination']));
        $this->assertFalse(RoleAuthorizer::canManageForeignDrafts(['team']));
        $this->assertFalse(RoleAuthorizer::canManageForeignDrafts([]));
    }

    public function test_only_management_roles_can_access_qualification_catalog(): void
    {
        $this->assertTrue(RoleAuthorizer::canAccessQualificationCatalog(['administration']));
        $this->assertTrue(RoleAuthorizer::canAccessQualificationCatalog(['coordination']));
        $this->assertTrue(RoleAuthorizer::canAccessQualificationCatalog(['education_coordination']));

        $this->assertFalse(RoleAuthorizer::canAccessQualificationCatalog(['team']));
        $this->assertFalse(RoleAuthorizer::canAccessQualificationCatalog(['school']));
        $this->assertFalse(RoleAuthorizer::canAccessQualificationCatalog([]));
    }
}
