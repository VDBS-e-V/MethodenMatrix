<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\PdfTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * F-11 Export, Deckblatt-Vorlage (M09, auf ausdrücklichen Wunsch des
 * Projektverantwortlichen im Chat ergänzt, siehe docs/DECISIONS.md): eine
 * von der Verwaltung hochladbare, einzelne PDF-Datei, die
 * {@see \App\Modules\Methods\Services\MethodPdfService::withCoverTemplate()}
 * jedem erzeugten Export (Einzel-PDF und Sammel-PDF) als Deckblatt
 * voranstellt. Genau ein globaler Stand (kein Verlauf, keine
 * Versionierung) - ein neuer Upload ersetzt den vorherigen, analog zum
 * Größenlimit in {@see AttachmentSettingsService}. Datei liegt auf dem
 * `protected`-Disk (wie Anhänge/Editor-Bilder), da sie keinen eigenen
 * Zugriffsschutz braucht (nur serverseitig gelesen, nie direkt
 * ausgeliefert).
 */
final class PdfTemplateService
{
    /** Obergrenze: ein Deckblatt ist typischerweise ein bis zwei Seiten, 10 MiB sind großzügig bemessen. */
    public const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    private const DIRECTORY = 'verwaltung/pdf-vorlage';

    public function hasTemplate(): bool
    {
        return $this->current()->stored_path !== null;
    }

    public function originalFilename(): ?string
    {
        return $this->current()->original_filename;
    }

    public function sizeBytes(): ?int
    {
        return $this->current()->size_bytes;
    }

    public function bytes(): ?string
    {
        $template = $this->current();

        if ($template->stored_path === null || ! Storage::disk('protected')->exists($template->stored_path)) {
            return null;
        }

        return Storage::disk('protected')->get($template->stored_path);
    }

    /** @throws ValidationException */
    public function store(UploadedFile $file, string $uploadedBy): void
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mimeType = (string) $file->getMimeType();

        if ($extension !== 'pdf' || $mimeType !== 'application/pdf') {
            throw ValidationException::withMessages(['file' => 'Nur PDF-Dateien sind als Deckblatt-Vorlage erlaubt.']);
        }

        if ($file->getSize() === false || $file->getSize() > self::MAX_SIZE_BYTES) {
            $maxMb = number_format(self::MAX_SIZE_BYTES / (1024 * 1024), 1, ',', '.');

            throw ValidationException::withMessages(['file' => "Datei ist zu groß (Limit: {$maxMb} MB)."]);
        }

        $template = $this->current();
        $previousPath = $template->stored_path;

        $storedFilename = Str::uuid()->toString().'.pdf';
        $file->storeAs(self::DIRECTORY, $storedFilename, 'protected');

        $template->update([
            'stored_path' => self::DIRECTORY.'/'.$storedFilename,
            'original_filename' => $file->getClientOriginalName(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $uploadedBy,
        ]);

        if ($previousPath !== null) {
            Storage::disk('protected')->delete($previousPath);
        }
    }

    public function delete(): void
    {
        $template = $this->current();

        if ($template->stored_path !== null) {
            Storage::disk('protected')->delete($template->stored_path);
        }

        $template->update([
            'stored_path' => null,
            'original_filename' => null,
            'size_bytes' => null,
            'uploaded_by' => null,
        ]);
    }

    private function current(): PdfTemplate
    {
        return PdfTemplate::query()->find(1) ?? PdfTemplate::query()->create(['id' => 1]);
    }
}
