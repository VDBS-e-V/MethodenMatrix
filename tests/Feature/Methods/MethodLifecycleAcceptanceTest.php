<?php

namespace Tests\Feature\Methods;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * M03 "Methodenverwaltung": Abnahmekriterien aus docs/ACCEPTANCE_TESTS.md
 * (Abschnitt M03/M04) und docs/OPEN_QUESTIONS.md O09/O10 - siehe
 * docs/DECISIONS.md fuer die zugrunde liegenden Festlegungen (Sperr-Timeout,
 * 60-Tage-Historie, Wiederherstellung als neue Veroeffentlichung,
 * Nichtoffenlegung fremder Entwuerfe).
 */
class MethodLifecycleAcceptanceTest extends TestCase
{
    use ActsAsPortalUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        $this->fakePortal();
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    /**
     * Ein fremder Entwurf (nicht administration) darf nicht nur nicht
     * geoeffnet werden - seine Existenz darf auch nicht erkennbar sein:
     * 404, nicht 403 (SSO_CONTRACT.md / docs/OPEN_QUESTIONS.md O09).
     */
    public function test_foreign_draft_is_hidden_as_not_found_for_non_admin(): void
    {
        $owner = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($owner)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-other', ['coordination']);

        $response = $this->get("/methoden/{$owner->id}/bearbeiten");

        $response->assertNotFound();
    }

    /**
     * Administration darf einen fremden Entwurf oeffnen - verliert die
     * Person diese Rolle (serverseitig pro Anfrage frisch geprueft, kein
     * Cache), muss derselbe Zugriff beim naechsten Versuch wieder als 404
     * erscheinen, nicht als stiller Durchlass ueber einen alten Zustand.
     */
    public function test_admin_can_open_foreign_draft_but_loses_access_immediately_after_role_revocation(): void
    {
        $owner = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($owner)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get("/methoden/{$owner->id}/bearbeiten")->assertOk();

        // Herabgestuft auf 'coordination': behaelt die allgemeine
        // Verwaltungsberechtigung (ACCESS_MANAGE), verliert aber das
        // Fremdentwurfsrecht, das 'administration' vorbehalten ist.
        $this->changePortalUserRoles('sub-admin', ['coordination']);

        $this->get("/methoden/{$owner->id}/bearbeiten")->assertNotFound();
    }

    /**
     * Veroeffentlichen mehrfach hintereinander: der jeweils vorherige
     * veroeffentlichte Stand wird historisch mit 60 Tagen Aufbewahrung,
     * bleibt aber unter den wiederherstellbaren Stnden auffindbar.
     */
    public function test_publishing_again_retains_previous_version_as_restorable_history_for_sixty_days(): void
    {
        $this->loginAsPortalUser('sub-author', ['coordination']);

        $phase = Phase::factory()->create();
        $socialForm = SocialForm::factory()->create();

        $method = $this->createAndPublish('sub-author', $phase, $socialForm, 'Erste Fassung');

        // edit() oeffnet bei Bedarf automatisch einen neuen Entwurf aus dem
        // aktuell veroeffentlichten Stand (MethodLifecycleService::openDraft()) -
        // es gibt bewusst keine eigene Route nur zum "Entwurf eroeffnen".
        $this->publishNewDraft($method, $phase, $socialForm, 'Zweite Fassung');

        $method->refresh();
        $historical = $method->historicalVersions()->first();

        $this->assertNotNull($historical);
        $this->assertSame('Erste Fassung', $historical->title);
        $this->assertTrue($historical->retire_at->isBetween(now()->addDays(59), now()->addDays(61)));
        $this->assertTrue($historical->isAccessible());

        $editPage = $this->get("/methoden/{$method->id}/bearbeiten");
        $editPage->assertOk();
        $editPage->assertInertia(fn ($page) => $page->where('history.0.title', 'Erste Fassung'));
    }

