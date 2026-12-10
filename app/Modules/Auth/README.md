# Modul: Auth

SSO-Integration mit dem Vereinsportal (F-10): OIDC-Client, Rollen-/
Qualifikationsabruf. Siehe SSO_CONTRACT.md für den vollständigen Vertrag.

**Stand M02 (in Arbeit):** OIDC-Autorisierungscode-Fluss mit PKCE S256
implementiert, gegen ein simuliertes Portal getestet (`Http::fake()`,
echter Vereinsportal-Client laut Projektverantwortlichem noch nicht
angelegt).

- `Support/Pkce.php` – PKCE-Code-Verifier/-Challenge sowie `state`/`nonce`.
- `Services/OidcDiscoveryClient.php` – Discovery-Dokument/JWKS (kurzlebig
  gecacht; keine personenbezogenen Daten, daher kein Widerspruch zum
  Verzicht auf einen Berechtigungs-Cache).
- `Services/OidcClient.php` – Authorization-URL, Token-Austausch/-Refresh,
  ID-Token-Validierung (Issuer/Audience/Nonce/Signatur via
  `firebase/php-jwt`), Userinfo-Abruf.
- `Services/PortalSession.php` – serverseitige Session-Ablage (laufender
  Anmeldevorgang, Tokens); Tokens verlassen nie den Server.
- `Support/RoleAuthorizer.php` – Rollen-Vereinigungsprinzip
  (administration/coordination/education_coordination/team; `school`
  bewusst keine MVP-Rolle, siehe DECISIONS.md O19).
- `Http/Controllers/AuthController.php` – `/login`, `/auth/callback`,
  `/logout`.
- `Http/Middleware/RequiresPortalSession.php` – fail-closed: frischer
  Userinfo-Abruf je geschützter Anfrage, kein anfrageübergreifender
  Berechtigungs-Cache; Portal nicht erreichbar ⇒ Zugriff gesperrt.

**Noch offen:** selektive Abmeldung über die zentrale Portal-Auswahlseite
(VP-03), Unit-Tests je Rollenkombination (M02-E01), reale
Integrations-/Regressionstests (M02-E05/E06/E07) sobald der
MethodenMatrix-Client im Portal angelegt ist.
