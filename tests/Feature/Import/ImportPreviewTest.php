<?php

namespace Tests\Feature\Import;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-08 Importvorschau: Zeilenkorrektur (erneute Validierung),
 * Duplikatentscheidung, Eigentumsbindung des Batches (nur die
 * hochladende Person sieht/bearbeitet ihn) sowie Abbruch.
 */
class ImportPreviewTest extends TestCase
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

    private function uploadMinimalBatch(): string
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
        fputcsv($stream, [
            'Rohtitel', '', '', '', '', '', '', '', '', 'Nicht existierende Phase', '',
        ], ',', '"', '\\');
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('import.csv', $content);
        $response = $this->post('/import/hochladen', ['file' => $file]);
        $location = (string) $response->headers->get('Location');

        return trim((string) str($location)->after('/import/vorschau/'));
    }

    public function test_correcting_a_row_clears_its_error(): void
    {
        Phase::factory()->create(['name' => 'Aufwaermen', 'sort_order' => 1]);
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        $batchId = $this->uploadMinimalBatch();

        $this->patch("/import/vorschau/{$batchId}/zeilen/0", ['phase' => 'Aufwaermen'])->assertRedirect();

        $this->get("/import/vorschau/{$batchId}")->assertInertia(fn ($page) => $page
            ->where('rows.0.errors', [])
            ->where('rows.0.fields.phase_id', Phase::first()->id)
        );
    }

    public function test_correction_resets_a_previous_duplicate_decision(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        $batchId = $this->uploadMinimalBatch();

        // Titel so aendern, dass eine Duplikatwarnung entsteht (zwei Zeilen
        // mit identischem Titel innerhalb der Importdatei), dann
        // entscheiden, dann erneut korrigieren - die Entscheidung muss
        // danach wieder offen sein.
        $this->patch("/import/vorschau/{$batchId}/zeilen/0", ['titel' => 'Zeile A', 'phase' => '']);

        // Zweite Zeile mit demselben Titel ueber eine zweite Datei
        // hinzuzufuegen ist mit dem Einzeilen-Batch oben nicht moeglich;
        // stattdessen direkt gegen den Bestand testen.
        MethodVersion::factory()->published()->create(['title' => 'Zeile A']);

        $this->patch("/import/vorschau/{$batchId}/zeilen/0", ['titel' => 'Zeile A']);
        $this->get("/import/vorschau/{$batchId}")->assertInertia(fn ($page) => $page
            ->where('rows.0.duplicate.classification', 'identical')
            ->where('rows.0.decision', null)
        );

        $this->patch("/import/vorschau/{$batchId}/zeilen/0/entscheidung", ['decision' => 'import_anyway'])->assertRedirect();
        $this->get("/import/vorschau/{$batchId}")->assertInertia(fn ($page) => $page
            ->where('rows.0.decision', 'import_anyway')
        );

        // Erneute Korrektur (z.B. Durchfuehrung aendern) setzt die
        // Entscheidung zurueck.
        $this->patch("/import/vorschau/{$batchId}/zeilen/0", ['titel' => 'Zeile A', 'durchfuehrung' => 'Neuer Text']);
        $this->get("/import/vorschau/{$batchId}")->assertInertia(fn ($page) => $page
            ->where('rows.0.decision', null)
            ->where('rows.0.duplicate.classification', 'identical')
        );
    }

    public function test_a_batch_is_invisible_to_a_different_portal_user(): void
    {
        $this->loginAsPortalUser('sub-coord-a', ['coordination']);
        $batchId = $this->uploadMinimalBatch();

        $this->changePortalUserRoles('sub-coord-b', ['coordination']);

        // M09 Baustein 5: ein nicht gefundener Batch (hier: einer fremden
        // Person gehoerend) fuehrt nicht mehr zu einem rohen 404, sondern
        // zu einer Weiterleitung zur Import-Uebersicht mit verstaendlicher
        // Fehlermeldung - bewusst identisch zum Ablauf-Fall, um dessen
        // Existenz nicht zu verraten (siehe ImportController::batchNotFoundRedirect()).
        $this->get("/import/vorschau/{$batchId}")->assertRedirect('/import');
        $this->assertSessionHas('import_error');
        $this->patch("/import/vorschau/{$batchId}/zeilen/0", ['titel' => 'Uebernahme'])->assertRedirect('/import');
        $this->delete("/import/vorschau/{$batchId}")->assertRedirect('/import');

        // Trotz des (wirkungslosen) Verwerfungsversuchs durch die fremde
        // Person ist der Batch fuer die urspruengliche Person weiterhin da.
        $this->changePortalUserRoles('sub-coord-a', ['coordination']);
        $this->get("/import/vorschau/{$batchId}")->assertOk();
    }

    public function test_cancel_discards_the_batch(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        $batchId = $this->uploadMinimalBatch();

        $this->delete("/import/vorschau/{$batchId}")->assertRedirect('/import');
        $this->get("/import/vorschau/{$batchId}")->assertRedirect('/import');
        $this->assertSessionHas('import_error');
    }

    public function test_unknown_row_index_redirects_with_an_error_instead_of_a_raw_404(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);
        $batchId = $this->uploadMinimalBatch();

        $this->patch("/import/vorschau/{$batchId}/zeilen/99", ['titel' => 'x'])->assertRedirect('/import');
        $this->assertSessionHas('import_error');
    }
}