    /**
     * Ein historischer Stand, dessen 60-Tage-Frist bereits abgelaufen ist,
     * gilt als nicht mehr zugreifbar/wiederherstellbar.
     */
    public function test_expired_historical_version_is_not_accessible_or_restorable(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-author']);
        $expired = MethodVersion::factory()->for($method)->expiredHistorical()->create([
            'created_by' => 'sub-author',
            'updated_by' => 'sub-author',
        ]);
        MethodVersion::factory()->for($method)->published()->create([
            'created_by' => 'sub-author',
            'updated_by' => 'sub-author',
        ]);

        $this->assertFalse($expired->fresh()->isAccessible());

        $this->loginAsPortalUser('sub-author', ['coordination']);

        $response = $this->post("/methoden/{$method->id}/historie/{$expired->id}/wiederherstellen");

        // Kein 404 (das ist dem Fremdentwurf-Nichtoffenbarungsfall
        // vorbehalten): abgelaufene Historie ist ein normaler
        // Geschaeftsregel-Fehler, analog zu den anderen LogicException-
        // Catches in MethodController (back()->withErrors()).
        $response->assertRedirect();
        $response->assertSessionHasErrors('version');
        $this->assertFalse($expired->fresh()->isAccessible());
    }

    /**
     * Entwuerfe duerfen unvollstaendig gespeichert werden; erst beim
     * Veroeffentlichen greift die Pflichtfeldpruefung (PROJECT_SPEC.md
     * Abschnitt 5/6).
     */
    public function test_incomplete_draft_can_be_saved_but_not_published(): void
    {
        $this->loginAsPortalUser('sub-author', ['coordination']);

        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', 'sub-author')->firstOrFail();
        $draft = $method->draft;

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        // Nur Titel, sonst nichts - bewusst unvollstaendig.
        $save = $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => 'Nur ein Titel',
        ]);
        $save->assertSessionDoesntHaveErrors();
        $this->assertSame('Nur ein Titel', $draft->fresh()->title);
        $this->assertSame(MethodVersion::STATUS_DRAFT, $draft->fresh()->status);

        $publish = $this->post("/methoden/{$method->id}/entwurf/veroeffentlichen");
        $publish->assertSessionHasErrors();
        $this->assertSame(MethodVersion::STATUS_DRAFT, $draft->fresh()->status);
    }

    /**
     * Ein veraltetes Sperr-Token (jemand anderes haelt die Sperre
     * inzwischen) wird beim Speichern abgelehnt, statt die fremde Aenderung
     * still zu ueberschreiben - auch nachdem das urspruengliche Token
     * technisch bereits abgelaufen waere (PROJECT_SPEC.md Abschnitt 5).
     */
    public function test_stale_lock_token_is_rejected_instead_of_silently_overwriting(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-author']);
        $draft = MethodVersion::factory()->for($method)->create([
            'created_by' => 'sub-author',
            'updated_by' => 'sub-author',
            'locked_by' => 'sub-author',
            'lock_token' => 'first-token',
            'locked_at' => now(),
            'lock_expires_at' => now()->subMinute(), // bereits abgelaufen
        ]);

        // Jemand anderes (z. B. administration) hat die Sperre seither neu
        // uebernommen - neues Token.
        $draft->update(['locked_by' => 'sub-other', 'lock_token' => 'second-token', 'lock_expires_at' => now()->addMinutes(15)]);

        $this->loginAsPortalUser('sub-author', ['coordination']);

        $response = $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => 'first-token',
            'title' => 'Ueberschrieben?',
        ]);

        $response->assertSessionHasErrors('lock');
        $this->assertNotSame('Ueberschrieben?', $draft->fresh()->title);
    }

    private function createAndPublish(string $sub, Phase $phase, SocialForm $socialForm, string $title): Method
    {
        $this->post('/methoden')->assertRedirect();
        $method = Method::where('created_by', $sub)->latest('id')->firstOrFail();

        $this->publishNewDraft($method, $phase, $socialForm, $title);

        return $method;
    }

    private function publishNewDraft(Method $method, Phase $phase, SocialForm $socialForm, string $title): void
    {
        $draft = $method->fresh()->draft;

        $edit = $this->get("/methoden/{$method->id}/bearbeiten");
        $lockToken = $edit->viewData('page')['props']['method']['lockToken'];

        $this->patch("/methoden/{$method->id}/entwurf", [
            'lock_token' => $lockToken,
            'title' => $title,
            'material_not_required' => true,
            'durchfuehrung_html' => '<p>Durchfuehrung</p>',
            'duration_min_minutes' => 15,
            'duration_max_minutes' => 30,
            'group_size_min' => 4,
            'group_size_no_max' => true,
            'phase_id' => $phase->id,
            'social_form_ids' => [$socialForm->id],
        ])->assertSessionDoesntHaveErrors();

        $this->post("/methoden/{$method->id}/entwurf/veroeffentlichen")->assertSessionDoesntHaveErrors();
    }
}
