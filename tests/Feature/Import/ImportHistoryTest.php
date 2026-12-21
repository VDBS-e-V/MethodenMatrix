<?php

namespace Tests\Feature\Import;

use App\Modules\Import\Models\ImportBatchLog;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-08 Import-Historie/Protokoll (M09 Baustein 6, siehe
 * ImportBatchLog-Migrationsdocblock): ein Protokolleintrag je
 * bestätigtem Importlauf, schreibgeschützte Übersicht unter
 * /import/historie.
 */
class ImportHistoryTest extends TestCase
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

    public function test_team_role_cannot_access_history(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->get('/import/historie')->assertForbidden();
    }

    public function test_confirming_a_batch_creates_exactly_one_log_entry(): void
    {
        Phase::factory()->create(['name' => 'Warm-up']);
        SocialForm::factory()->create(['name' => 'Plenum']);
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $columns = [
            'titel', 'material', 'durchfuehrung', 'dauer_min', 'dauer_max',
            'gruppengroesse_min', 'gruppengroesse_max', 'gruppengroesse_unbegrenzt',
            'sozialformen', 'phase', 'workshop_reihen', 'kurzbeschreibung',
            'methodentyp', 'durchfuehrungsort', 'schlagwoerter',
        ];
        $rows = [
            ['titel' => 'Gueltige Zeile', 'sozialformen' => 'Plenum', 'phase' => 'Warm-up', 'workshop_reihen' => 'Neue Reihe', 'schlagwoerter' => 'Eis;Bewegung'],
            ['titel' => 'Fehlerhafte Zeile', 'phase' => 'Unbekannte Phase'],
        ];

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\u{FEFF}");
        fwrite($stream, "# format_version=2\n");
        fputcsv($stream, $columns, ',', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($stream, array_map(static fn (string $c) => $row[$c] ?? '', $columns), ',', '"', '\\');
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('import-historie.csv', $content);
        $response = $this->post('/import/hochladen', ['file' => $file]);
        $batchId = trim((string) str((string) $response->headers->get('Location'))->after('/import/vorschau/'));

        $this->assertSame(0, ImportBatchLog::query()->count());

        $this->post("/import/vorschau/{$batchId}/bestaetigen")->assertRedirect('/import');

        $this->assertSame(1, ImportBatchLog::query()->count());
        $log = ImportBatchLog::query()->firstOrFail();
        $this->assertSame('sub-coord', $log->imported_by);
        $this->assertSame('import-historie.csv', $log->original_filename);
        $this->assertSame(2, $log->total_rows);
        $this->assertSame(1, $log->imported_count);
        $this->assertSame(1, $log->skipped_count);
        $this->assertSame(1, $log->created_workshop_series_count);
        $this->assertSame(2, $log->created_tags_count);
    }

    public function test_cancelling_a_batch_creates_no_log_entry(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $columns = ['titel', 'material', 'durchfuehrung', 'dauer_min', 'dauer_max', 'gruppengroesse_min', 'gruppengroesse_max', 'gruppengroesse_unbegrenzt', 'sozialformen', 'phase', 'workshop_reihen'];
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\u{FEFF}");
        fwrite($stream, "# format_version=2\n");
        fputcsv($stream, $columns, ',', '"', '\\');
        fputcsv($stream, ['Wird verworfen', '', '', '', '', '', '', '', '', '', ''], ',', '"', '\\');
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('import.csv', $content);
        $response = $this->post('/import/hochladen', ['file' => $file]);
        $batchId = trim((string) str((string) $response->headers->get('Location'))->after('/import/vorschau/'));

        $this->delete("/import/vorschau/{$batchId}");

        $this->assertSame(0, ImportBatchLog::query()->count());
    }

    public function test_history_page_lists_entries_newest_first(): void
    {
        ImportBatchLog::query()->create([
            'imported_by' => 'sub-a', 'original_filename' => 'alt.csv', 'total_rows' => 1,
            'imported_count' => 1, 'skipped_count' => 0,
        ]);
        $newer = ImportBatchLog::query()->create([
            'imported_by' => 'sub-b', 'original_filename' => 'neu.csv', 'total_rows' => 2,
            'imported_count' => 2, 'skipped_count' => 0,
        ]);

        $this->loginAsPortalUser('sub-admin', ['administration']);

        $response = $this->get('/import/historie');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Import/Historie')
            ->where('entries.data.0.id', $newer->id)
        );
    }
}
