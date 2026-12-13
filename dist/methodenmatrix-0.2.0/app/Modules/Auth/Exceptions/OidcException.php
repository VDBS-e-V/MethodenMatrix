<?php

namespace App\Modules\Auth\Exceptions;

use RuntimeException;

/**
 * Jede Störung im OIDC-Fluss (Discovery/JWKS nicht erreichbar, ungültiges
 * `state`/`nonce`, ID-Token-Validierung fehlgeschlagen, Token-Endpunkt
 * antwortet mit Fehler, Userinfo nicht erreichbar/4xx/5xx). Wird in
 * AuthController/Middleware stets fail-closed behandelt (SSO_CONTRACT.md:
 * "Portal nicht erreichbar: ... keinen globalen Widerruf behaupten",
 * PROJECT_SPEC.md F-10: "Ausfall Portal: geschützten Zugriff sperren").
 */
final class OidcException extends RuntimeException {}
