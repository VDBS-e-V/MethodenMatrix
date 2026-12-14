<?php

namespace App\Support\Update;

/**
 * Prüft die Ed25519-Signatur eines über den Update-Assistenten
 * hochgeladenen Release-Pakets gegen den fest im Code hinterlegten
 * öffentlichen Schlüssel (config('update.signing_public_key'), siehe
 * dortigen Kommentar und docs/DECISIONS.md "M08 (Betriebsbereitschaft,
 * Browser-Update-Assistent)"). Die Signatur selbst wird vom Release-
 * Workflow erzeugt (.github/workflows/release.yml, Schritt
 * "Release-Paket signieren", scripts/release/sign-package.php) und als
 * eigene, Base64-kodierte Begleitdatei (`*.zip.sig`) neben dem Paket
 * ausgeliefert.
 */
final class PackageVerifier
{
    /**
     * @throws \InvalidArgumentException wenn der öffentliche Schlüssel
     *                                   oder die übergebene Signatur
     *                                   kein gültiges Format haben.
     */
    public static function verify(string $packageContents, string $signatureBase64): bool
    {
        $publicKey = base64_decode((string) config('update.signing_public_key'), true);

        if ($publicKey === false || strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new \InvalidArgumentException('Ungültig konfigurierter öffentlicher Signaturschlüssel.');
        }

        $signature = base64_decode(trim($signatureBase64), true);

        if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            // Kein gültiges Signaturformat - niemals als "verifiziert" werten.
            return false;
        }

        return sodium_crypto_sign_verify_detached($signature, $packageContents, $publicKey);
    }
}
