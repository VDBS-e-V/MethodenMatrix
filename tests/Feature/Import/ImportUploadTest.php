<?php

namespace Tests\Feature\Import;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-08 Datei-Upload und Rohzeilen-Validierung (M07, IMPORT_CONTRACT.md).
 * Deckt Rollenschranke, erfolgreichen Upload mit Weiterleitung zur
 * Vorschau, abgelehnte Dateiformate sowie die Validierungsregeln aus
 * ImportRowValidator (Pflichttypen, unbekannte Phase/Sozialform als
 * Fehler, unbekannte Workshop-Reihe explizit **kein** Fehler) ab.
 */
class ImportUploadTest extends TestCase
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
    private function csvFile(array $rows): UploadedFile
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
            fputcsv($stream, array_map(static fn (string $column) => $row[$column] ?? '', $columns), ',', '"', '\\');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return UploadedFile::fake()->createWithContent('import.csv', $content);
    }

    public function test_team_role_cannot_upload(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/import/hochladen', ['file' => $this->csvFile([])])->assertForbidden();
    }

    public function test_unsupported_file_extension_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $file = UploadedFile::fake()->createWithContent('import.pdf', '%PDF-1.4 not a real pdf');

        $this->post('/import/hochladen', ['file' => $file])
            ->assertSessionHasErrors('file');
    }

    public function test_valid_csv_upload_redirects_to_preview_with_parsed_rows(): void
    {
        Phase::factory()->create(['name' => 'Warm-up', 'sort_order' => 1]);
        SocialForm::factory()->create(['name' => 'Plenum']);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $file = $this->csvFile([
            [
                'titel' => 'Blitzlichtrunde',
                'material' => 'Moderationskarten',
                'durchfuehrung' => 'Jede Person nennt ein Wort.',
                'dauer_min' => '10',
                'dauer_max' => '20',
                'gruppengroesse_min' => '5',
                'gruppengroesse_max' => '20',
                'sozialformen' => 'Plenum',
                'phase' => 'Warm-up',
                'workshop_reihen' => 'Teamtag 2026',
            ],
        ]);

        $response = $this->post('/import/hochladen', ['file' => $file]);
        $response->assertRedirect();
        $this->assertStringContainsString('/import/vorschau/', $response->headers->get('Location'));

        $preview = $this->get($response->headers->get('Location'));
        $preview->assertInertia(fn ($page) => $page
            ->component('Import/Preview')
            ->has('rows', 1)
            ->where('rows.0.errors', [])
            ->where('rows.0.fields.title', 'Blitzlichtrunde')
            ->where('rows.0.fields.phase_id', Phase::first()->id)
            ->where('rows.0.fields.social_form_ids', [SocialForm::first()->id])
            ->where('rows.0.fields.workshop_series_names', ['Teamtag 2026'])
            ->where('rows.0.duplicate', null)
        );
    }

    public function test_unknown_phase_and_social_form_are_errors_but_unknown_workshop_series_is_not(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $file = $this->csvFile([
            [
                'titel' => 'Unvollstaendige Zeile',
                'phase' => 'Nicht existierende Phase',
                'sozialformen' => 'Nicht existierende Sozialform',
                'workshop_reihen' => 'Brandneue Reihe',
            ],
        ]);

        $response = $this->post('/import/hochladen', ['file' => $file]);
        $location = $response->headers->get('Location');

        $this->get($location)->assertInertia(fn ($page) => $page
            ->component('Import/Preview')
            ->where('rows.0.errors.phase', 'Unbekannte Phase "Nicht existierende Phase".')
            ->where('rows.0.errors.sozialformen', 'Unbekannte Sozialform(en): Nicht existierende Sozialform.')
            ->missing('rows.0.errors.workshop_reihen')
            ->where('rows.0.fields.workshop_series_names', ['Brandneue Reihe'])
        );
    }

    public function test_invalid_numeric_and_duration_order_fields_are_errors(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $file = $this->csvFile([
            [
                'titel' => 'Fehlerhafte Zahlen',
                'dauer_min' => 'zwanzig',
                'dauer_max' => '5',
                'gruppengroesse_min' => '10',
                'gruppengroesse_max' => '3',
            ],
        ]);

        $response = $this->post('/import/hochladen', ['file' => $file]);
        $location = $response->headers->get('Location');

        $this->get($location)->assertInertia(fn ($page) => $page
            ->component('Import/Preview')
            ->where('rows.0.errors.dauer_min', 'Dauer (Minimum): "zwanzig" ist keine gültige positive Ganzzahl.')
            ->where('rows.0.errors.gruppengroesse_max', 'Maximale Gruppengröße muss mindestens der minimalen Gruppengröße entsprechen.')
        );
    }

    public function test_group_size_unlimited_ignores_max_value(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $file = $this->csvFile([
            [
                'titel' => 'Unbegrenzte Gruppe',
                'gruppengroesse_min' => '5',
                'gruppengroesse_max' => 'unsinn',
                'gruppengroesse_unbegrenzt' => 'ja',
            ],
        ]);

        $response = $this->post('/import/hochladen', ['file' => $file]);
        $location = $response->headers->get('Location');

        $this->get($location)->assertInertia(fn ($page) => $page
            ->component('Import/Preview')
            ->where('rows.0.errors', [])
            ->where('rows.0.fields.group_size_no_max', true)
            ->where('rows.0.fields.group_size_max', null)
        );
    }

    public function test_file_without_any_data_rows_is_rejected_with_a_clear_message(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $response = $this->post('/import/hochladen', ['file' => $this->csvFile([])]);

        $response->assertSessionHasErrors(['file' => 'Die Datei enthält keine Datenzeilen (nur eine Kopfzeile oder komplett leer).']);
    }

    public function test_file_with_too_many_rows_is_rejected_with_a_clear_message(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $rows = array_fill(0, 501, ['titel' => 'Zeile']);

        $response = $this->post('/import/hochladen', ['file' => $this->csvFile($rows)]);

        $response->assertSessionHasErrors('file');
        $this->assertStringContainsString(
            'maximal 500 Zeilen',
            session('errors')->get('file')[0]
        );
    }

    public function test_file_with_unrelated_header_is_rejected_before_per_row_validation(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Vorname', 'Nachname', 'E-Mail'], ',', '"', '\\');
        fputcsv($stream, ['Max', 'Mustermann', 'max@example.test'], ',', '"', '\\');
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        $file = UploadedFile::fake()->createWithContent('fachfremd.csv', $content);

        $response = $this->post('/import/hochladen', ['file' => $file]);

        $response->assertSessionHasErrors('file');
        $this->assertStringContainsString(
            'Kopfzeile stimmt mit keiner erwarteten Spalte',
            session('errors')->get('file')[0]
        );
    }

    public function test_corrupt_xlsx_file_is_rejected_with_a_clear_message_instead_of_a_server_error(): void
    {
        $this->loginAsPortalUser('sub-coord', ['coordination']);

        // Eine Datei mit .xlsx-Endung, die mit der ZIP-Signatur beginnt (damit
        // phpspreadsheet sie als Xlsx-Kandidat erkennt und nicht auf den
        // nachsichtigen CSV-Fallback-Reader ausweicht), aber kein gueltiges
        // ZIP/OOXML-Archiv ist (z.B. eine beschaedigte Datei) - phpspreadsheet
        // wirft hierbei intern verschiedene Exception-Typen, keine
        // RuntimeException (siehe ImportParsingService::parseXlsx()).
        $file = UploadedFile::fake()->createWithContent('import.xlsx', "PK\x03\x04Das ist kein gueltiges ZIP-Archiv.");

        $response = $this->post('/import/hochladen', ['file' => $file]);

        $response->assertSessionHasErrors('file');
        $this->assertStringContainsString(
            'konnte nicht als Excel-Datei',
            session('errors')->get('file')[0]
        );
    }

    public function test_duplicate_title_in_file_and_in_stock_is_flagged(): void
    {
        MethodVersion::factory()->published()->create(['title' => 'Bestehende Methode']);

        $this->loginAsPortalUser('sub-coord', ['coordination']);

        $file = $this->csvFile([
            ['titel' => 'Bestehende Methode'],
            ['titel' => 'Ganz Neu'],
            ['titel' => 'Ganz Neu'],
        ]);

        $response = $this->post('/import/hochladen', ['file' => $file]);
        $location = $response->headers->get('Location');

        $this->get($location)->assertInertia(fn ($page) => $page
            ->component('Import/Preview')
            ->where('rows.0.duplicate.classification', 'identical')
            ->where('rows.0.duplicate.source', 'bestand')
            ->where('rows.1.duplicate.classification', 'identical')
            ->where('rows.1.duplicate.source', 'datei')
            ->where('rows.2.duplicate.classification', 'identical')
            ->where('rows.2.duplicate.source', 'datei')
        );
    }
}
