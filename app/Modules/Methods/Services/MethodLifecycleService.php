<?php

namespace App\Modules\Methods\Services;

use App\Modules\Auth\Support\RoleAuthorizer;
use App\Modules\Methods\Exceptions\ForeignDraftException;
use App\Modules\Methods\Models\Method;
use App\Modules\Methods\Models\MethodVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * F-03/F-04 Lebenszyklus einer Methode (M03): Entwurf anlegen/speichern,
 * Veroeffentlichen (atomarer Austausch inkl. 60-Tage-Historie), Verwerfen,
 * Duplizieren, Archivieren/Wiederherstellen, Wiederherstellen eines
 * historischen Standes als neue Veroeffentlichung, endgueltiges Loeschen.
 * Pflichtfeldpruefung ausschliesslich bei Veroeffentlichung
 * (PROJECT_SPEC.md Abschnitt 4/5); Entwuerfe duerfen unvollstaendig
 * gespeichert werden.
 */
final class MethodLifecycleService
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
        private readonly AttachmentService $attachments,
        private readonly TagService $tags = new TagService,
    ) {}

    public function createWithDraft(string $portalUserSub): Method
    {
        return DB::transaction(function () use ($portalUserSub) {
            $method = Method::create(['created_by' => $portalUserSub]);

            $method->versions()->create([
                'status' => MethodVersion::STATUS_DRAFT,
                'created_by' => $portalUserSub,
                'updated_by' => $portalUserSub,
            ]);

            return $method->load('draft');
        });
    }

    /**
     * Liefert den aktiven Entwurf; legt bei Bedarf einen neuen aus dem
     * veroeffentlichten Stand an. Prueft Eigentuemerschaft: ein fremder,
     * bereits bestehender Entwurf wird nicht offengelegt (siehe
     * ForeignDraftException), ausser fuer Administration.
     *
     * @param  list<string>  $roles
     *
     * @throws ForeignDraftException
     */
    public function openDraft(Method $method, string $portalUserSub, array $roles): MethodVersion
    {
        return DB::transaction(function () use ($method, $portalUserSub, $roles) {
            /** @var MethodVersion|null $existing */
            $existing = $method->versions()
                ->where('status', MethodVersion::STATUS_DRAFT)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->created_by !== $portalUserSub && ! RoleAuthorizer::canManageForeignDrafts($roles)) {
                    throw new ForeignDraftException;
                }

                return $existing;
            }

            $published = $method->versions()
                ->where('status', MethodVersion::STATUS_PUBLISHED)
                ->first();

            $newDraft = $method->versions()->create([
                'status' => MethodVersion::STATUS_DRAFT,
                'created_by' => $portalUserSub,
                'updated_by' => $portalUserSub,
                ...$this->copyableAttributes($published),
            ]);

            if ($published !== null) {
                $newDraft->socialForms()->sync($published->socialForms()->pluck('social_forms.id'));
                $newDraft->tags()->sync($published->tags()->pluck('tags.id'));
                $this->attachments->copyAllTo($published, $newDraft);
            }

            return $newDraft;
        });
    }

    /**
     * Entwurf speichern. Entwuerfe duerfen unvollstaendig sein - keine
     * Pflichtfeldpruefung hier (PROJECT_SPEC.md Abschnitt 4/5).
     * `short_description`/`method_type_id`/`location` (M10) sind
     * optionale Metadaten, keine Pflichtfelder - daher auch hier ohne
     * Besonderheit einfach mitgespeichert. `tagNames` loest
     * {@see TagService::resolveOrCreateMany()} auf und legt dabei bei
     * Bedarf neue Tags automatisch an (gleiches Prinzip wie
     * Workshop-Reihen beim Import).
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $socialFormIds
     * @param  list<string>  $tagNames
     */
    public function saveDraft(MethodVersion $draft, array $data, array $socialFormIds, string $portalUserSub, array $tagNames = []): MethodVersion
    {
        $groupSizeNoMax = (bool) ($data['group_size_no_max'] ?? false);

        $draft->fill([
            'title' => $data['title'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'material_html' => $this->sanitizer->sanitize($data['material_html'] ?? null),
            'material_not_required' => (bool) ($data['material_not_required'] ?? false),
            'durchfuehrung_html' => $this->sanitizer->sanitize($data['durchfuehrung_html'] ?? null),
            'duration_min_minutes' => $data['duration_min_minutes'] ?? null,
            'duration_max_minutes' => $data['duration_max_minutes'] ?? null,
            'group_size_min' => $data['group_size_min'] ?? null,
            'group_size_max' => $groupSizeNoMax ? null : ($data['group_size_max'] ?? null),
            'group_size_no_max' => $groupSizeNoMax,
            'phase_id' => $data['phase_id'] ?? null,
            'method_type_id' => $data['method_type_id'] ?? null,
            'location' => $data['location'] ?? null,
            'updated_by' => $portalUserSub,
        ]);
        $draft->save();
        $draft->socialForms()->sync($socialFormIds);
        $draft->tags()->sync($this->tags->resolveOrCreateMany($tagNames)->pluck('id'));

        return $draft->refresh();
    }

    /**
     * Veroeffentlicht einen Entwurf: Pflichtfeldpruefung, danach
     * atomarer Austausch - bisheriger veroeffentlichter Stand wird
     * historisch (60 Tage erreichbar), der Entwurf wird zum neuen
     * veroeffentlichten Stand.
     *
     * @throws ValidationException
     */
    public function publish(MethodVersion $draft, string $portalUserSub): MethodVersion
    {
        $this->validateForPublication($draft);

        return DB::transaction(function () use ($draft, $portalUserSub) {
            $method = $draft->method()->lockForUpdate()->first();

            $method->versions()
                ->where('status', MethodVersion::STATUS_PUBLISHED)
                ->update([
                    'status' => MethodVersion::STATUS_HISTORICAL,
                    'retire_at' => now()->addDays(MethodVersion::HISTORY_RETENTION_DAYS),
                ]);

            $draft->forceFill([
                'status' => MethodVersion::STATUS_PUBLISHED,
                'published_at' => now(),
                'updated_by' => $portalUserSub,
                'locked_by' => null,
                'lock_token' => null,
                'locked_at' => null,
                'lock_expires_at' => null,
            ])->save();

            return $draft->refresh();
        });
    }

    /** Entwurf ohne Veroeffentlichung verwerfen; war es der einzige Stand, verschwindet die Methode vollstaendig. */
    public function discardDraft(MethodVersion $draft): void
    {
        $method = $draft->method;
        $methodId = $method->id;
        $draftId = $draft->id;

        DB::transaction(function () use ($draft, $method) {
            $draft->delete();

            if ($method->versions()->count() === 0) {
                $method->delete();
            }
        });

        // Physische Anhang-/Editorbild-Dateien des verworfenen Entwurfs
        // entfernen (DB-Cascade löscht nur die Datenbankzeilen, siehe
        // Migrations-Docblock von method_version_attachments).
        Storage::disk('protected')->deleteDirectory("methoden/{$methodId}/{$draftId}");
    }

    /** Erzeugt eine eigenstaendige neue Methode mit einem Entwurf, der den Inhalt des angegebenen Standes uebernimmt. */
    public function duplicate(MethodVersion $source, string $portalUserSub): Method
    {
        return DB::transaction(function () use ($source, $portalUserSub) {
            $method = Method::create(['created_by' => $portalUserSub]);

            $draft = $method->versions()->create([
                'status' => MethodVersion::STATUS_DRAFT,
                'created_by' => $portalUserSub,
                'updated_by' => $portalUserSub,
                ...$this->copyableAttributes($source),
            ]);
            $draft->socialForms()->sync($source->socialForms()->pluck('social_forms.id'));
            $draft->tags()->sync($source->tags()->pluck('tags.id'));
            $this->attachments->copyAllTo($source, $draft);

            return $method->load('draft');
        });
    }

    public function archive(Method $method): void
    {
        $method->update(['archived_at' => now()]);
    }

    public function unarchive(Method $method): void
    {
        $method->update(['archived_at' => null]);
    }

    /** Endgueltiges Loeschen ausschliesslich nach vorheriger Archivierung (PROJECT_SPEC.md Abschnitt 6). */
    public function delete(Method $method): void
    {
        if (! $method->isArchived()) {
            throw new LogicException('Methode muss vor dem endgültigen Löschen archiviert werden.');
        }

        $methodId = $method->id;
        $method->delete();

        // Physische Dateien aller Staende (Anhaenge, Editorbilder) in
        // einem Rutsch entfernen - DB-Cascade loescht nur die Zeilen.
        Storage::disk('protected')->deleteDirectory("methoden/{$methodId}");
    }

    /**
     * Stellt einen erreichbaren historischen Stand als neue
     * Veroeffentlichung wieder her (PROJECT_SPEC.md Abschnitt 5): der
     * historische Stand selbst bleibt unveraendert in der Historie
     * erhalten, es entsteht eine neue veroeffentlichte Kopie.
     *
     * @throws LogicException
     */
    public function restoreHistorical(MethodVersion $historical, string $portalUserSub): MethodVersion
    {
        if (! $historical->isHistorical() || ! $historical->isAccessible()) {
            throw new LogicException('Historischer Stand ist nicht (mehr) wiederherstellbar.');
        }

        return DB::transaction(function () use ($historical, $portalUserSub) {
            $method = $historical->method()->lockForUpdate()->first();

            $method->versions()
                ->where('status', MethodVersion::STATUS_PUBLISHED)
                ->update([
                    'status' => MethodVersion::STATUS_HISTORICAL,
                    'retire_at' => now()->addDays(MethodVersion::HISTORY_RETENTION_DAYS),
                ]);

            $restored = $method->versions()->create([
                'status' => MethodVersion::STATUS_PUBLISHED,
                'published_at' => now(),
                'created_by' => $historical->created_by,
                'updated_by' => $portalUserSub,
                ...$this->copyableAttributes($historical),
            ]);
            $restored->socialForms()->sync($historical->socialForms()->pluck('social_forms.id'));
            $restored->tags()->sync($historical->tags()->pluck('tags.id'));
            $this->attachments->copyAllTo($historical, $restored);

            return $restored;
        });
    }

    /** @return array<string, mixed> */
    private function copyableAttributes(?MethodVersion $source): array
    {
        if ($source === null) {
            return [];
        }

        $attributes = [
            'title' => $source->title,
            'short_description' => $source->short_description,
            'material_html' => $source->material_html,
            'material_not_required' => $source->material_not_required,
            'durchfuehrung_html' => $source->durchfuehrung_html,
            'duration_min_minutes' => $source->duration_min_minutes,
            'duration_max_minutes' => $source->duration_max_minutes,
            'group_size_min' => $source->group_size_min,
            'group_size_max' => $source->group_size_max,
            'group_size_no_max' => $source->group_size_no_max,
            'phase_id' => $source->phase_id,
            'method_type_id' => $source->method_type_id,
            'location' => $source->location,
        ];

        // socialForms/tags werden nach dem Anlegen separat synchronisiert,
        // da die Pivot-Zuordnung einen bereits gespeicherten Datensatz
        // voraussetzt (siehe Aufrufer).
        return $attributes;
    }

    private function validateForPublication(MethodVersion $draft): void
    {
        Validator::make(
            [
                'title' => $draft->title,
                'material_html' => $draft->material_html,
                'material_not_required' => $draft->material_not_required,
                'durchfuehrung_html' => $draft->durchfuehrung_html,
                'duration_min_minutes' => $draft->duration_min_minutes,
                'duration_max_minutes' => $draft->duration_max_minutes,
                'group_size_min' => $draft->group_size_min,
                'group_size_max' => $draft->group_size_max,
                'group_size_no_max' => $draft->group_size_no_max,
                'phase_id' => $draft->phase_id,
                'social_form_ids' => $draft->socialForms()->pluck('social_forms.id')->all(),
            ],
            [
                'title' => ['required', 'string'],
                'material_html' => ['required_if:material_not_required,false', 'nullable', 'string'],
                'durchfuehrung_html' => ['required', 'string'],
                'duration_min_minutes' => ['required', 'integer', 'min:1'],
                'duration_max_minutes' => ['required', 'integer', 'min:1', 'gte:duration_min_minutes'],
                'group_size_min' => ['required', 'integer', 'min:1'],
                'group_size_max' => ['required_if:group_size_no_max,false', 'nullable', 'integer', 'gte:group_size_min'],
                'phase_id' => ['required', 'exists:phases,id'],
                'social_form_ids' => ['required', 'array', 'min:1'],
            ],
            [
                'title.required' => 'Titel ist Pflicht.',
                'material_html.required_if' => 'Material ist Pflicht, sofern nicht "kein Material erforderlich" angegeben ist.',
                'durchfuehrung_html.required' => 'Durchführung ist Pflicht.',
                'duration_min_minutes.required' => 'Dauer (Minimum) ist Pflicht.',
                'duration_max_minutes.required' => 'Dauer (Maximum) ist Pflicht.',
                'duration_max_minutes.gte' => 'Maximale Dauer muss mindestens der minimalen Dauer entsprechen.',
                'group_size_min.required' => 'Gruppengröße (Minimum) ist Pflicht.',
                'group_size_max.required_if' => 'Gruppengröße (Maximum) ist Pflicht, sofern nicht "keine Obergrenze" angegeben ist.',
                'group_size_max.gte' => 'Maximale Gruppengröße muss mindestens der minimalen Gruppengröße entsprechen.',
                'phase_id.required' => 'Phase ist Pflicht.',
                'social_form_ids.required' => 'Mindestens eine Sozialform ist Pflicht.',
            ]
        )->validate();
    }
}
