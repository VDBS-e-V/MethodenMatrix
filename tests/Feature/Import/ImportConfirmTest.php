<?php

namespace Tests\Feature\Import;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\Tag;
use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Modules\ReferenceData\Models\WorkshopSeries;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-08 Bestaetigung/Ausfuehrung des Imports (M07, IMPORT_CONTRACT.md):
 * zeilenweiser Teilimport (nur fehlerfreie, entschiedene Zeilen werden
 * neue Entwuerfe), automatische Anlage unbekannter Workshop-Reihen,
 * bestehende Methoden bleiben unveraendert, Batch wird nach Bestaetigung
 * verworfen.
 */
class ImportConfirmTest extends TestCase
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

    /** @param  list<array<string, string>>  $rows */
    private function upload(array $rows): string
    {
        $columns = [
            'titel', 'material', 'durchfuehrung', 'dauer_min', 'dauer_max',
            'gruppengroesse_min', 'gruppengroesse_max', 'gruppengroesse_unbegrenzt',
            'sozialformen', 'phase', 'workshop_reihen',
        ];

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\u{FEFF}");
        fwrite($stream, "# format_version=1\n");
        fputcsv($stream, $columns, ',', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(static fn (string $c) => $row[$c] ?? '', $columns), ',', '"', '\\');
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('import.csv', $content);
        $response = $this->post('/import/hochladen', ['file' => $file]);

        return trim((string) str((string) $response->headers->get('Location'))->after('/import/vorschau/'));
    }

    public function test_team_role_cannot_confirm(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/import/vorschau/irgendeine-id/bestaetigen')->assertForbidden();
    }

    public function test_confirm_creates_drafts_only_for_error_free_rows_and_skips_the_rest(): void
    {
        Phase::factory()->create(['name' => 'Warm-up', 'sort_order' => 1]);
        SocialForm::factory()->create(['name' => 'Plenum']);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $batchId = $this->upload([
            [
                'titel' => 'Gueltige Zeile',
                'dauer_min' => '10',
                'dauer_max' => '20',
                'gruppengroesse_min' => '4',
                'gruppengroesse_max' => '12',
                'sozialformen' => 'Plenum',
                'phase' => 'Warm-up',
            ],
            [
                'titel' => 'Fehlerhafte Zeile',
                'phase' => 'Unbekannte Phase',
            ],
        ]);

        $this->assertSame(0, Method::query()->count());

        $response = $this->post("/import/vorschau/{$batchId}/bestaetigen");
        $response->assertRedirect('/import');

        $this->assertSame(1, Method::query()->count());
        $draft = MethodVersion::query()->where('title', 'Gueltige Zeile')->firstOrFail();
        $this->assertSame(MethodVersion::STATUS_DRAFT, $draft->status);
        $this->assertSame('sub-coord', $draft->created_by);
        $this->assertSame(Phase::first()->id, $draft->phase_id);
        $this->assertSame([SocialForm::first()->id], $draft->socialForms()->pluck('social_forms.id')->all());

        // Nach Bestaetigung ist der Batch verworfen (M09 Baustein 5:
        // Weiterleitung statt rohem 404, siehe ImportPreviewTest).
        $this->get("/import/vorschau/{$batchId}")->assertRedirect('/import');
    }

    public function test_confirm_creates_unknown_workshop_series_once_and_attaches_methods(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        WorkshopSeries::factory()->create(['name' => 'Bestehende Reihe']);

        $batchId = $this->upload([
            ['titel' => 'Methode Eins', 'workshop_reihen' => 'Neue Reihe;Bestehende Reihe'],
            ['titel' => 'Methode Zwei', 'workshop_reihen' => 'Neue Reihe'],
        ]);

        $this->post("/import/vorschau/{$batchId}/bestaetigen");

        $this->assertSame(1, WorkshopSeries::query()->where('name', 'Neue Reihe')->count());
        $neueReihe = WorkshopSeries::query()->where('name', 'Neue Reihe')->firstOrFail();
        $this->assertSame(2, $neueReihe->methods()->count());

        $bestehendeReihe = WorkshopSeries::query()->where('name', 'Bestehende Reihe')->firstOrFail();
        $this->assertSame(1, $bestehendeReihe->methods()->count());
    }

    public function test_duplicate_row_requires_explicit_decision_before_import(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        MethodVersion::factory()->published()->create(['title' => 'Vorhandener Titel']);

        $batchId = $this->upload([
            ['titel' => 'Vorhandener Titel'],
        ]);

        // Ohne Entscheidung: uebersprungen, bestehende Methode unveraendert.
        $this->post("/import/vorschau/{$batchId}/bestaetigen")->assertRedirect('/import');
        $this->assertSame(1, Method::query()->count()); // nur die bereits vorhandene Methode

        $batchId = $this->upload([
            ['titel' => 'Vorhandener Titel'],
        ]);
        $this->patch("/import/vorschau/{$batchId}/zeilen/0/entscheidung", ['decision' => 'import_anyway']);
        $this->post("/import/vorschau/{$batchId}/bestaetigen");

        $this->assertSame(2, Method::query()->count());
        $this->assertSame(2, MethodVersion::query()->where('title', 'Vorhandener Titel')->count());
    }

    public function test_row_marked_skip_is_not_imported(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        MethodVersion::factory()->published()->create(['title' => 'Vorhandener Titel']);

        $batchId = $this->upload([
            ['titel' => 'Vorhandener Titel'],
        ]);
        $this->patch("/import/vorschau/{$batchId}/zeilen/0/entscheidung", ['decision' => 'skip']);
        $this->post("/import/vorschau/{$batchId}/bestaetigen");

        $this->assertSame(1, Method::query()->count());
    }

    public function test_existing_method_content_is_never_changed_by_import(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        $existing = MethodVersion::factory()->published()->create([
            'title' => 'Unveraendert',
            'duration_min_minutes' => 99,
        ]);

        $batchId = $this->upload([
            ['titel' => 'Unveraendert', 'dauer_min' => '1'],
        ]);
        $this->patch("/import/vorschau/{$batchId}/zeilen/0/entscheidung", ['decision' => 'import_anyway']);
        $this->post("/import/vorschau/{$batchId}/bestaetigen");

        $this->assertSame(99, $existing->refresh()->duration_min_minutes);
    }

    /**
     * M10 (docs/DECISIONS.md 2026-12-21, Formatversion 2): die vier neuen
     * Spalten werden beim Import ebenso ausgewertet wie beim manuellen
     * Speichern - unbekannte Schlagwörter werden dabei automatisch
     * angelegt, ein unbekannter Methodentyp bleibt dagegen ein Fehler
     * (siehe IMPORT_CONTRACT.md).
     */
    public function test_confirm_persists_the_four_new_metadata_columns_and_auto_creates_tags(): void
    {
        $methodType = MethodType::query()->create(['name' => 'Energizer']);
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $columns = [
            'titel', 'material', 'durchfuehrung', 'dauer_min', 'dauer_max',
            'gruppengroesse_min', 'gruppengroesse_max', 'gruppengroesse_unbegrenzt',
            'sozialformen', 'phase', 'workshop_reihen', 'kurzbeschreibung',
            'methodentyp', 'durchfuehrungsort', 'schlagwoerter',
        ];
        $row = [
            'titel' => 'Methode mit Metadaten',
            'kurzbeschreibung' => 'Kurze Vorschau',
            'methodentyp' => 'Energizer',
            'durchfuehrungsort' => 'drinnen',
            'schlagwoerter' => 'Neu;Eis',
        ];

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\u{FEFF}");
        fwrite($stream, "# format_version=2\n");
        fputcsv($stream, $columns, ',', '"', '\\');
        fputcsv($stream, array_map(static fn (string $c) => $row[$c] ?? '', $columns), ',', '"', '\\');
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('import.csv', $content);
        $response = $this->post('/import/hochladen', ['file' => $file]);
        $batchId = trim((string) str((string) $response->headers->get('Location'))->after('/import/vorschau/'));

        $this->post("/import/vorschau/{$batchId}/bestaetigen")->assertRedirect('/import');

        $draft = MethodVersion::query()->where('title', 'Methode mit Metadaten')->firstOrFail();
        $this->assertSame('Kurze Vorschau', $draft->short_description);
        $this->assertSame($methodType->id, $draft->method_type_id);
        $this->assertSame('indoor', $draft->location);
        $this->assertSame(['Eis', 'Neu'], $draft->tags()->orderBy('tags.name')->pluck('name')->all());
        $this->assertSame(2, Tag::query()->count());
    }

    public function test_unknown_method_type_is_a_row_error(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $columns = [
            'titel', 'material', 'durchfuehrung', 'dauer_min', 'dauer_max',
            'gruppengroesse_min', 'gruppengroesse_max', 'gruppengroesse_unbegrenzt',
            'sozialformen', 'phase', 'workshop_reihen', 'kurzbeschreibung',
            'methodentyp', 'durchfuehrungsort', 'schlagwoerter',
        ];
        $row = ['titel' => 'Zeile', 'methodentyp' => 'Unbekannt'];

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\u{FEFF}");
        fwrite($stream, "# format_version=2\n");
        fputcsv($stream, $columns, ',', '"', '\\');
        fputcsv($stream, array_map(static fn (string $c) => $row[$c] ?? '', $columns), ',', '"', '\\');
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('import.csv', $content);
        $response = $this->post('/import/hochladen', ['file' => $file]);
        $batchId = trim((string) str((string) $response->headers->get('Location'))->after('/import/vorschau/'));

        $this->post("/import/vorschau/{$batchId}/bestaetigen");

        $this->assertSame(0, Method::query()->count());
    }

    public function test_cancel_creates_nothing(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $batchId = $this->upload([
            ['titel' => 'Wird verworfen'],
        ]);

        $this->delete("/import/vorschau/{$batchId}");

        $this->assertSame(0, Method::query()->count());
    }
}
