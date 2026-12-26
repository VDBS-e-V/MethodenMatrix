<?php

namespace Tests\Feature\Search;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Modules\Search\Services\MethodSearchService;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-02 Suche (M05, PROJECT_SPEC.md Abschnitt 3). Testfall M05-A03
 * (Zeitbudgetfilter) ist verbindlich und wird hier exakt mit den in der
 * Spezifikation genannten Beispielwerten geprüft (Budget 20 Minuten).
 */
class SearchTest extends TestCase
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

    public function test_role_without_content_access_is_forbidden(): void
    {
        $this->loginAsPortalUser('sub-none', []);

        $this->get('/suche')->assertForbidden();
    }

    public function test_search_only_returns_published_non_archived_methods(): void
    {
        $published = Method::factory()->create();
        MethodVersion::factory()->published()->for($published)->create(['title' => 'Sichtbare Methode']);

        $draftOnly = Method::factory()->create();
        MethodVersion::factory()->for($draftOnly)->create(['title' => 'Reiner Entwurf', 'created_by' => 'sub-team']);

        $archived = Method::factory()->archived()->create();
        MethodVersion::factory()->published()->for($archived)->create(['title' => 'Archivierte Methode']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche')->assertInertia(fn ($page) => $page
            ->component('Search/Index')
            ->has('results', 1)
            ->where('results.0.title', 'Sichtbare Methode')
            ->where('total', 1)
        );
    }

    public function test_text_search_matches_title_and_plain_text_of_material_and_durchfuehrung(): void
    {
        $byTitle = Method::factory()->create();
        MethodVersion::factory()->published()->for($byTitle)->create(['title' => 'Besonderes Kennenlernspiel']);

        $byMaterial = Method::factory()->create();
        MethodVersion::factory()->published()->for($byMaterial)->create([
            'title' => 'Andere Methode',
            'material_html' => '<p>Benoetigt wird ein <b>Flipchart</b> und Moderationskarten.</p>',
        ]);

        $noMatch = Method::factory()->create();
        MethodVersion::factory()->published()->for($noMatch)->create(['title' => 'Voellig unbeteiligt']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche?q=Flipchart')->assertInertia(fn ($page) => $page
            ->has('results', 1)
            ->where('results.0.title', 'Andere Methode')
        );

        $this->get('/suche?q=Kennenlernspiel')->assertInertia(fn ($page) => $page->has('results', 1));
    }

    /**
     * Testfall M05-A03 (ACCEPTANCE_TESTS.md): Zeitbudget 20 Minuten;
     * 10–20 ohne Warnung, 15–25 und 20–40 mit Warnung, 21–40
     * ausgeblendet.
     */
    public function test_duration_budget_matches_acceptance_test_m05_a03(): void
    {
        $this->createMethodWithDuration('10-20', 10, 20);
        $this->createMethodWithDuration('15-25', 15, 25);
        $this->createMethodWithDuration('20-40', 20, 40);
        $this->createMethodWithDuration('21-40', 21, 40);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche?duration_budgets[]=20')->assertInertia(fn ($page) => $page
            ->has('results', 3)
            ->where('results', fn ($results) => collect($results)->pluck('title')->sort()->values()->all() === [
                '10-20', '15-25', '20-40',
            ])
            ->where('results', fn ($results) => collect($results)->firstWhere('title', '10-20')['timeWarning'] === false)
            ->where('results', fn ($results) => collect($results)->firstWhere('title', '15-25')['timeWarning'] === true)
            ->where('results', fn ($results) => collect($results)->firstWhere('title', '20-40')['timeWarning'] === true)
        );
    }

    /**
     * Rückmeldung 2026-12-25 (siehe docs/DECISIONS.md): Zeitbudget erlaubt
     * jetzt Mehrfachauswahl, ODER-verknüpft wie die übrigen Mehrfachwert-
     * Filter. Budgets 10 und 45 gewählt: "Mittel" passt nur zum größeren
     * Budget (45), aber vollständig und daher ohne Warnung - zeigt, dass
     * die Warnung je Treffer anhand des am besten passenden gewählten
     * Budgets berechnet wird, nicht nur gegen ein einzelnes Budget.
     */
    public function test_duration_budgets_multi_select_is_or_combined_with_per_budget_warning(): void
    {
        $this->createMethodWithDuration('Kurz', 5, 8);
        $this->createMethodWithDuration('Mittel', 12, 30);
        $this->createMethodWithDuration('Lang mit Warnung', 40, 50);
        $this->createMethodWithDuration('Zu lang', 50, 60);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche?duration_budgets[]=10&duration_budgets[]=45')->assertInertia(fn ($page) => $page
            ->has('results', 3)
            ->where('results', fn ($results) => collect($results)->pluck('title')->sort()->values()->all() === [
                'Kurz', 'Lang mit Warnung', 'Mittel',
            ])
            ->where('results', fn ($results) => collect($results)->firstWhere('title', 'Kurz')['timeWarning'] === false)
            ->where('results', fn ($results) => collect($results)->firstWhere('title', 'Mittel')['timeWarning'] === false)
            ->where('results', fn ($results) => collect($results)->firstWhere('title', 'Lang mit Warnung')['timeWarning'] === true)
        );
    }

    /**
     * Rückmeldung 2026-12-25 (siehe docs/DECISIONS.md): "Die Auswahl soll
     * eine Spanne sein. Es ist nicht immer klar, wie viele Teilnehmer
     * dabei sind." - der Filter nimmt daher eine Spanne entgegen
     * (groupSizeMin/groupSizeMax) statt eines Einzelwerts und prüft auf
     * Überlappung mit dem hinterlegten Bereich je Methode, nicht nur
     * darauf, ob ein einzelner Punkt darin liegt.
     */
    public function test_group_size_range_filter_matches_on_overlap_with_the_methods_own_range(): void
    {
        $tooSmall = Method::factory()->create();
        MethodVersion::factory()->published()->for($tooSmall)->create([
            'title' => 'Kleine Gruppe', 'group_size_min' => 2, 'group_size_max' => 5, 'group_size_no_max' => false,
        ]);

        $fits = Method::factory()->create();
        MethodVersion::factory()->published()->for($fits)->create([
            'title' => 'Mittel', 'group_size_min' => 6, 'group_size_max' => 15, 'group_size_no_max' => false,
        ]);

        $tooHighMinimum = Method::factory()->create();
        MethodVersion::factory()->published()->for($tooHighMinimum)->create([
            'title' => 'Groß ohne Obergrenze', 'group_size_min' => 20, 'group_size_max' => null, 'group_size_no_max' => true,
        ]);

        $this->loginAsPortalUser('sub-team', ['team']);

        // Spanne "6-15": "Kleine Gruppe" passt nicht (ihr Maximum 5 reicht
        // für die Untergrenze 6 nicht), "Groß ohne Obergrenze" passt trotz
        // fehlender Obergrenze nicht (ihr Minimum 20 liegt über der
        // gewählten Obergrenze 15) - nur "Mittel" überlappt tatsächlich.
        $this->get('/suche?group_size_min=6&group_size_max=15')->assertInertia(fn ($page) => $page
            ->has('results', 1)
            ->where('results.0.title', 'Mittel')
        );
    }

    /**
     * Die letzte Spanne ist bewusst nach oben offen ("ab X Personen",
     * groupSizeMax === null) - dann darf keine Obergrenzen-Prüfung
     * stattfinden, nur Methoden mit zu geringem Maximum fallen weiterhin
     * raus.
     */
    public function test_group_size_range_filter_without_upper_bound_only_checks_the_lower_bound(): void
    {
        $tooSmall = Method::factory()->create();
        MethodVersion::factory()->published()->for($tooSmall)->create([
            'title' => 'Mittel', 'group_size_min' => 6, 'group_size_max' => 15, 'group_size_no_max' => false,
        ]);

        $fits = Method::factory()->create();
        MethodVersion::factory()->published()->for($fits)->create([
            'title' => 'Groß ohne Obergrenze', 'group_size_min' => 20, 'group_size_max' => null, 'group_size_no_max' => true,
        ]);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche?group_size_min=20')->assertInertia(fn ($page) => $page
            ->has('results', 1)
            ->where('results.0.title', 'Groß ohne Obergrenze')
        );
    }

    /**
     * Rückmeldung 2026-12-25 (siehe docs/DECISIONS.md): Gruppengröße ist im
     * Frontend ein Dropdown mit vorgefertigten Spannen statt einer freien
     * Zahleneingabe - die zur Auswahl angebotenen Spannen kommen als
     * eigener Inertia-Prop von der Konstante
     * MethodSearchService::GROUP_SIZE_RANGES.
     */
    public function test_group_size_ranges_prop_matches_the_preset_constant(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche')->assertInertia(fn ($page) => $page
            ->where('groupSizeRanges', MethodSearchService::GROUP_SIZE_RANGES)
        );
    }

    public function test_phase_and_social_form_filters_are_or_within_and_and_across(): void
    {
        $phaseA = Phase::factory()->create();
        $phaseB = Phase::factory()->create();
        $socialForm = SocialForm::factory()->create();

        $matchesPhaseA = Method::factory()->create();
        MethodVersion::factory()->published()->for($matchesPhaseA)->create(['title' => 'Phase A', 'phase_id' => $phaseA->id]);

        $matchesPhaseB = Method::factory()->create();
        MethodVersion::factory()->published()->for($matchesPhaseB)->create(['title' => 'Phase B', 'phase_id' => $phaseB->id]);

        $otherPhase = Method::factory()->create();
        MethodVersion::factory()->published()->for($otherPhase)->create(['title' => 'Andere Phase']);

        $this->loginAsPortalUser('sub-team', ['team']);

        // Mehrfachwerte innerhalb des Phasenfilters: ODER.
        $this->get("/suche?phase_ids[]={$phaseA->id}&phase_ids[]={$phaseB->id}")->assertInertia(fn ($page) => $page
            ->has('results', 2)
            ->where('results', fn ($results) => collect($results)->pluck('title')->sort()->values()->all() === [
                'Phase A', 'Phase B',
            ])
        );

        // Phasen- und Sozialformfilter zusammen: UND.
        $matchesPhaseA->refresh()->versions()->first()->socialForms()->sync([$socialForm->id]);

        $this->get("/suche?phase_ids[]={$phaseA->id}&social_form_ids[]={$socialForm->id}")->assertInertia(fn ($page) => $page
            ->has('results', 1)
            ->where('results.0.title', 'Phase A')
        );
    }

    public function test_workshop_series_filter(): void
    {
        $series = WorkshopSeries::factory()->create();

        $inSeries = Method::factory()->create();
        MethodVersion::factory()->published()->for($inSeries)->create(['title' => 'In Reihe']);
        $series->methods()->attach($inSeries->id);

        $notInSeries = Method::factory()->create();
        MethodVersion::factory()->published()->for($notInSeries)->create(['title' => 'Nicht in Reihe']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get("/suche?workshop_series_ids[]={$series->id}")->assertInertia(fn ($page) => $page
            ->has('results', 1)
            ->where('results.0.title', 'In Reihe')
        );
    }

    /**
     * Rückmeldung 2026-12-25 (siehe docs/DECISIONS.md): "Beides" ist keine
     * eigene Filteroption mehr (weder in `locationOptions` noch wählbar),
     * eine so eingestufte Methode bleibt aber über "Drinnen" ebenso wie
     * "Draußen" auffindbar - die Entfernung der Option darf keine
     * vorher über "Beides" erreichbaren Methoden unauffindbar machen.
     */
    public function test_location_filter_still_finds_both_methods_without_the_removed_both_option(): void
    {
        $indoor = Method::factory()->create();
        MethodVersion::factory()->published()->for($indoor)->create(['title' => 'Nur Drinnen', 'location' => 'indoor']);

        $outdoor = Method::factory()->create();
        MethodVersion::factory()->published()->for($outdoor)->create(['title' => 'Nur Draußen', 'location' => 'outdoor']);

        $both = Method::factory()->create();
        MethodVersion::factory()->published()->for($both)->create(['title' => 'Beides', 'location' => 'both']);

        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche')->assertInertia(fn ($page) => $page
            ->where('locationOptions', [
                ['value' => 'indoor', 'label' => 'Drinnen'],
                ['value' => 'outdoor', 'label' => 'Draußen'],
            ])
        );

        $this->get('/suche?locations[]=indoor')->assertInertia(fn ($page) => $page
            ->has('results', 2)
            ->where('results', fn ($results) => collect($results)->pluck('title')->sort()->values()->all() === [
                'Beides', 'Nur Drinnen',
            ])
        );
    }

    public function test_preferred_view_defaults_to_table_and_can_be_saved(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/suche')->assertInertia(fn ($page) => $page->where('preferredView', 'table'));

        $this->put('/suche/ansicht', ['view' => 'cards'])->assertSessionHasNoErrors();

        $this->get('/suche')->assertInertia(fn ($page) => $page->where('preferredView', 'cards'));

        $this->assertDatabaseHas('search_preferences', ['portal_sub' => 'sub-team', 'view' => 'cards']);
    }

    public function test_updating_view_rejects_unknown_value(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->put('/suche/ansicht', ['view' => 'unbekannt'])->assertSessionHasErrors('view');
    }

    private function createMethodWithDuration(string $title, int $min, int $max): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create([
            'title' => $title,
            'duration_min_minutes' => $min,
            'duration_max_minutes' => $max,
        ]);
    }
}
