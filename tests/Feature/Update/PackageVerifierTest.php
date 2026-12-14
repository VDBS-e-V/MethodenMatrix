<?php

namespace Tests\Feature\Update;

use App\Support\Update\PackageVerifier;
use Tests\TestCase;

/**
 * Ed25519-Signaturprüfung für Release-Pakete (M08). Verwendet ein
 * eigens für diesen Test erzeugtes Schlüsselpaar - NICHT den echten,
 * produktiven Schlüssel aus config('update.signing_public_key') (der
 * reale private Schlüssel liegt ohnehin nicht im Repository, siehe
 * docs/DECISIONS.md).
 */
class PackageVerifierTest extends TestCase
{
    private string $publicKey;

    private string $secretKey;

    protected function setUp(): void
    {
        parent::setUp();

        $keyPair = sodium_crypto_sign_keypair();
        $this->publicKey = base64_encode(sodium_crypto_sign_publickey($keyPair));
        $this->secretKey = sodium_crypto_sign_secretkey($keyPair);

        config(['update.signing_public_key' => $this->publicKey]);
    }

    public function test_valid_signature_is_accepted(): void
    {
        $contents = 'fake-zip-bytes';
        $signature = base64_encode(sodium_crypto_sign_detached($contents, $this->secretKey));

        $this->assertTrue(PackageVerifier::verify($contents, $signature));
    }

    public function test_signature_for_different_contents_is_rejected(): void
    {
        $signature = base64_encode(sodium_crypto_sign_detached('original-bytes', $this->secretKey));

        $this->assertFalse(PackageVerifier::verify('manipulierte-bytes', $signature));
    }

    public function test_signature_from_a_different_key_pair_is_rejected(): void
    {
        $contents = 'fake-zip-bytes';
        $otherKeyPair = sodium_crypto_sign_keypair();
        $signature = base64_encode(sodium_crypto_sign_detached($contents, sodium_crypto_sign_secretkey($otherKeyPair)));

        $this->assertFalse(PackageVerifier::verify($contents, $signature));
    }

    public function test_malformed_signature_is_rejected_not_a_crash(): void
    {
        $this->assertFalse(PackageVerifier::verify('fake-zip-bytes', 'offensichtlich-keine-gueltige-signatur'));
    }
}
