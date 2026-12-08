<?php

namespace App\Support\Installer;

/**
 * Bootstrapping fuer den Installer (M01.4).
 *
 * ensureEnvironmentFile() laeuft bewusst ohne jede Illuminate-Abhaengigkeit
 * und wird direkt aus public/index.php aufgerufen, also VOR dem
 * eigentlichen Laravel-Boot: ohne eine .env mit gueltigem APP_KEY kann
 * keine einzige Anfrage sicher verarbeitet werden (Session-/
 * Cookie-Verschluesselung ist Pflicht, siehe config/session.php), und bei
 * einem frischen STRATO-Upload ohne Konsole existiert noch keine .env.
 *
 * ensureInstallSecret() laeuft dagegen innerhalb des bereits gebooteten
 * Request-Zyklus (siehe InstallerGate) und ist von ensureEnvironmentFile()
 * unabhaengig: in Tests/CI existiert i. d. R. bereits eine .env, das
 * einmalige Setup-Geheimnis muss aber trotzdem erzeugt werden koennen.
 */
final class EnvironmentBootstrapper
{
    public const INSTALL_SECRET_FILE = 'install-secret.txt';

    public static function ensureEnvironmentFile(string $basePath): void
    {
        $basePath = rtrim($basePath, '/');
        $envPath = $basePath.'/.env';

        if (is_file($envPath)) {
            return;
        }

        $examplePath = $basePath.'/.env.example';
        $contents = is_file($examplePath) ? (string) file_get_contents($examplePath) : '';

        $appKey = 'base64:'.base64_encode(random_bytes(32));
        $contents = self::setOrAppend($contents, 'APP_KEY', $appKey);

        file_put_contents($envPath, $contents, LOCK_EX);
        @chmod($envPath, 0600);
    }

    /**
     * Gibt das aktuelle Setup-Geheimnis zurueck (legt es bei Bedarf an)
     * oder null, falls die Anwendung bereits installiert ist.
     */
    public static function ensureInstallSecret(string $basePath): ?string
    {
        $basePath = rtrim($basePath, '/');

        if (InstallerLock::isInstalledAt($basePath)) {
            return null;
        }

        $secretPath = $basePath.'/storage/app/'.self::INSTALL_SECRET_FILE;

        if (is_file($secretPath)) {
            return self::readSecret($secretPath);
        }

        $secret = bin2hex(random_bytes(16));

        $contents = $secret.PHP_EOL
            .'# MethodenMatrix Setup-Geheimnis (einmalig).'.PHP_EOL
            .'# Wird im Browser-Installer unter /install abgefragt, um eine'.PHP_EOL
            .'# unbefugte Initialisierung zu verhindern (AGENTS.md,'.PHP_EOL
            .'# docs/ACCEPTANCE_TESTS.md M01-A03). Diese Datei liegt ausserhalb'.PHP_EOL
            .'# des oeffentlichen Webroots (public/) und ist per Browser nicht'.PHP_EOL
            .'# erreichbar. Nach Abschluss der Installation wird der Inhalt'.PHP_EOL
            .'# automatisch ungueltig gemacht.'.PHP_EOL;

        file_put_contents($secretPath, $contents, LOCK_EX);
        @chmod($secretPath, 0600);

        return $secret;
    }

    public static function invalidateInstallSecret(string $basePath): void
    {
        $secretPath = rtrim($basePath, '/').'/storage/app/'.self::INSTALL_SECRET_FILE;

        if (! is_file($secretPath)) {
            return;
        }

        file_put_contents(
            $secretPath,
            'Installation abgeschlossen - dieses Geheimnis ist nicht mehr gueltig.'.PHP_EOL,
            LOCK_EX
        );
    }

    private static function readSecret(string $secretPath): ?string
    {
        $contents = (string) file_get_contents($secretPath);
        $firstLine = trim((string) strtok($contents, "\n"));

        return $firstLine !== '' ? $firstLine : null;
    }

    private static function setOrAppend(string $contents, string $key, string $value): string
    {
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $contents) === 1) {
            return (string) preg_replace($pattern, $key.'='.$value, $contents, 1);
        }

        return rtrim($contents).PHP_EOL.$key.'='.$value.PHP_EOL;
    }
}
