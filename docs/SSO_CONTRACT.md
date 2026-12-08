# SSO_CONTRACT.md – Schnittstellenvertrag (Entwurf)

Vor M02 anhand der tatsächlich eingesetzten Portal-Version verbindlich zu
bestätigen. Die geplanten Qualifikations- und Logout-Erweiterungen sind
noch **nicht** als real verfügbare Schnittstellen anzusehen (siehe
[VEREINSPORTAL_REQUIREMENTS.md](VEREINSPORTAL_REQUIREMENTS.md)).

**Erneute Quellcode-Verifikation 2026-12-08** (Commit
[`9314e57`](https://github.com/VDBS-e-V/vereinsportal/commit/9314e578d99504c0c63cb084df03af257f55c8c7)
des öffentlichen `main`-Branches, lesend geprüft; keine Änderungen am
Portal-Repository vorgenommen): Der unten unter "Vorhanden laut
geprüftem Portal-Repository" und "Client und Authentifizierung"
beschriebene Stand (Discovery/Token/Userinfo/JWKS/Logout-Routen, Scopes,
Rollenschlüssel `administration`/`coordination`/`education_coordination`/
`team`/`school` als `roles`-Claim-Werte, `throttle:120,1` auf Userinfo,
globaler statt selektiver Logout) ist **weiterhin zutreffend**. Zusätzlich
konkret bestätigt:

- **VP-01/VP-02 (Qualifikationen):** Im Code keine Qualifikationsverwaltung
  und kein `qualifications`-Scope/-Claim/-Endpunkt auffindbar. Unverändert
  nicht vorhanden.
- **VP-03 (selektive Abmeldung):** `GET /oauth/logout`
  (`OidcController::logout()`) widerruft weiterhin **alle** Access- und
  Refresh-Tokens des Kontos auf einmal und beendet die Portal-Sitzung;
  keine Auswahl einzelner Anbindungen. Unverändert nicht vorhanden.
- **VP-05 (Nonce):** `IdTokenResponse::nonceKey()` cacht die Nonce weiterhin
  nach `clientId:userId` (`GuardAuthorization::handle()` schreibt sie dort
  bei `/oauth/authorize`, `Cache::pull()` liest sie atomar beim
  Token-Austausch) – **nicht** pro Autorisierungsvorgang/Code gebunden.
  Zwei parallele Anmeldevorgänge derselben Person am selben Client können
  sich weiterhin überschreiben. `auth_time` wird im ID-Token bei jeder
  Token-Ausstellung neu auf den aktuellen Zeitpunkt gesetzt, nicht auf die
  ursprüngliche Authentifizierung fixiert. Unverändert nicht korrigiert.
- **VP-04 (zentrale Sitzungssteuerung):** `userinfo()` prüft bei jedem
  Aufruf den Kontostatus frisch (`OidcClaims::usable()`) und berechnet die
  `roles` ebenfalls frisch (`Capabilities::activeRoleKeys()`) – ein
  Rollenentzug/eine Kontosperrung wirkt sich dadurch sofort auf den
  nächsten Userinfo-Abruf aus. Die `allowed_roles`-Prüfung der Anbindung
  selbst erfolgt jedoch nur einmalig bei `/oauth/authorize`
  (`GuardAuthorization`), nicht erneut bei Token-Refresh oder Userinfo;
  in der Praxis dürfte das unkritisch sein, da MethodenMatrix ohnehin den
  `roles`-Claim-Inhalt für die eigene Autorisierung auswertet – vor M02
  dennoch gemeinsam mit dem Portal-Team gegenprüfen.
- **VP-06 (Clientregistrierung):** Die Verwaltungsoberfläche
  (`Admins › Anbindungen`, `OAuthClientController`) zum Anlegen
  vertraulicher Clients mit Redirect-URIs und erlaubten Rollen existiert
  bereits und wirkt funktional vollständig; die eigentliche Registrierung
  zweier Clients (Test/Produktion) für MethodenMatrix ist ein
  operativer Schritt, keine offene Code-Lücke.

**Fazit:** VP-01, VP-02, VP-03 und VP-05 sind weiterhin **nicht**
umgesetzt; VP-05 ist laut ROADMAP.md ausdrücklich "Muss vor
M02-Abnahme". M02 kann auf MethodenMatrix-Seite technisch vorbereitet
werden (z. B. gegen einen Test-/Mock-IdP), die reale Portal-Integration
und insbesondere die M02-Abnahme sind aber erst möglich, sobald diese
Punkte im Vereinsportal-Repository umgesetzt und freigegeben sind (siehe
VEREINSPORTAL_REQUIREMENTS.md, Abschnitt "Entwicklungsorganisation").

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
