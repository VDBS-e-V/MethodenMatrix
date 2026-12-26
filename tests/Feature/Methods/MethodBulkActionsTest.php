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
 * Massenverwaltung (2026-12-26, auf Wunsch des Projektverantwortlichen
 * ergänzt): Mehrfachauswahl auf Methods/Index.jsx (bisher nur für das
 * Sammel-PDF, EXPORT_CONTRACT.md Abschnitt 2) bzw. Methods/Drafts.jsx
 * (neu) jeweils zusätzlich für eine echte Verwaltungsaktion nutzbar -
 * "Ausgewählte archivieren" bzw. "Ausgewählte verwerfen". Beide Routen
 * teilen das Teilfehlschlag-Prinzip (nicht mehr zutreffende IDs werden
 * übersprungen, nicht die gesamte Anfrage abgebrochen) analog zum
 * bestehenden Sammel-PDF/Import.
 */
class MethodBulkActionsTest extends TestCase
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

    public function test_bulk_archive_archives_all_selected_published_methods(): void
    {
        $a = Method::factory()->create();
        MethodVersion::factory()->published()->for($a)->create();
        $b = Method::factory()->create();
        MethodVersion::factory()->published()->for($b)->create();

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/methoden/massenaktionen/archivieren', ['ids' => [$a->id, $b->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '2 Methoden archiviert.');

        $this->assertNotNull($a->fresh()->archived_at);
        $this->assertNotNull($b->fresh()->archived_at);
    }

    public function test_bulk_archive_skips_already_archived_or_unknown_ids_without_failing(): void
    {
        $archivable = Method::factory()->create();
        MethodVersion::factory()->published()->for($archivable)->create();
        $alreadyArchived = Method::factory()->create(['archived_at' => now()]);
        MethodVersion::factory()->published()->for($alreadyArchived)->create();

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/methoden/massenaktionen/archivieren', [
            'ids' => [$archivable->id, $alreadyArchived->id, 999999],
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '1 Methode archiviert. 2 Auswahlen übersprungen (nicht mehr zutreffend).');

        $this->assertNotNull($archivable->fresh()->archived_at);
    }

    public function test_bulk_archive_requires_manager_role(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create();

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/methoden/massenaktionen/archivieren', ['ids' => [$method->id]])->assertForbidden();

        $this->assertNull($method->fresh()->archived_at);
    }

    public function test_bulk_discard_discards_all_selected_own_drafts(): void
    {
        $a = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($a)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $b = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($b)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->delete('/methoden/massenaktionen/entwuerfe', ['ids' => [$a->id, $b->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '2 Methoden verworfen.');

        $this->assertNull(Method::find($a->id));
        $this->assertNull(Method::find($b->id));
    }

    /**
     * Ein fremder Entwurf ohne Fremdentwurfsrecht ('administration') wird
     * übersprungen statt verworfen - dieselbe Berechtigungsprüfung wie
     * discard()/ownedDraftOrAbort(), nur pro Auswahl statt die gesamte
     * Anfrage mit 404 abzubrechen.
     */
    public function test_bulk_discard_skips_foreign_drafts_without_permission(): void
    {
        $own = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($own)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $foreign = Method::factory()->create(['created_by' => 'sub-other']);
        MethodVersion::factory()->for($foreign)->create(['created_by' => 'sub-other', 'updated_by' => 'sub-other']);

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->delete('/methoden/massenaktionen/entwuerfe', ['ids' => [$own->id, $foreign->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '1 Methode verworfen. 1 Auswahl übersprungen (nicht mehr zutreffend).');

        $this->assertNull(Method::find($own->id));
        $this->assertNotNull(Method::find($foreign->id));
    }

    public function test_bulk_open_draft_creates_drafts_from_published_methods(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create(['title' => 'Original']);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/methoden/massenaktionen/entwurf-oeffnen', ['ids' => [$method->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '1 Methode als Entwurf geöffnet.');

        $this->assertNotNull($method->fresh()->draft);
        $this->assertNotNull($method->fresh()->published);
    }

    public function test_bulk_open_draft_skips_foreign_existing_drafts(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->published()->for($method)->create();
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-other', ['coordination']);

        $this->post('/methoden/massenaktionen/entwurf-oeffnen', ['ids' => [$method->id]])
            ->assertSessionHas('status', '0 Methoden als Entwurf geöffnet. 1 Auswahl übersprungen (nicht mehr zutreffend).');
    }

    public function test_bulk_publish_publishes_complete_drafts_and_skips_incomplete_ones(): void
    {
        $complete = Method::factory()->create(['created_by' => 'sub-coordination']);
        MethodVersion::factory()->for($complete)->create([
            'created_by' => 'sub-coordination',
            'updated_by' => 'sub-coordination',
            'title' => 'Fertig',
            'short_description' => 'Kurz',
            'phase_id' => Phase::factory()->create()->id,
            'material_not_required' => true,
            'durchfuehrung_html' => '<p>Ablauf</p>',
            'duration_min_minutes' => 10,
            'duration_max_minutes' => 20,
            'group_size_min' => 2,
            'group_size_max' => 6,
            'group_size_no_max' => false,
            'location' => 'indoor',
        ]);

        $complete->versions()->first()->socialForms()->attach(SocialForm::factory()->create()->id);

        $incomplete = Method::factory()->create(['created_by' => 'sub-coordination']);
        MethodVersion::factory()->for($incomplete)->create(['created_by' => 'sub-coordination', 'updated_by' => 'sub-coordination', 'title' => null]);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/methoden/massenaktionen/veroeffentlichen', ['ids' => [$complete->id, $incomplete->id]])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', '1 Methode veröffentlicht. 1 Auswahl übersprungen (nicht mehr zutreffend).');

        $this->assertNotNull($complete->fresh()->published);
        $this->assertNull($incomplete->fresh()->published);
    }

    public function test_bulk_discard_requires_manager_role(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-team']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-team', 'updated_by' => 'sub-team']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->delete('/methoden/massenaktionen/entwuerfe', ['ids' => [$method->id]])->assertForbidden();

        $this->assertNotNull(Method::find($method->id));
    }
}
