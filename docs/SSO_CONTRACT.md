# SSO_CONTRACT.md – Schnittstellenvertrag (Entwurf)

Vor M02 anhand der tatsächlich eingesetzten Portal-Version verbindlich zu
bestätigen. Die geplanten Qualifikations- und Logout-Erweiterungen sind
noch **nicht** als real verfügbare Schnittstellen anzusehen (siehe
[VEREINSPORTAL_REQUIREMENTS.md](VEREINSPORTAL_REQUIREMENTS.md)).

**Erneute Quellcode-Verifikation 2026-12-10** (Commit
[`a20d3fb`](https://github.com/VDBS-e-V/vereinsportal/commit/a20d3fbeb48562c1e83b80120699398bf542b2b9)
des öffentlichen `main`-Branches, lesend geprüft; keine Änderungen am
Portal-Repository vorgenommen – löst die frühere Verifikation vom
2026-12-08 gegen Commit `9314e57` ab, die VP-01, VP-02, VP-03 und VP-05
noch als nicht umgesetzt auswies): **VP-01 bis VP-06 sind inzwischen alle
umgesetzt und auf `main` gemergt.** Im Einzelnen:

- **VP-01/VP-02 (Qualifikationen):** Eigenes Modul
  `app/Modules/Qualifications` (Model `Qualification`/
  `QualificationAssignment`, Verwaltung unter `Admins › Qualifikationen`,
  Zuweisen/Entziehen je Person auf der Einarbeitungsseite). Scope
  `qualifications` liefert den Userinfo-Claim (`OidcClaims::forUser()`,
  `app/Modules/Sso/Services/OidcClaims.php`), Scope
  `qualifications.catalog.read` (kein Nutzer-Claim) schaltet den neuen
  Endpunkt `GET /api/v1/qualifications`
  (`OidcController::qualificationsCatalog()`) frei – nur mit
  `auth:api`-Token und aktueller Verwaltungsrolle
  (`administration`/`coordination`/`education_coordination`). Beide Scopes
  in `OidcClaims::SCOPES` eingetragen. Entspricht dem unten unter
  "Qualifikationsdaten – Zielvertrag" beschriebenen Zielvertrag.
- **VP-03 (selektive Abmeldung):** Neuer, von `GET /oauth/logout`
  getrennter Weg: `GET/POST /konto/anwendungen/abmelden?client_id=…
  [&post_logout_redirect_uri=…]`
  (`SelectiveLogoutController::show()`/`store()`). Eine anbindende
  Anwendung leitet mit ihrer eigenen Client-Kennung dorthin; die
  auslösende Anwendung wird immer abgemeldet, weitere verbundene
  Anwendungen und die Portal-Websitzung selbst sind einzeln zuwählbar
  (Standard: nur die auslösende Anwendung). Widerrufen werden
  ausschließlich Tokens der tatsächlich ausgewählten Anwendungen dieses
  Kontos. Umfang je Anwendung: alle Geräte dieser Anwendung (keine
  gerätebezogene Kennung je Token). `GET /oauth/logout` bleibt zusätzlich
  als globaler, vollständiger Logout bestehen (unverändert).
- **VP-05 (Nonce/auth_time):** Behoben. `NonceCodeRepository` (ersetzt
  `Laravel\Passport\Bridge\AuthCodeRepository` via
  `SsoServiceProvider::boot()`) bindet Nonce und `auth_time` jetzt an den
  konkret ausgestellten Autorisierungscode (`oidc:nonce-by-code:<codeId>`
  bzw. `oidc:auth_time-by-code:<codeId>`), nicht mehr nur an
  (Client, Nutzer) – zwei parallele Anmeldevorgänge derselben Person am
  selben Client überschreiben sich nicht mehr (Regressionstest
  `OidcTest.php`: "keeps separate nonces for two parallel authorization
  attempts"). `auth_time` bleibt zusätzlich langlebig je (Client, Nutzer)
  gemerkt und überlebt dadurch eine Refresh-Token-Erneuerung, statt bei
  jeder Token-Ausstellung auf "jetzt" zu springen (Regressionstest:
  "keeps auth_time fixed across a refresh token exchange"). Zusätzlich,
  über VP-05 der ROADMAP hinaus: eigener benannter Rate-Limiter
  `oidc-userinfo` (statt des pauschalen `throttle:120,1`) mit getrennten
  Kontingenten je (Anbindung, Konto), je Anbindung insgesamt und – ohne
  gültigen Bearer-Token – je IP-Adresse; die Route verzichtet dafür
  bewusst auf die Middleware `auth:api` (siehe Code-Kommentar in
  `routes.php`), da Laravels feste Middleware-Priorität
  `AuthenticatesRequests` sonst immer vor `ThrottleRequests` einordnen
  würde.
- **VP-04 (zentrale Sitzungssteuerung):** Wie in der vorigen Verifikation
  beschrieben weiterhin gegeben (`userinfo()` prüft Kontostatus und Rollen
  pro Aufruf frisch); zusätzlich jetzt per `AccessTokenCreated`-Event
  (`RevokeTokenForDisallowedAccount`-Listener) abgesichert, dass eine
  Tokenerneuerung über das Refresh-Token einen zwischenzeitlichen
  Rollenentzug oder eine Kontosperrung nicht überlebt.
- **VP-06 (Clientregistrierung):** Wie zuvor bereits bestätigt,
  unverändert vollständig vorhanden; weiterhin ein operativer Schritt
  (zwei Clients für MethodenMatrix anlegen), keine Code-Lücke.

**Fazit:** Alle sechs Arbeitspakete (VP-01–VP-06) sind laut diesem
Quellcode-Stand umgesetzt. Die reale M02-Abnahme (ROADMAP.md) erfordert
weiterhin die tatsächliche Registrierung der MethodenMatrix-Clients
(Test/Produktion) im Portal sowie Integrations-/Regressionstests gegen
die echte, laufende Portal-Instanz – diese Punkte sind technisch bereit,
aber operativ noch nicht durchgeführt.

## Vorhanden laut geprüftem Portal-Repository

- OIDC Discovery: `/.well-known/openid-configuration`
- Authorization: `/oauth/authorize`
- Token: `/oauth/token`
- Userinfo: `/oauth/userinfo` (GET/POST, Bearer)
- JWKS: `/oauth/jwks`
- Logout: `/oauth/logout`

Die Basis-URL ist noch nicht angegeben. Discovery liefert Issuer,
Endpunkte und unterstützte Scopes; PKCE S256, RS256. Scopes: `openid`,
`profile`, `email`, `roles`, `groups`. `sub` ist stabile
`users.public_uuid`, nicht interne DB-ID. `roles` ist eine Liste aktiver
Rollenschlüssel. `profile` liefert Namen; E-Mail nicht benötigt. Der
aktuelle Logout ist global, nicht selektiv.

Userinfo-Route hat Rate-Limit `throttle:120,1` im geprüften Stand. Quelle:
https://github.com/VDBS-e-V/vereinsportal/blob/main/docs/72_SSO_ANBINDUNG.md
und verlinkter Quellcode in VEREINSPORTAL_REQUIREMENTS.md.

**Referenzstandards:** OpenID Connect Core 1.0, insbesondere
Nonce-Prüfung und Refresh
(https://openid.net/specs/openid-connect-core-1_0.html); OAuth 2.0
Security Best Current Practice (https://www.rfc-editor.org/rfc/rfc9700.html);
Laravel Routing / Rate Limiting
(https://laravel.com/docs/12.x/routing#rate-limiting). Framework-Version
im Projekt prüfen.

## Client und Authentifizierung

- Vertraulicher serverseitiger Client, pro Umgebung getrennt. Authorization
  Code + PKCE S256. Zufällige `state`- und `nonce`-Werte sicher pro Vorgang
  binden, Callback validieren, einmalige Verwendung.
- ID-Token mit verifizierten JWKS/RS256 prüfen (Signatur, Issuer,
  Audience, Ablauf, Nonce und erforderliche Claims); Userinfo-`sub` mit
  ID-Token-`sub` vergleichen. TLS und vertrauenswürdige konfigurierte
  Discovery/Issuer voraussetzen. Keine eigenentwickelte unsichere
  Tokenvalidierung.
- Access-/Refresh-Tokens und Secret ausschließlich serverseitig geschützt;
  Browser erhält nur sichere Session-Cookies. Session-ID nach Login
  erneuern. Keine Tokens/Secrets in Logs, URLs, React-State oder
  LocalStorage.
- Minimale Scopes: `openid profile roles qualifications`; zusätzlich
  `qualifications.catalog.read` nur für aktuell Verwaltungsberechtigte.
  Portal begrenzt Scopes pro Client und Rolle; ein angeforderter Scope
  allein verleiht keinen Zugriff. Kein `email` oder `groups` ohne
  begründeten Bedarf.
- Jede geschützte Backend-Anfrage (Inertia-Navigation, API, geschützter
  Download, PDF, Import und Verwaltung) prüft aktuell wirksame
  Portal-Sitzung, Rollen und Qualifikationen. Genau ein erfolgreicher
  Userinfo-Abruf je Anfrage; bei abgelaufenem Token ggf. kontrollierte
  Erneuerung und erneuter Abruf. Ergebnis nur innerhalb dieser Anfrage
  verwenden. **Kein anfrageübergreifender Berechtigungs-Cache.**
  Token-Refresh nicht nach Widerruf oder zentralem Sitzungsende;
  konkurrierende Refresh-Vorgänge je Sitzung koordinieren.
  - `401`: ungültig, erneute Anmeldung nach Vertrag
  - `403`: nicht berechtigt
  - Timeout/5xx: geschützten Zugriff sperren, verständliche Meldung
  - `429`: Zugriff sperren, `Retry-After` beachten, keine automatische
    Retry-Schleife
  - Öffentliche Informationsseite bleibt zugänglich.

## Rollenmapping im MVP

- `administration`: Lesen und Inhaltsverwaltung plus technische
  Verwaltung.
- `coordination` und `education_coordination`: organisatorisch getrennt,
  im MVP identische Inhaltsverwaltung mit Zugriff nur auf eigene Entwürfe;
  später differenzierbar, keine technischen Adminrechte.
- `team`: nur Lesen/Suche/Download und eigene Präferenzen.
- Alle anderen: kein Inhaltszugriff, außer eine weitere aktive erlaubte
  Rolle verleiht ihn.

**Verbindliches Vereinigungsprinzip** für positive Rollenrechte, nach
globalen Konto-/Sitzungs-/Clientprüfungen und unter objektbezogenen
Regeln:

| Kombination | Ergebnis |
|---|---|
| `team` + `school`\* | Lesen |
| `team` + `coordination` | Inhaltsverwaltung |
| `coordination` + `education_coordination` | unveränderte Inhaltsverwaltung |
| `coordination` + `administration` | Adminrechte |
| `school`\* allein | kein Zugriff |
| gesperrtes Konto | kein Zugriff, unabhängig von Rollen |

Fremde Entwürfe ausschließlich `administration`. Unbekannte Rollen und
Qualifikationen verleihen keine Rechte.

\* `school` ist (noch) **keine MVP-Rolle** – sie taucht in der Planung
(Rev. 0.6) nur als Beispiel für das Vereinigungsprinzip auf und ist für
die spätere externe Öffnung vorgesehen (siehe PROJECT_SPEC.md Abschnitt
17, O18). Vor Implementierung des Rollenmappings in M02 bestätigen, dass
`school` im MVP **nicht** als zugelassene Rolle registriert/verarbeitet
wird, um eine versehentliche Vorwegnahme zu vermeiden.

## Qualifikationsdaten – Zielvertrag

Userinfo-Erweiterung mit Scope `qualifications`. Beispiel für den
Zielvertrag, noch nicht live:

```json
{
  "sub": "example-user-uuid",
  "name": "Beispielperson",
  "roles": ["team"],
  "qualifications": [
    {"id": "example-qualification-uuid", "name": "Demokratiebildung"}
  ]
}
```

ID stabil, Name änderbar, nur aktive eigene Zuweisungen. Leere Liste
bedeutet keine aktiven Qualifikationen; fehlender Claim trotz erwarteten
Scopes ist ein Integrationsfehler. MethodenMatrix speichert lediglich
Mapping von lokaler Workshop-Reihe zu externen Qualifikations-IDs. Keine
personenbezogenen Nachweise. Mehrere Qualifikationen pro Reihe und
Empfehlungslogik vor M04 festlegen.

**Katalog-Zielvertrag:** `GET /api/v1/qualifications`, Scope
`qualifications.catalog.read`; nur gültige benutzergebundene Tokens
zugelassener Clients und aktuell `administration`, `coordination` oder
`education_coordination`. JSON-Objekt mit `data`-Liste; Einträge `id`
(UUID), `name` (Text), `active` (Boolean). Auch inaktive IDs für
bestehende Mappings lesbar, aber nicht neu zuordnen.

| Status | Bedeutung |
|---|---|
| 200 | auch bei leerer Liste |
| 401 | ungültiges Token |
| 403 | fehlender Scope, Rolle oder Freigabe |
| 429 | Überlastung |

Paginierung und Größenlimits vor Implementierung in M02 festlegen. Kein
personenbezogener Inhalt. Neuer Endpunkt, nicht als vorhandene API
behandeln.

## Zentrale Sitzung und Abmeldung – vorgeschlagen

Portal muss für MethodenMatrix den aktuellen Sitzungsstatus zuverlässig
prüfen lassen; genaue Token-/Sitzungsbindung sowie zentrale
Inaktivitätsregeln festlegen. Selektive Abmeldung erfolgt über
authentifizierten, manipulationssicheren Portal-Dialog, MethodenMatrix
vorausgewählt. Rückleitung an vorregistrierte exakte URL, keine beliebigen
Redirect-Ziele. Tokens nur im bestätigten Umfang widerrufen. MethodenMatrix
beendet die lokale Sitzung sicher, keine erneute automatische Anmeldung
nach Rückkehr.

Wenn Portal nicht erreichbar: lokale Abmeldung muss dennoch sicher
möglich sein; Fehler melden, keinen globalen Widerruf behaupten. Keine
neue Endpunkt-URL als vorhanden unterstellen. Bestehenden globalen Logout
nicht als selektive Abmeldung verwenden.
