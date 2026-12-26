<?php

namespace Tests\Feature\Methods;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\Tag;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * Qualitätsanalyse und -kontrolle (2026-12-26, auf Wunsch des
 * Projektverantwortlichen ergänzt): /qualitaet listet nicht archivierte
 * Methoden mit fehlenden Pflichtangaben (MethodQualityService::errors())
 * oder Hinweisen (::warnings()) - vollständige Methoden tauchen gar
 * nicht erst in der Liste auf.
 */
class MethodQualityTest extends TestCase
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

    public function test_complete_method_produces_no_issues(): void
    {
        $method = Method::factory()->create();
        $version = MethodVersion::factory()->published()->for($method)->create([
            'short_description' => 'Kurz und knapp',
            'location' => 'indoor',
        ]);
        $version->socialForms()->attach(SocialForm::factory()->create()->id);
        $version->tags()->attach(Tag::query()->create(['name' => 'Bewegung'])->id);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->get('/qualitaet')->assertInertia(fn (Assert $page) => $page
            ->component('Methods/Quality')
            ->where('methods', [])
            ->where('errorCount', 0)
            ->where('warningCount', 0)
        );
    }

    public function test_incomplete_draft_lists_missing_required_fields_as_errors(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->for($method)->create([
            'title' => null,
            'phase_id' => null,
            'durchfuehrung_html' => null,
            'duration_min_minutes' => null,
            'duration_max_minutes' => null,
            'group_size_min' => null,
            'group_size_max' => null,
        ]);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $response = $this->get('/qualitaet');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Methods/Quality')
            ->has('methods', 1)
            ->where('methods.0.status', 'Entwurf')
            ->where('methods.0.title', '(ohne Titel)')
        );

        $issues = collect($response->viewData('page')['props']['methods'][0]['issues'])->pluck('message');

        $this->assertTrue($issues->contains('Titel fehlt.'));
        $this->assertTrue($issues->contains('Phase fehlt.'));
        $this->assertTrue($issues->contains('Keine Sozialform gewählt.'));
        $this->assertTrue($issues->contains('Durchführung fehlt.'));
        $this->assertTrue($issues->contains('Dauer fehlt.'));
        $this->assertTrue($issues->contains('Gruppengröße fehlt.'));
    }

    public function test_missing_short_description_and_tags_are_warnings_not_errors(): void
    {
        $method = Method::factory()->create();
        $version = MethodVersion::factory()->published()->for($method)->create(['location' => 'indoor']);
        $version->socialForms()->attach(SocialForm::factory()->create()->id);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $response = $this->get('/qualitaet');
        $issues = collect($response->viewData('page')['props']['methods'][0]['issues']);

        $this->assertTrue($issues->every(fn (array $issue) => $issue['severity'] === 'warning'));
        $this->assertTrue($issues->pluck('message')->contains('Kurzbeschreibung fehlt.'));
        $this->assertTrue($issues->pluck('message')->contains('Keine Schlagwörter.'));
    }

    public function test_archived_methods_are_excluded(): void
    {
        $method = Method::factory()->create(['archived_at' => now()]);
        MethodVersion::factory()->for($method)->create(['title' => null]);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->get('/qualitaet')->assertInertia(fn (Assert $page) => $page->where('methods', []));
    }

    public function test_requires_manager_role(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/qualitaet')->assertForbidden();
    }
}
