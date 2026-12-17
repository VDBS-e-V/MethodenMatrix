<?php

namespace App\Modules\Methods\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Eingebettete Editor-Bilder (F-04) werden ausschließlich über eine
 * durch RequiresPortalSession geschützte Route ausgeliefert (siehe
 * MethodController::showImage()) - ein serverseitiger Dokumentenrenderer
 * (PDF, Word, ...) hat keine Sitzung und könnte sie so nicht laden.
 * Ersetzt die Bild-URLs daher durch Base64-Data-URIs direkt aus dem
 * `protected`-Disk, anhand der in der URL selbst enthaltenen
 * Methoden-/Stand-/Dateinamen-Angaben (nicht zwingend der aktuell
 * gerenderte Stand - kopierte Entwürfe verweisen auf die Bild-Dateien
 * ihres Ursprungsstandes, siehe
 * MethodLifecycleService::copyableAttributes()).
 *
 * Ursprünglich nur in {@see MethodPdfService}, seit F-11/M09 (Word-Export)
 * gemeinsam mit {@see \App\Modules\Export\Services\MethodWordService}
 * genutzt - in einen eigenen Service ausgelagert statt dupliziert.
 */
final class EditorImageInlinerService
{
    public function inline(string $html): string
    {
        return preg_replace_callback(
            '#src="[^"]*/methoden/(\d+)/bilder/(\d+)/([^"]+)"#',
            function (array $matches): string {
                [, $methodId, $versionId, $filename] = $matches;
                $path = "methoden/{$methodId}/{$versionId}/{$filename}";

                if (! Storage::disk('protected')->exists($path)) {
                    return $matches[0];
                }

                $contents = Storage::disk('protected')->get($path);
                $mimeType = Storage::disk('protected')->mimeType($path) ?: 'image/png';
                $base64 = base64_encode((string) $contents);

                return 'src="data:'.$mimeType.';base64,'.$base64.'"';
            },
            $html
        ) ?? $html;
    }
}
