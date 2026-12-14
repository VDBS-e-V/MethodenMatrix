<?php

/**
 * sign-package.php - signiert ein fertig gebautes Release-ZIP mit
 * Ed25519 (libsodium), siehe docs/DECISIONS.md "M08 (Betriebsbereitschaft,
 * Browser-Update-Assistent)" und app/Support/Update/PackageVerifier.php.
 *
 * Erwartet den privaten Schlüssel als Base64-Kodierung des vollen,
 * 64 Byte langen Sodium-Geheimschlüssels, wie ihn
 * sodium_crypto_sign_keypair() erzeugt (NICHT nur den 32-Byte-Seed).
 * Liegt NICHT im Repository (AGENTS.md), sondern als GitHub-Actions-
 * Secret UPDATE_SIGNING_PRIVATE_KEY (siehe .github/workflows/release.yml).
 *
 * Verwendung: php sign-package.php <paket.zip> <privater-schluessel-base64>
 * Schreibt die Signatur Base64-kodiert nach <paket.zip>.sig.
 */

if ($argc !== 3) {
    fwrite(STDERR, "Verwendung: php sign-package.php <paket.zip> <privater-schluessel-base64>\n");
    exit(1);
}

[, $zipPath, $privateKeyBase64] = $argv;

if (! is_file($zipPath)) {
    fwrite(STDERR, "Datei nicht gefunden: {$zipPath}\n");
    exit(1);
}

$privateKey = base64_decode(trim($privateKeyBase64), true);

if ($privateKey === false || strlen($privateKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    fwrite(STDERR, sprintf(
        "Ungültiger privater Schlüssel: erwarte Base64 von %d Byte, erhalten %s.\n",
        SODIUM_CRYPTO_SIGN_SECRETKEYBYTES,
        $privateKey === false ? 'ungültiges Base64' : strlen($privateKey).' Byte'
    ));
    exit(1);
}

$contents = file_get_contents($zipPath);
$signature = sodium_crypto_sign_detached($contents, $privateKey);
$signaturePath = $zipPath.'.sig';

file_put_contents($signaturePath, base64_encode($signature));

echo "Signatur geschrieben: {$signaturePath}\n";
