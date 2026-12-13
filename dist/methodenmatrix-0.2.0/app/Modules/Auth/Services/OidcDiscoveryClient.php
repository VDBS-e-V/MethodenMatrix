<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Exceptions\OidcException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * OIDC-Discovery-Dokument und Schlüsselliste (JWKS) des Vereinsportals.
 *
 * Beides sind öffentliche, seltene änderliche Infrastrukturangaben (keine
 * personenbezogenen Daten/Berechtigungen) – eine kurze Zwischenspeicherung
 * widerspricht daher nicht dem in SSO_CONTRACT.md geforderten Verzicht auf
 * einen anfrageübergreifenden *Berechtigungs*-Cache. Bei Nichterreichbarkeit
 * wird fail-closed eine OidcException geworfen, nie ein veralteter Fallback
 * verwendet außer dem kurzlebigen Cache-Eintrag selbst.
 */
final class OidcDiscoveryClient
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(private readonly string $baseUrl) {}

    /** @return array<string, mixed> */
    public function discovery(): array
    {
        return Cache::remember(
            'vereinsportal:oidc:discovery:'.md5($this->baseUrl),
            self::CACHE_TTL_SECONDS,
            function (): array {
                $url = rtrim($this->baseUrl, '/').'/.well-known/openid-configuration';

                try {
                    $response = Http::timeout(10)->get($url);
                } catch (Throwable $exception) {
                    // Nacharbeit (2026-12-12): Diagnose-Logging, da die generische
                    // OidcException bislang nicht erkennen ließ, ob eine Verbindungs-
                    // oder eine HTTP-Statusursache vorlag (siehe DECISIONS.md).
                    Log::warning('Vereinsportal-Discovery: Verbindungsfehler.', [
                        'url' => $url,
                        'exception' => $exception::class,
                        'message' => $exception->getMessage(),
                    ]);

                    throw new OidcException('Vereinsportal-Discovery-Dokument nicht erreichbar oder fehlerhaft.', previous: $exception);
                }

                if ($response->failed()) {
                    Log::warning('Vereinsportal-Discovery: fehlerhafte HTTP-Antwort.', [
                        'url' => $url,
                        'status' => $response->status(),
                        'headers' => $response->headers(),
                        'body' => mb_substr($response->body(), 0, 2000),
                    ]);

                    throw new OidcException('Vereinsportal-Discovery-Dokument nicht erreichbar oder fehlerhaft.');
                }

                /** @var array<string, mixed> $body */
                $body = $response->json();

                foreach (['authorization_endpoint', 'token_endpoint', 'userinfo_endpoint', 'jwks_uri', 'issuer'] as $required) {
                    if (! is_string($body[$required] ?? null) || $body[$required] === '') {
                        throw new OidcException("Vereinsportal-Discovery-Dokument ohne gültiges Feld \"{$required}\".");
                    }
                }

                return $body;
            }
        );
    }

    /**
     * Rohe JWKS-Schlüsselliste (nicht geparst) für die Signaturprüfung des
     * ID-Tokens, siehe OidcClient::validateIdToken().
     *
     * @return array<string, mixed>
     */
    public function jwks(): array
    {
        $jwksUri = $this->discovery()['jwks_uri'];

        return Cache::remember(
            'vereinsportal:oidc:jwks:'.md5($jwksUri),
            self::CACHE_TTL_SECONDS,
            function () use ($jwksUri): array {
                $response = Http::timeout(10)->get($jwksUri);

                if ($response->failed()) {
                    throw new OidcException('Vereinsportal-Schlüsselliste (JWKS) nicht erreichbar oder fehlerhaft.');
                }

                /** @var array<string, mixed> $body */
                $body = $response->json();

                if (! isset($body['keys']) || ! is_array($body['keys'])) {
                    throw new OidcException('Vereinsportal-JWKS-Antwort ohne "keys"-Feld.');
                }

                return $body;
            }
        );
    }
}
