<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\MethodVersion;
use App\Modules\Methods\Models\MethodVersionAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F-07 Anhänge (M06, PROJECT_SPEC.md Abschnitt 8): Upload, Benennung,
 * Entfernung und Download optionaler Materialien (PDF/Word/Excel/
 * PowerPoint/Bilder) je Methodenstand. Dateien liegen auf dem
 * `protected`-Disk (wie Editor-Bilder, siehe
 * MethodController::uploadImage()-Docblock) unter
 * `methoden/{method_id}/{version_id}/anhaenge/{uuid}.{ext}` - nur über
 * eine authentifizierte, eigentums-/rollengeprüfte Route ausgeliefert
 * (siehe MethodAttachmentController::download()).
 */
final class AttachmentService
{
    /**
     * Erlaubte Formate (PROJECT_SPEC.md Abschnitt 8: "PDF, Word, Excel,
     * PowerPoint und Bilder"). Je Endung eine feste erwartete
     * MIME-Type-Menge, da Browser/Betriebssysteme für dieselbe Endung
     * unterschiedliche, aber bekannte MIME-Types senden (z. B. `.docx`
     * sowohl mit dem offiziellen Open-XML-Type als auch gelegentlich
     * `application/octet-stream`); geprüft wird dennoch zusätzlich per
     * Laravel-eigener Dateiinhaltserkennung (`UploadedFile::extension()`
     * basiert auf dem erkannten MIME-Type, nicht dem Client-Dateinamen).
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_MIME_TYPES_BY_EXTENSION = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'ppt' => ['application/vnd.ms-powerpoint'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
    ];

    public function __construct(private readonly AttachmentSettingsService $settings) {}

    /** @throws ValidationException */
    public function store(MethodVersion $version, UploadedFile $file, ?string $displayName, string $uploadedBy): MethodVersionAttachment
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mimeType = (string) $file->getMimeType();
        $maxBytes = $this->settings->maxSizeBytes();

        if (! array_key_exists($extension, self::ALLOWED_MIME_TYPES_BY_EXTENSION)) {
            throw ValidationException::withMessages(['file' => 'Dateiformat nicht erlaubt. Erlaubt: PDF, Word, Excel, PowerPoint, Bilder.']);
        }

        if (! in_array($mimeType, self::ALLOWED_MIME_TYPES_BY_EXTENSION[$extension], true)) {
            throw ValidationException::withMessages(['file' => 'Dateiinhalt entspricht nicht der angegebenen Dateiendung.']);
        }

        if ($file->getSize() === false || $file->getSize() > $maxBytes) {
            $maxMb = number_format($maxBytes / (1024 * 1024), 1, ',', '.');

            throw ValidationException::withMessages(['file' => "Datei ist zu groß (Limit: {$maxMb} MB)."]);
        }

        $storedFilename = Str::uuid()->toString().'.'.$extension;
        $directory = $this->directoryFor($version);
        $file->storeAs($directory, $storedFilename, 'protected');

        $nextPosition = 1 + (int) $version->attachments()->max('position');

        return $version->attachments()->create([
            'display_name' => $displayName !== null && trim($displayName) !== '' ? trim($displayName) : $file->getClientOriginalName(),
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => "{$directory}/{$storedFilename}",
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size_bytes' => $file->getSize(),
            'position' => $nextPosition,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    public function rename(MethodVersionAttachment $attachment, string $displayName): void
    {
        $displayName = trim($displayName);

        if ($displayName === '') {
            throw ValidationException::withMessages(['display_name' => 'Bezeichnung darf nicht leer sein.']);
        }

        $attachment->update(['display_name' => $displayName]);
    }

    public function delete(MethodVersionAttachment $attachment): void
    {
        Storage::disk('protected')->delete($attachment->stored_path);
        $attachment->delete();
    }

    /**
     * Kopiert alle Anhänge eines Standes physisch zu einem neuen Stand
     * (neu geöffneter Entwurf, Duplikat, Historien-Wiederherstellung) -
     * siehe Migrations-Docblock für die Begründung, warum nicht einfach
     * dieselbe Datei referenziert wird.
     */
    public function copyAllTo(MethodVersion $source, MethodVersion $target): void
    {
        foreach ($source->attachments as $attachment) {
            $extension = $attachment->extension;
            $storedFilename = Str::uuid()->toString().'.'.$extension;
            $directory = $this->directoryFor($target);
            $newPath = "{$directory}/{$storedFilename}";

            Storage::disk('protected')->copy($attachment->stored_path, $newPath);

            $target->attachments()->create([
                'display_name' => $attachment->display_name,
                'original_filename' => $attachment->original_filename,
                'stored_path' => $newPath,
                'mime_type' => $attachment->mime_type,
                'extension' => $extension,
                'size_bytes' => $attachment->size_bytes,
                'position' => $attachment->position,
                'uploaded_by' => $attachment->uploaded_by,
            ]);
        }
    }

    private function directoryFor(MethodVersion $version): string
    {
        return "methoden/{$version->method_id}/{$version->id}/anhaenge";
    }
}
