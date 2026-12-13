<?php

namespace Tests\Feature\Methods;

use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\MethodVersionAttachment;
use App\Modules\Methods\Services\AttachmentSettingsService;
use App\Support\Installer\InstallerLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\ActsAsPortalUser;
use Tests\TestCase;

/**
 * F-07 Anhänge (M06, PROJECT_SPEC.md Abschnitt 8). Upload/Benennung/
 * Entfernung nur auf dem aktiven Entwurf; Download je nach
 * Standsichtbarkeit (siehe MethodAttachmentController-Docblock).
 */
class AttachmentTest extends TestCase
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

    public function test_owner_can_upload_attachment_to_own_draft(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $draft = MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->post("/methoden/{$method->id}/entwurf/anhaenge", [
            'file' => UploadedFile::fake()->create('material.pdf', 100, 'application/pdf'),
            'display_name' => 'Arbeitsblatt',
        ])->assertSessionHasNoErrors();

        $attachment = MethodVersionAttachment::query()->where('method_version_id', $draft->id)->sole();
        $this->assertSame('Arbeitsblatt', $attachment->display_name);
        $this->assertSame('pdf', $attachment->extension);
        Storage::disk('protected')->assertExists($attachment->stored_path);
    }

    public function test_disallowed_file_extension_is_rejected(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->post("/methoden/{$method->id}/entwurf/anhaenge", [
            'file' => UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, MethodVersionAttachment::query()->count());
    }

    public function test_file_exceeding_configured_size_limit_is_rejected(): void
    {
        app(AttachmentSettingsService::class)->setMaxSizeBytes(1024 * 1024); // 1 MB

        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->post("/methoden/{$method->id}/entwurf/anhaenge", [
            'file' => UploadedFile::fake()->create('groß.pdf', 2000, 'application/pdf'), // 2 MB
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, MethodVersionAttachment::query()->count());
    }

    public function test_owner_can_rename_and_remove_attachment(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $draft = MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $attachment = MethodVersionAttachment::factory()->for($draft, 'methodVersion')->create();
        Storage::disk('protected')->put($attachment->stored_path, 'inhalt');

        $this->loginAsPortalUser('sub-owner', ['coordination']);

        $this->patch("/methoden/{$method->id}/entwurf/anhaenge/{$attachment->id}", [
            'display_name' => 'Neuer Name',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Neuer Name', $attachment->fresh()->display_name);

        $this->delete("/methoden/{$method->id}/entwurf/anhaenge/{$attachment->id}")->assertRedirect();
        $this->assertNull(MethodVersionAttachment::find($attachment->id));
        Storage::disk('protected')->assertMissing($attachment->stored_path);
    }

    public function test_foreign_person_cannot_manage_attachments_of_a_draft_they_do_not_own(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $draft = MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $attachment = MethodVersionAttachment::factory()->for($draft, 'methodVersion')->create();

        $this->loginAsPortalUser('sub-other', ['coordination']);

        $this->post("/methoden/{$method->id}/entwurf/anhaenge", [
            'file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertNotFound();
        $this->delete("/methoden/{$method->id}/entwurf/anhaenge/{$attachment->id}")->assertNotFound();
    }

    public function test_published_attachment_download_requires_content_access(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $published = MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $attachment = MethodVersionAttachment::factory()->for($published, 'methodVersion')->create();
        Storage::disk('protected')->put($attachment->stored_path, 'inhalt');

        // Rolle ohne Inhaltsrecht (ACCESS_NONE, siehe RoleAuthorizer-MVP-Rollen).
        $this->loginAsPortalUser('sub-none', ['vereinsmitglied']);
        $this->get("/methoden/{$method->id}/staende/{$published->id}/anhaenge/{$attachment->id}")->assertForbidden();

        $this->loginAsPortalUser('sub-team', ['team']);
        $this->get("/methoden/{$method->id}/staende/{$published->id}/anhaenge/{$attachment->id}")->assertOk();
    }

    public function test_draft_attachment_is_not_downloadable_by_a_foreign_person(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $draft = MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $attachment = MethodVersionAttachment::factory()->for($draft, 'methodVersion')->create();
        Storage::disk('protected')->put($attachment->stored_path, 'inhalt');

        // 'coordination' statt 'administration': Administration DARF fremde
        // Entwuerfe verwalten (RoleAuthorizer::canManageForeignDrafts(),
        // siehe MethodLifecycleAcceptanceTest) - fuer den "wirklich fremde
        // Person ohne Zugriff"-Fall hier also eine andere Verwaltungsrolle.
        $this->loginAsPortalUser('sub-other', ['coordination']);
        $this->get("/methoden/{$method->id}/staende/{$draft->id}/anhaenge/{$attachment->id}")->assertNotFound();

        $this->loginAsPortalUser('sub-owner', ['coordination']);
        $this->get("/methoden/{$method->id}/staende/{$draft->id}/anhaenge/{$attachment->id}")->assertOk();
    }

    public function test_opening_a_new_draft_physically_copies_attachments_of_the_published_version(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $published = MethodVersion::factory()->published()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        $attachment = MethodVersionAttachment::factory()->for($published, 'methodVersion')->create();
        Storage::disk('protected')->put($attachment->stored_path, 'inhalt');

        $this->loginAsPortalUser('sub-owner', ['coordination']);
        $this->get("/methoden/{$method->id}/bearbeiten")->assertOk();

        $draft = $method->fresh()->draft;
        $this->assertNotNull($draft);
        $copied = MethodVersionAttachment::query()->where('method_version_id', $draft->id)->sole();

        $this->assertSame($attachment->display_name, $copied->display_name);
        $this->assertNotSame($attachment->stored_path, $copied->stored_path);
        Storage::disk('protected')->assertExists($copied->stored_path);
        Storage::disk('protected')->assertExists($attachment->stored_path);
    }

    public function test_discarding_a_draft_removes_its_attachment_files(): void
    {
        $method = Method::factory()->create(['created_by' => 'sub-owner']);
        $draft = MethodVersion::factory()->for($method)->create(['created_by' => 'sub-owner', 'updated_by' => 'sub-owner']);
        // AttachmentService::directoryFor()-Konvention bewusst nachgebildet
        // (statt des Factory-Standardpfads 'test-anhaenge/...'): das
        // Verwerfen eines Entwurfs raeumt physisch das Verzeichnis
        // "methoden/{method}/{version}" auf (MethodLifecycleService::discardDraft()),
        // der generische Factory-Pfad liegt bewusst ausserhalb davon.
        $attachment = MethodVersionAttachment::factory()->for($draft, 'methodVersion')->create([
            'stored_path' => "methoden/{$method->id}/{$draft->id}/anhaenge/".Str::uuid().'.pdf',
        ]);
        Storage::disk('protected')->put($attachment->stored_path, 'inhalt');

        $this->loginAsPortalUser('sub-owner', ['coordination']);
        $this->delete("/methoden/{$method->id}/entwurf")->assertRedirect();

        Storage::disk('protected')->assertMissing($attachment->stored_path);
    }
}
