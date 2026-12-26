<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\WordExportTemplate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * F-11 Export, Word-Platzhalter-Vorlage (auf ausdrücklichen Wunsch des
 * Projektverantwortlichen im Chat ergänzt, 2026-12-26, siehe
 * docs/DECISIONS.md): eine von der Verwaltung hochladbare, einzelne
 * .docx-Datei mit Platzhaltern (`${titel}` usw.), die
 * {@see MethodWordTemplateService} beim Word-Export statt des
 * bisherigen, fest im Code aufgebauten Layouts (`MethodWordService`)
 * verwendet, sofern eine Vorlage hinterlegt ist. Genau ein globaler
 * Stand (kein Verlauf, keine Versionierung) - ein neuer Upload ersetzt
 * den vorherigen, exakt analog zu {@see PdfTemplateService}. Datei liegt
 * auf dem `protected`-Disk (wie die PDF-Deckblatt-Vorlage), da sie keinen
 * eigenen Zugriffsschutz braucht (nur serverseitig gelesen, nie direkt
 * ausgeliefert).
 *
 * Anders als {@see PdfTemplateService} braucht
 * {@see TemplateProcessor} einen tatsächlichen
 * Dateipfad statt roher Bytes - daher {@see path()} statt `bytes()`.
 */
final class WordTemplateService
{
    /** Obergrenze: eine Word-Vorlage mit eingebetteten Bildern/Logo bleibt üblicherweise deutlich darunter. */
    public const MAX_SIZE_BYTES = 10 * 1024 * 1024;

    private const DIRECTORY = 'verwaltung/word-vorlage';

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

    /** Absoluter Dateipfad für {@see TemplateProcessor}, oder `null`, falls keine Vorlage hinterlegt ist. */
    public function path(): ?string
    {
        $template = $this->current();

        if ($template->stored_path === null || ! Storage::disk('protected')->exists($template->stored_path)) {
            return null;
        }

        return Storage::disk('protected')->path($template->stored_path);
    }

    /** @throws ValidationException */
    public function store(UploadedFile $file, string $uploadedBy): void
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mimeType = (string) $file->getMimeType();

        // Dieselbe Erweiterungs-/MIME-Prüfung wie bei der PDF-Vorlage
        // (siehe PdfTemplateService::store()), nur auf .docx statt .pdf.
        // Das MIME-Type-Schema fuer .docx (OOXML) ist deutlich laenger
        // als bei PDF, daher vollstaendig statt nur geprueft zu werden.
        if ($extension !== 'docx' || $mimeType !== 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
            throw ValidationException::withMessages(['file' => 'Nur Word-Dateien (.docx) sind als Vorlage erlaubt.']);
        }

        if ($file->getSize() === false || $file->getSize() > self::MAX_SIZE_BYTES) {
            $maxMb = number_format(self::MAX_SIZE_BYTES / (1024 * 1024), 1, ',', '.');

            throw ValidationException::withMessages(['file' => "Datei ist zu groß (Limit: {$maxMb} MB)."]);
        }

        $template = $this->current();
        $previousPath = $template->stored_path;

        $storedFilename = Str::uuid()->toString().'.docx';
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

    private function current(): WordExportTemplate
    {
        return WordExportTemplate::query()->find(1) ?? WordExportTemplate::query()->create(['id' => 1]);
    }
}
