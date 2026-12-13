<?php

namespace App\Modules\Methods\Services;

use App\Modules\Methods\Models\AttachmentSetting;
use InvalidArgumentException;

/**
 * F-07 Anhänge (M06, PROJECT_SPEC.md Abschnitt 8): "Größenlimit durch
 * Administration konfigurierbar, begrenzt durch Hosting." Die
 * Datensatzzeile (`id=1`) wird bereits von der Migration angelegt;
 * `current()` legt sie nur defensiv nach (z. B. falls sie in einer
 * Testdatenbank ohne Migrationen fehlt), damit ein lesender Zugriff nie
 * fehlschlägt.
 */
final class AttachmentSettingsService
{
    /** Vorgabewert, falls noch keine eigene Administrationsentscheidung getroffen wurde: 10 MiB. */
    public const DEFAULT_MAX_SIZE_BYTES = 10 * 1024 * 1024;

    /** Obergrenze gegen versehentlich zu hohe Konfiguration ("begrenzt durch Hosting"): 50 MiB. */
    public const MAX_ALLOWED_SIZE_BYTES = 50 * 1024 * 1024;

    public function maxSizeBytes(): int
    {
        return $this->current()->max_size_bytes;
    }

    public function setMaxSizeBytes(int $bytes): void
    {
        if ($bytes < 1 || $bytes > self::MAX_ALLOWED_SIZE_BYTES) {
            throw new InvalidArgumentException('Größenlimit muss zwischen 1 Byte und 50 MiB liegen.');
        }

        $this->current()->update(['max_size_bytes' => $bytes]);
    }

    private function current(): AttachmentSetting
    {
        return AttachmentSetting::query()->find(1)
            ?? AttachmentSetting::query()->create(['id' => 1, 'max_size_bytes' => self::DEFAULT_MAX_SIZE_BYTES]);
    }
}
