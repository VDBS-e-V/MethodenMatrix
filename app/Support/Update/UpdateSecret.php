<?php

namespace App\Support\Update;

/**
 * Zugangsgeheimnis für den Browser-Update-Assistenten (M08), analog zum
 * Setup-Geheimnis des Installers (App\Support\Installer\
 * EnvironmentBootstrapper::ensureInstallSecret()) - mit einem
 * wesentlichen Unterschied: dieses Geheimnis wird NICHT nach einmaliger
 * Verwendung ungültig gemacht, da Updates wiederholt über die Lebenszeit
 * der Installation stattfinden. Liegt außerhalb des öffentlichen
 * Webroots (public/) und ist per Browser nicht erreichbar, nur per
 * SFTP/Datei-Manager einsehbar.
 */
final class UpdateSecret
{
    public const SECRET_FILE = 'update-secret.txt';

    public static function ensure(): string
    {
        $path = storage_path('app/'.self::SECRET_FILE);

        if (is_file($path)) {
            $existing = self::read($path);

            if ($existing !== null) {
                return $existing;
            }
        }

        $secret = bin2hex(random_bytes(16));

        $contents = $secret.PHP_EOL
            .'# MethodenMatrix Update-Geheimnis.'.PHP_EOL
            .'# Wird im Browser-Update-Assistenten unter /update abgefragt,'.PHP_EOL
            .'# um einen unbefugten Zugriff zu verhindern (M08). Diese Datei'.PHP_EOL
            .'# liegt außerhalb des öffentlichen Webroots (public/) und ist'.PHP_EOL
            .'# per Browser nicht erreichbar. Im Unterschied zum'.PHP_EOL
            .'# Installations-Setup-Geheimnis bleibt dieses Geheimnis dauerhaft'.PHP_EOL
            .'# gültig (Updates finden wiederholt statt). Bei Verdacht auf'.PHP_EOL
            .'# Kompromittierung diese Datei löschen - ein neues Geheimnis wird'.PHP_EOL
            .'# beim nächsten Zugriff automatisch erzeugt.'.PHP_EOL;

        file_put_contents($path, $contents, LOCK_EX);
        @chmod($path, 0600);

        return $secret;
    }

    public static function verify(string $candidate): bool
    {
        return hash_equals(self::ensure(), $candidate);
    }

    private static function read(string $path): ?string
    {
        $contents = (string) file_get_contents($path);
        $firstLine = trim((string) strtok($contents, "\n"));

        return $firstLine !== '' ? $firstLine : null;
    }
}
