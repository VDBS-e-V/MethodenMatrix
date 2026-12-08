<?php

namespace App\Support\Installer;

/**
 * Schreibt/aktualisiert Schluessel-Wert-Paare in einer .env-Datei, ohne
 * andere Zeilen (Kommentare, unveraenderte Werte) zu beeinflussen. Wird
 * vom Installer (M01.4) genutzt, um DB- und Portal-Konfiguration auf dem
 * STRATO-Zielsystem ohne Konsole zu hinterlegen.
 */
final class EnvFileWriter
{
    /**
     * @param  array<string, string>  $values
     */
    public static function update(string $envPath, array $values): void
    {
        $lines = is_file($envPath)
            ? (file($envPath, FILE_IGNORE_NEW_LINES) ?: [])
            : [];

        $remaining = $values;

        foreach ($lines as $index => $line) {
            foreach ($remaining as $key => $value) {
                if (preg_match('/^'.preg_quote($key, '/').'=/', $line) === 1) {
                    $lines[$index] = $key.'='.self::formatValue($value);
                    unset($remaining[$key]);

                    continue 2;
                }
            }
        }

        foreach ($remaining as $key => $value) {
            $lines[] = $key.'='.self::formatValue($value);
        }

        $tmpPath = $envPath.'.tmp';
        file_put_contents($tmpPath, implode(PHP_EOL, $lines).PHP_EOL, LOCK_EX);
        rename($tmpPath, $envPath);
        @chmod($envPath, 0600);
    }

    private static function formatValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/\s|#|"/', $value) === 1) {
            return '"'.str_replace('"', '\\"', $value).'"';
        }

        return $value;
    }
}
