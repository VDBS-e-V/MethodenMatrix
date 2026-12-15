<?php

namespace Tests\Feature\Management;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-05 Zentrale Verwaltungsübersicht (M04, PROJECT_SPEC.md Abschnitt 6):
 * Zählungen, Sichtbarkeit der Entwürfe (eigene vs. alle für
 * Administration, exakt wie bei MethodController::drafts()), und die
 * einzige Stelle, an der archivierte Methoden verwaltbar sind.
 */
class ManagementOverviewTest extends TestCase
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

    public function test_team_role_cannot_access_overview_or_archive(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/verwaltung')->assertForbidden();
        $this->get('/verwaltung/archiv')->assertForbidden();
    }

    public function test_overview_shows_correct_counts(): void
    {
        // Phase_id explizit auf dieselbe Phase gesetzt, statt den
        // MethodVersion-Factory-Default (eine neue Phase je Aufruf) zu
        // nutzen - sonst waere counts.phases nicht mehr deterministisch.
        $phase = Phase::factory()->create();
        Phase::factory()->count(2)->create();
        WorkshopSeries::factory()->count(2)->create();

        $publishedMethod = Method::factory()->create();
        MethodVersion::factory()->published()->for($publishedMethod)->create(['phase_id' => $phase->id]);

        $draftMethod = Method::factory()->create();
        MethodVersion::factory()->for($draftMethod)->create(['created_by' => 'sub-coord', 'phase_id' => $phase->id]);

        $archivedMethod = Method::factory()->archived()->create();
        MethodVersion::factory()->published()->for($archivedMethod)->create(['phase_id' => $phase->id]);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page
            ->component('Management/Index')
            ->where('counts.methods', 2) // nicht-archiviert: publishedMethod + draftMethod
            ->where('counts.drafts', 1)
            ->where('counts.workshopSeries', 2)
            ->where('counts.phases', 3)
            ->where('counts.archivedMethods', 1)
        );
    }

    public function test_draft_count_shows_only_own_drafts_for_non_administration(): void
    {
        $ownMethod = Method::factory()->create();
        MethodVersion::factory()->for($ownMethod)->create(['created_by' => 'sub-coord']);

        $foreignMethod = Method::factory()->create();
        MethodVersion::factory()->for($foreignMethod)->create(['created_by' => 'sub-other']);

        $this->loginAsPortalUser('sub-coord', ['coordination']);
        $this->get('/verwaltung')->assertInertia(fn ($page) => $page->where('counts.drafts', 1));

        $this->changePortalUserRoles('sub-admin', ['administration']);
        $this->get('/verwaltung')->assertInertia(fn ($page) => $page->where('counts.drafts', 2));
    }

    public function test_recently_edited_excludes_archived_and_maps_status(): void
    {
        $published = Method::factory()->create();
        MethodVersion::factory()->published()->for($published)->create(['title' => 'Veroeffentlichte Methode']);

        $draft = Method::factory()->create();
        MethodVersion::factory()->for($draft)->create(['title' => 'Entwurfsmethode', 'created_by' => 'sub-admin']);

        $archived = Method::factory()->archived()->create();
        MethodVersion::factory()->published()->for($archived)->create(['title' => 'Archivierte Methode']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page
            ->has('recentlyEdited', 2)
            ->where('recentlyEdited', fn ($entries) => collect($entries)->pluck('title')->sort()->values()->all() === [
                'Entwurfsmethode', 'Veroeffentlichte Methode',
            ])
            ->where('recentlyEdited', fn ($entries) => collect($entries)->firstWhere('title', 'Entwurfsmethode')['status'] === 'Entwurf')
            ->where('recentlyEdited', fn ($entries) => collect($entries)->firstWhere('title', 'Veroeffentlichte Methode')['status'] === 'Veroeffentlicht')
        );
    }

    /**
     * Regression (2026-12-15): ein per "+ Neue Methode" frisch angelegter
     * Entwurf (MethodLifecycleService::createWithDraft()) hat noch keinen
     * Titel (`title` ist auf method_versions nullable) - sobald ein
     * solcher Entwurf in der "Zuletzt bearbeitet"-Liste auftaucht, warf
     * ManagementController::titleFor() zuvor einen TypeError
     * ("Return value must be of type string, null returned"), weil der
     * Rückfall auf '(ohne Titel)' - anders als in MethodController::
     * drafts() - gefehlt hat.
     */
    public function test_recently_edited_falls_back_to_placeholder_for_titleless_draft(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->for($method)->create(['title' => null, 'created_by' => 'sub-admin']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page
            ->has('recentlyEdited', 1)
            ->where('recentlyEdited.0.title', '(ohne Titel)')
        );
    }

    public function test_archived_methods_list_and_unarchive_flow(): void
    {
        $method = Method::factory()->archived()->create();
        MethodVersion::factory()->published()->for($method)->create(['title' => 'Alte Methode']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get('/verwaltung/archiv')->assertInertia(fn ($page) => $page
            ->component('Management/Archived')
            ->has('methods', 1)
            ->where('methods.0.title', 'Alte Methode')
        );

        $this->post("/methoden/{$method->id}/wiederherstellen")->assertSessionHasNoErrors();

        $this->assertDatabaseHas('methods', ['id' => $method->id, 'archived_at' => null]);
        $this->get('/verwaltung/archiv')->assertInertia(fn ($page) => $page->has('methods', 0));
    }

    public function test_archived_methods_list_falls_back_to_draft_title_when_no_published_version_exists(): void
    {
        $method = Method::factory()->archived()->create();
        MethodVersion::factory()->for($method)->create(['title' => 'Nur Entwurf', 'created_by' => 'sub-admin']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get('/verwaltung/archiv')->assertInertia(fn ($page) => $page
            ->where('methods.0.title', 'Nur Entwurf')
        );
    }

    /** Regression (2026-12-15), siehe Begründung oben, hier für den Archiv-Pfad. */
    public function test_archived_methods_list_falls_back_to_placeholder_for_titleless_draft(): void
    {
        $method = Method::factory()->archived()->create();
        MethodVersion::factory()->for($method)->create(['title' => null, 'created_by' => 'sub-admin']);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->get('/verwaltung/archiv')->assertInertia(fn ($page) => $page
            ->where('methods.0.title', '(ohne Titel)')
        );
    }

    /** F-07 Anhänge (M06): einziges administrierbares Größenlimit. */
    public function test_administration_can_update_attachment_size_limit(): void
    {
        $this->loginAsPortalUser('sub-admin', ['administration']);

        // JSON-Kodierung lässt ganzzahlige Floats ohne Nachkommastellen (z.B. 10.0 -> 10) ankommen,
        // daher wird hier numerisch statt typstreng verglichen.
        $this->get('/verwaltung')->assertInertia(fn ($page) => $page->where('attachmentMaxSizeMb', fn ($value) => (float) $value === 10.0));

        $this->put('/verwaltung/anhang-groessenlimit', ['max_size_mb' => 5])->assertSessionHasNoErrors();

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page->where('attachmentMaxSizeMb', fn ($value) => (float) $value === 5.0));
    }

    public function test_team_role_cannot_update_attachment_size_limit(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->put('/verwaltung/anhang-groessenlimit', ['max_size_mb' => 5])->assertForbidden();
    }

    public function test_attachment_size_limit_above_fifty_mb_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-admin', ['administration']);

        $this->put('/verwaltung/anhang-groessenlimit', ['max_size_mb' => 51])->assertSessionHasErrors('max_size_mb');
    }
}
