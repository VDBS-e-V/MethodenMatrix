<?php

namespace App\Modules\Auth\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;

/**
 * Serverseitige Session-Ablage für den OIDC-Fluss und die laufende
 * Portal-Sitzung. Der Browser erhält ausschließlich das verschlüsselte
 * Laravel-Session-Cookie (SESSION_ENCRYPT=true), nie Tokens/Secrets direkt
 * (SSO_CONTRACT.md, "Client und Authentifizierung").
 *
 * Mehrere parallele Anmeldevorgänge in unterschiedlichen Tabs teilen sich
 * dieselbe Browser-Session und damit denselben Eintrag unter
 * `vereinsportal.pending` – anders als beim Portal selbst (siehe VP-05, wo
 * der Server mehrere *fremde* Clients gleichzeitig bedient) gibt es hier nur
 * eine Sitzung für eine Person an einem Gerät. Ein zweiter, in einem
 * weiteren Tab gestarteter Login-Versuch überschreibt daher bewusst den
 * `state`/`nonce` des ersten, noch nicht abgeschlossenen Versuchs; dessen
 * Callback schlägt danach korrekt mit einem State-Mismatch fehl, statt
 * fälschlich mit vertauschtem Nonce durchzulaufen.
 */
final class PortalSession
{
    private const PENDING_KEY = 'vereinsportal.pending';

    private const TOKENS_KEY = 'vereinsportal.tokens';

    /** Maximale Lebensdauer eines nicht abgeschlossenen Anmeldevorgangs. */
    private const PENDING_MAX_AGE_SECONDS = 600;

    private readonly Session $session;

    public function __construct(Request $request)
    {
        // Ueber die Request-Instanz statt eines eigenstaendigen
        // Container-Bindings, da Illuminate\Contracts\Session\Session nicht
        // generisch gebunden ist; $request->session() ist in jeder Route
        // der "web"-Gruppe nach StartSession stets verfuegbar.
        $this->session = $request->session();
    }

    /**
     * @param  array{state: string, nonce: string, code_verifier: string}  $flow
     */
    public function startFlow(array $flow): void
    {
        $this->session->put(self::PENDING_KEY, [...$flow, 'started_at' => now()->timestamp]);
    }

    /**
     * Holt den laufenden Anmeldevorgang zu einem `state` und entfernt ihn
     * bei Übereinstimmung sofort (einmalige Verwendung). Liefert `null`
     * bei fehlendem, unpassendem oder abgelaufenem `state` – ohne
     * Unterscheidung in der Fehlermeldung nach außen, um den konkreten
     * Grund nicht an einen Angreifer zu verraten.
     *
     * Wichtig: ein **nicht passender** `state` darf den gespeicherten
     * Vorgang NICHT löschen. Bei zwei parallelen Tabs (M02-E02) trifft der
     * verspätete Callback des ersten, bereits überschriebenen Vorgangs
     * sonst zufällig vor dem Callback des zweiten, aktuell gültigen
     * Vorgangs ein und würde dessen `state`/`nonce` sonst mitlöschen –
     * der zweite, eigentlich gültige Callback schlüge dann fälschlich
     * ebenfalls fehl.
     *
     * @return array{state: string, nonce: string, code_verifier: string}|null
     */
    public function consumeFlow(string $state): ?array
    {
        /** @var array{state?: string, nonce?: string, code_verifier?: string, started_at?: int}|null $pending */
        $pending = $this->session->get(self::PENDING_KEY);

        if ($pending === null || ! is_string($pending['state'] ?? null) || ! hash_equals($pending['state'], $state)) {
            return null;
        }

        // Ab hier ist der state-Wert eindeutig der richtige, zu diesem
        // Callback gehoerende Vorgang: jetzt (und nur jetzt) entfernen.
        $this->session->forget(self::PENDING_KEY);

        if (! is_int($pending['started_at'] ?? null) || now()->timestamp - $pending['started_at'] > self::PENDING_MAX_AGE_SECONDS) {
            return null;
        }

        if (! is_string($pending['nonce'] ?? null) || ! is_string($pending['code_verifier'] ?? null)) {
            return null;
        }

        return [
            'state' => $pending['state'],
            'nonce' => $pending['nonce'],
            'code_verifier' => $pending['code_verifier'],
        ];
    }

    /**
     * @param  array{access_token: string, refresh_token: ?string, expires_at: int}  $tokens
     */
    public function storeTokens(array $tokens): void
    {
        $this->session->put(self::TOKENS_KEY, $tokens);
        $this->session->migrate(true);
    }

    public function hasTokens(): bool
    {
        return is_array($this->session->get(self::TOKENS_KEY));
    }

    public function accessToken(): ?string
    {
        $value = $this->session->get(self::TOKENS_KEY.'.access_token');

        return is_string($value) ? $value : null;
    }

    public function refreshToken(): ?string
    {
        $value = $this->session->get(self::TOKENS_KEY.'.refresh_token');

        return is_string($value) ? $value : null;
    }

    public function accessTokenExpiresAt(): ?int
    {
        $value = $this->session->get(self::TOKENS_KEY.'.expires_at');

        return is_int($value) ? $value : null;
    }

    /**
     * Beendet die lokale Sitzung sicher; keine automatische Wiederanmeldung
     * danach (SSO_CONTRACT.md). `invalidate()` leert bereits alle
     * Session-Daten und vergibt eine neue Sitzungskennung (Session-Fixation).
     */
    public function clear(): void
    {
        $this->session->invalidate();
    }
}
