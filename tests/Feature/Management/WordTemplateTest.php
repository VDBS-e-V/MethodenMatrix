<?php

namespace Tests\Feature\Management;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\Tag;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;
use ZipArchive;

/**
 * F-11 Export, Word-Platzhalter-Vorlage (2026-12-26, auf ausdrücklichen
 * Wunsch des Projektverantwortlichen im Chat ergänzt, siehe
 * docs/DECISIONS.md): Upload/Ersetzen/Entfernen der globalen
 * Platzhalter-Vorlage (manager-gated wie die PDF-Deckblatt-Vorlage)
 * sowie die eigentliche Wirkung - dass die Platzhalter beim Word-Export
 * durch die echten Methodenfelder ersetzt werden, Zeilenumbrüche in
 * Material/Durchführung erhalten bleiben und ohne hinterlegte Vorlage
 * weiterhin das bisherige, fest aufgebaute Layout (MethodWordService)
 * greift.
 */
class WordTemplateTest extends TestCase
{
    use ActsAsPortalUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        InstallerLock::markInstalled();
        $this->fakePortal();
        Storage::fake('protected');
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/'.InstallerLock::LOCK_FILE));

        parent::tearDown();
    }

    public function test_team_role_cannot_upload_or_delete_template(): void
    {
        $this->loginAsPortalUser('sub-team', ['team']);

        $this->post('/verwaltung/word-vorlage', ['file' => $this->fakeTemplate(['${titel}'])])->assertForbidden();
        $this->delete('/verwaltung/word-vorlage')->assertForbidden();
    }

    public function test_non_docx_upload_is_rejected(): void
    {
        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $response = $this->post('/verwaltung/word-vorlage', [
            'file' => UploadedFile::fake()->create('vorlage.pdf', 10),
        ]);

        $response->assertSessionHasErrors('file');
        Storage::disk('protected')->assertDirectoryEmpty('verwaltung/word-vorlage');
    }

    public function test_upload_replace_and_delete_cycle(): void
    {
        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/verwaltung/word-vorlage', ['file' => $this->fakeTemplate(['${titel}'], 'erste-vorlage.docx')])
            ->assertSessionHasNoErrors();

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page
            ->where('wordTemplate.originalFilename', 'erste-vorlage.docx')
        );

        $firstStoredPath = Storage::disk('protected')->allFiles('verwaltung/word-vorlage')[0];

        $this->post('/verwaltung/word-vorlage', ['file' => $this->fakeTemplate(['${titel}'], 'zweite-vorlage.docx')])
            ->assertSessionHasNoErrors();

        Storage::disk('protected')->assertMissing($firstStoredPath);
        $this->assertCount(1, Storage::disk('protected')->allFiles('verwaltung/word-vorlage'));

        $this->get('/verwaltung')->assertInertia(fn ($page) => $page
            ->where('wordTemplate.originalFilename', 'zweite-vorlage.docx')
        );

        $this->delete('/verwaltung/word-vorlage')->assertSessionHasNoErrors();

        $this->assertCount(0, Storage::disk('protected')->allFiles('verwaltung/word-vorlage'));
        $this->get('/verwaltung')->assertInertia(fn ($page) => $page->where('wordTemplate', null));
    }

    public function test_template_placeholders_are_filled_with_the_methods_values(): void
    {
        $phase = Phase::factory()->create(['name' => 'Aufwärmen']);
        $socialForm = SocialForm::factory()->create(['name' => 'Plenum']);

        $method = Method::factory()->create();
        $version = MethodVersion::factory()->published()->for($method)->create([
            'title' => 'Blitzlichtrunde',
            'short_description' => 'Kurze Vorschau',
            'phase_id' => $phase->id,
            'duration_min_minutes' => 10,
            'duration_max_minutes' => 20,
            'group_size_min' => 4,
            'group_size_max' => 12,
            'group_size_no_max' => false,
            'location' => 'indoor',
            'material_html' => '<p>Moderationskarten</p>',
            'durchfuehrung_html' => '<p>Erster Absatz</p><p>Zweiter Absatz</p>',
        ]);
        $version->socialForms()->attach($socialForm->id);
        $tag = Tag::query()->create(['name' => 'Bewegung']);
        $version->tags()->attach($tag);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $this->post('/verwaltung/word-vorlage', ['file' => $this->fakeTemplate([
            'Titel: ${titel}',
            'Kurzbeschreibung: ${kurzbeschreibung}',
            'Phase: ${phase}',
            'Dauer: ${dauer}',
            'Gruppengröße: ${gruppengroesse}',
            'Sozialform: ${sozialformen}',
            'Durchführungsort: ${durchfuehrungsort}',
            'Schlagwörter: ${schlagwoerter}',
            'Material: ${material}',
            'Durchführung: ${durchfuehrung}',
            'Hinweis: [${entwurfshinweis}]',
        ])])->assertSessionHasNoErrors();

        $documentXml = $this->documentXmlOf($this->get("/export/methoden/{$method->id}/word")->getContent());

        $this->assertStringContainsString('Titel: Blitzlichtrunde', $documentXml);
        $this->assertStringContainsString('Kurzbeschreibung: Kurze Vorschau', $documentXml);
        $this->assertStringContainsString('Phase: Aufwärmen', $documentXml);
        $this->assertStringContainsString('Dauer: 10', $documentXml);
        $this->assertStringContainsString('Gruppengröße: 4', $documentXml);
        $this->assertStringContainsString('Sozialform: Plenum', $documentXml);
        $this->assertStringContainsString('Schlagwörter: Bewegung', $documentXml);
        $this->assertStringContainsString('Material: Moderationskarten', $documentXml);
        // Zwei Absätze in durchfuehrung_html müssen als Word-Zeilenumbruch
        // (<w:br/>) ankommen, nicht als rohes "\n" (würde in OOXML
        // ignoriert) und nicht als zusammengefallener Fließtext.
        $this->assertStringContainsString('Erster Absatz', $documentXml);
        $this->assertStringContainsString('Zweiter Absatz', $documentXml);
        $this->assertStringContainsString('<w:br/>', $documentXml);
        // Veröffentlichter Export: kein Entwurfshinweis.
        $this->assertStringContainsString('Hinweis: []', $documentXml);
        // Keine rohen, nicht ersetzten Platzhalter mehr im Ergebnis.
        $this->assertStringNotContainsString('${', $documentXml);
    }

    public function test_entwurfshinweis_placeholder_is_only_filled_for_draft_preview(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner', 'title' => 'Entwurfstitel']);

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->post('/verwaltung/word-vorlage', ['file' => $this->fakeTemplate(['[${entwurfshinweis}] ${titel}'])])
            ->assertSessionHasNoErrors();

        $documentXml = $this->documentXmlOf(
            $this->get("/export/methoden/{$method->id}/entwurf/word-vorschau")->getContent()
        );

        $this->assertStringContainsString('ENTWURF', $documentXml);
        $this->assertStringContainsString('Entwurfstitel', $documentXml);
    }

    public function test_without_uploaded_template_the_existing_layout_is_used(): void
    {
        $method = Method::factory()->create();
        MethodVersion::factory()->published()->for($method)->create(['title' => 'Ohne Vorlage']);

        $this->loginAsPortalUser('sub-coordination', ['coordination']);

        $documentXml = $this->documentXmlOf($this->get("/export/methoden/{$method->id}/word")->getContent());

        $this->assertStringContainsString('Ohne Vorlage', $documentXml);
    }

    /** @param  list<string>  $paragraphs */
    private function fakeTemplate(array $paragraphs, string $name = 'vorlage.docx'): UploadedFile
    {
        $phpWord = new PhpWord;
        $section = $phpWord->addSection();

        foreach ($paragraphs as $paragraph) {
            $section->addText($paragraph);
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'methodenmatrix-test-template-');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        $content = file_get_contents($tempPath);
        @unlink($tempPath);

        return UploadedFile::fake()->createWithContent($name, (string) $content);
    }

    private function documentXmlOf(string $docxContent): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'methodenmatrix-test-docx-');
        file_put_contents($tmpFile, $docxContent);

        $zip = new ZipArchive;
        $zip->open($tmpFile);
        $documentXml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmpFile);

        return $documentXml;
    }
}
