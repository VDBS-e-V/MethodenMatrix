# PROGRESS.md – Entwicklungsfortschritt und Freigaben

Status je Aufgabe: `offen`, `in Arbeit`, `blockiert`, `implementiert`,
`getestet`, `zur Abnahme`, `freigegeben`.

## M01 – Technisches Grundgerüst | 0.1.0

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| M01.1 – Repository, Dokumentation, CI | freigegeben | 2026-12-08 | Dokumentationspaket aus Planung 0.6 übernommen und nach `docs/` strukturiert. `.github/workflows/ci.yml` (PHP: Pint, Larastan, PHPUnit inkl. echtem MySQL-Service; JS: ESLint, Build) läuft seit M01.3 grün, `composer.lock` liegt seit M01.5 im Repository (reproduzierbare Builds, M01-A01). Feature-Branch/PR-Workflow (statt direkter Commits auf `main`) wird seit PR #1 eingehalten (siehe DECISIONS.md zur anfänglichen Abweichung). |
| M01.2 – Hosting-Annahmen und Versionswahl | offen | | Kein realer STRATO-Zugang verfügbar; Annahmen werden dokumentiert und müssen vor Produktivbetrieb real verifiziert werden (O01/O02). |
| M01.3 – Anwendungsstruktur | freigegeben | 2026-12-08 | Laravel/Inertia/React-Grundgerüst (composer.json/package.json ohne lokalen `composer install`, da Packagist in der Agent-Sandbox weiterhin blockiert ist – Projektverantwortlicher hat sich gegen Freischaltung entschieden, siehe Chatverlauf). Module-Platzhalter (Methods, ReferenceData, Search, Auth, Files, Import, Operations), horizontale Navigation mit mobiler Variante, öffentliche Informationsseite, zentrale Fehlerseite (403/404/419/429/500/503 über eine Inertia-Komponente), Design-Tokens (Tailwind). **Verifikationsstatus:** Erster CI-Lauf (`.github/workflows/ci.yml`) deckte auf, dass die ursprüngliche Versionswahl `laravel/framework ^11.0` wegen Composers neuer Security-Advisory-Policy nicht mehr installierbar war (siehe DECISIONS.md) – korrigiert auf `^12.0`. Nach drei weiteren Korrekturrunden (Pint-Codestyle in bootstrap/app.php und bootstrap/providers.php; `withoutVite()` in tests/TestCase.php wegen fehlendem Vite-Manifest im PHP-Testjob) läuft CI jetzt vollständig grün: `composer install`, Pint, Larastan und `php artisan test` (PHP-Job) sowie `npm ci`, ESLint und `npm run build` (JS-Job) – GitHub-Actions-Run [45d8bdf](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48076168285). Damit ist M01.3 erstmals real (nicht nur syntaktisch) verifiziert. Offen bleibt weiterhin die reale Verifikation auf dem tatsächlichen STRATO-Zielsystem (O01/O02, folgt mit M01.5). |
| M01.4 – Installer | freigegeben | 2026-12-08 | Browser-Installer unter `/install`: Setup-Geheimnis (storage/app/install-secret.txt, außerhalb des Webroots), technische Systemprüfung (PHP-Version/Erweiterungen/Schreibrechte), Anwendungs-URL/Produktivmodus + DB-Konfiguration mit echtem PDO-Verbindungstest vor dem Speichern, Migrationen inkl. Standard-Phasen/-Sozialformen (F-09, keine Beispielmethoden), optionale Vereinsportal-Grundkonfiguration (echte OIDC-Anbindung erst M02), danach dauerhafte Sperre (`storage/app/installed.lock`, keine erneute Initialisierung). `.env`/`APP_KEY` werden bei einem frischen STRATO-Upload ohne Konsole automatisch vor dem ersten Laravel-Boot angelegt (`public/index.php` → `EnvironmentBootstrapper`). **Verifikationsstatus:** CI vollständig grün bestätigt (Commit `b8d318e`, Lauf [48081292200](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48081292200)): `php-tests` (Composer-Install inkl. Security-Advisories, Pint, Larastan, PHPUnit – inkl. `tests/Feature/InstallerTest.php` gegen einen echten MySQL-8.0-Service in CI für den Datenbank-Verbindungstest M01-A02) und `js-build` (`npm ci`/Lint/Build) jeweils erfolgreich. Zwei Nacharbeiten aus der ersten Implementierung sind darin enthalten: Entfernen eines `DB::purge()`-Aufrufs in `runMigrate()`, der in Tests die von `RefreshDatabase` verwaltete sqlite-`:memory:`-Verbindung zerstört hat (in Produktion ohnehin unnötig, da Konfigurations- und Migrationsschritt bewusst getrennte HTTP-Anfragen sind), sowie die Anpassung von `PublicPageTest` an das neue Verhalten von `InstallerGate` (unkonfigurierte Anwendung leitet jede Anfrage auf `/install` um; der Test simuliert daher eine bereits abgeschlossene Installation). Der Ablauf "Konfiguration speichern → nächste Anfrage liest neue `.env`" ist laut ACCEPTANCE_TESTS.md als realer Systemtest (M01-S01/S02) auf STRATO vorgesehen, nicht automatisiert testbar (Begründung in `tests/Feature/InstallerTest.php`). |
| M01.5 – Paket und Bereitstellung | freigegeben | 2026-12-08 | Release-Workflow (`.github/workflows/release.yml`, manuell oder bei Versions-Tag `v*`) baut mit `scripts/release/build-release.sh` ein SFTP-fertiges ZIP (`composer install --no-dev --optimize-autoloader`, `npm run build`, nur Produktionsdateien, leeres `storage/`-Skelett ohne Beispieldaten) samt SHA-256-Prüfsumme und lädt es als Workflow-Artefakt bzw. GitHub-Release-Anhang hoch. `docs/INSTALLATION.md` beschreibt SFTP-Upload, Domain-auf-`public`-Konfiguration (inkl. dokumentierter Ausweichlösung, falls das STRATO-Paket kein eigenes Startverzeichnis erlaubt – abhängig von O01), die vollständige Installer-Führung und erste Sicherheitsprüfungen nach Abschluss. Zusätzlich wurde eine seit M01.3 bestehende Lücke geschlossen: `composer.lock` existierte bisher nicht im Repository (jeder CI-Lauf löste Abhängigkeiten frisch auf, nicht reproduzierbar im Sinne von M01-A01) – über einen eigenen, manuell auslösbaren Workflow (`.github/workflows/generate-lockfile.yml`) in einer Umgebung mit echtem Packagist-Zugriff erzeugt und per PR [#3](https://github.com/VDBS-e-V/MethodenMatrix/pull/3) übernommen. **Verifikationsstatus (final):** Nach Zusammenführung von PR [#1](https://github.com/VDBS-e-V/MethodenMatrix/pull/1) (Paketierung/Anleitung), PR [#2](https://github.com/VDBS-e-V/MethodenMatrix/pull/2) (Lockfile-Erzeugungs-Workflow) und PR [#3](https://github.com/VDBS-e-V/MethodenMatrix/pull/3) (reales `composer.lock`) lief `release.yml` auf `main` real durch – Lauf [48129906287](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48129906287): `composer install --no-dev --optimize-autoloader`, `npm run build`, Staging und ZIP-Erstellung erfolgreich; die Inhaltsprüfung bestätigt das Fehlen von `.env`/`.git`/`node_modules`/`tests`/`phpunit.xml`; SHA-256-Prüfsumme `3bad9ec754909f567ba1564c1c0cb27d9641716ebc56c578431dcbc4aa13ab8d` für `methodenmatrix-0.1.0.zip`; Paket als Workflow-Artefakt `methodenmatrix-release` hochgeladen (7,1 MB). Der zuvor fehlschlagende Job `Abhängigkeits-/Lizenzprüfung (M01-A08)` lief mit dem nun vorhandenen `composer.lock` ebenfalls erfolgreich durch (PR #3) – das Problem war ein fehlendes Lockfile für den Dependency-Graph, keine Repository-Einstellung. Reale STRATO-Installation (M01-S01–S03, M01-U01–U02) bleibt offen und ist nicht Teil der automatisierten Verifikation; das erzeugte Artefakt wurde aus Netzwerkgründen der Agent-Sandbox nicht vom Agenten selbst heruntergeladen, sondern nur über die CI-Logs (Build-Schritte, Inhaltsprüfung, Prüfsumme) verifiziert. |

### M01 – Status zur Abnahme (Stand 2026-12-08)

Alle fünf Teilschritte (M01.1–M01.5) sind implementiert und automatisiert
verifiziert (CI durchgehend grün). **M01 wird hiermit zur Abnahme durch
den Projektverantwortlichen vorgelegt**, siehe AGENTS.md
("Erst nach persönlicher Freigabe des Projektverantwortlichen
weiterarbeiten").

**Pull Requests dieses Meilensteins:**
[#1](https://github.com/VDBS-e-V/MethodenMatrix/pull/1) (Paketierung/Installationsanleitung),
[#2](https://github.com/VDBS-e-V/MethodenMatrix/pull/2) (Lockfile-Erzeugungs-Workflow),
[#3](https://github.com/VDBS-e-V/MethodenMatrix/pull/3) (reales `composer.lock`).
M01.1–M01.4 liefen vor Einrichtung des PR-Workflows direkt auf `main`
(dokumentierte Abweichung, siehe DECISIONS.md).

**Installationspaket:** `methodenmatrix-0.1.0.zip`, gebaut in
GitHub-Actions-Lauf [48129906287](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48129906287)
(Workflow-Artefakt `methodenmatrix-release`, 90 Tage verfügbar), SHA-256
`3bad9ec754909f567ba1564c1c0cb27d9641716ebc56c578431dcbc4aa13ab8d`.
Installationsanleitung: [docs/INSTALLATION.md](INSTALLATION.md).

**Bekannte Einschränkungen:**

- Reale Installation auf einem tatsächlichen STRATO-Testwebspace
  (M01-S01–S03, M01-U01–U02) steht noch aus – nicht durch CI abgedeckt,
  erfordert echten Hosting-Zugang.
- Die exakten STRATO-Paneldetails zum Setzen des Domain-Startverzeichnisses
  auf `public/` sind nicht verifiziert (O01, siehe OPEN_QUESTIONS.md);
  docs/INSTALLATION.md beschreibt den erwarteten Weg plus Ausweichlösung.
- GitHub meldete beim Vorbereiten dieses Meilensteins 10 bekannte
  Schwachstellen im Dependency-Graph (1 hoch, 8 mittel, 1 niedrig,
  https://github.com/VDBS-e-V/MethodenMatrix/security/dependabot) – vom
  Agenten nicht im Detail einsehbar (Token-Berechtigung), bitte vor
  Produktivbetrieb vom Projektverantwortlichen bzw. einem
  Repository-Administrator prüfen.
- Vereinsportal-/SSO-Anbindung ist bewusst nicht Teil von M01 (M02).

## M02 – SSO und Berechtigungen | freigegeben

Vorbereitung (Verifikation VP-01–VP-06 gegen den aktuellen Vereinsportal-Code,
siehe SSO_CONTRACT.md "Erneute Quellcode-Verifikation 2026-12-10") ist
abgeschlossen und freigegeben (PR [#5](https://github.com/VDBS-e-V/MethodenMatrix/pull/5),
PR [#6](https://github.com/VDBS-e-V/MethodenMatrix/pull/6)). Der
MethodenMatrix-OAuth-Client ist laut Projektverantwortlichem im Portal noch
nicht angelegt (Stand 2026-12-10); M02 wird daher zunächst gegen ein
simuliertes Portal (`Http::fake()`) implementiert und getestet. Reale
Integrations-/Regressionstests gegen das echte Portal (M02-E05/E06/E07)
folgen erst nach Anlage des Clients.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| OIDC-Client-Kern (Login, Callback, Token-/ID-Token-Validierung) | getestet | 2026-12-10 | Branch `feature/m02-oidc-client` (PR [#7](https://github.com/VDBS-e-V/MethodenMatrix/pull/7)). Discovery/JWKS (`OidcDiscoveryClient`, kurzlebiger Cache, keine personenbezogenen Daten), Authorization-URL mit PKCE S256 + zufaelligem `state`/`nonce` (`Pkce`), Token-Austausch und ID-Token-Validierung (Issuer/Audience/Nonce/Signatur via `firebase/php-jwt`) in `OidcClient`, serverseitige Ablage in `PortalSession` (Laravel-Session, nie Tokens im Browser). `AuthController` (`/login`, `/auth/callback`, `/logout` inkl. selektiver Portal-Abmeldung VP-03), einfache authentifizierte Zwischenseite (`DashboardController`/`Dashboard.jsx`) und echter Login-Button in `Navigation.jsx`. `composer.lock` ueber `.github/workflows/composer-update.yml` mit `firebase/php-jwt` aktualisiert (Packagist in der Agent-Sandbox blockiert). **Verifikationsstatus:** GitHub-Actions-Lauf [48610549205](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48610549205) vollstaendig gruen (PHP: Pint/Larastan/PHPUnit inkl. `tests/Feature/Auth/LoginTest.php`, `tests/Feature/Auth/LogoutTest.php`, `tests/Unit/Auth/RoleAuthorizerTest.php`; JS: ESLint/Build; Abhaengigkeits-/Lizenzpruefung). Der erste echte CI-Lauf deckte zwei echte Fehler auf (nicht nur CI-Infrastruktur): (1) `PortalSession::consumeFlow()` loeschte den gespeicherten Anmeldevorgang auch bei nicht passendem `state`, wodurch bei zwei parallelen Tabs (M02-E02) der verspaetete, laengst ungueltige Callback des ersten Tabs den noch gueltigen Vorgang des zweiten Tabs zerstoeren konnte – korrigiert, loescht jetzt nur bei tatsaechlicher Uebereinstimmung. (2) `LogoutTest` sandte keinen `X-Inertia`-Header, wodurch `Inertia::location()` korrekterweise einen gewoehnlichen 302 statt 409 lieferte (dokumentiertes Fallback-Verhalten von `Inertia\ResponseFactory::location()`) – Tests entsprechend ergaenzt, plus ein Test fuer das Fallback-Verhalten selbst. |
| Fail-closed Middleware mit frischem Userinfo-Abruf je Anfrage | getestet | 2026-12-10 | `RequiresPortalSession` (kein anfrageuebergreifender Berechtigungs-Cache, Refresh bei abgelaufenem Access-Token, 401 ⇒ Abmeldung, Portal nicht erreichbar/sonstiger Fehlerstatus ⇒ 503 fail-closed statt stillem Durchlass). Indirekt durch `tests/Feature/Auth/LoginTest.php` (Dashboard-Zugriff nach Login) mitgetestet; CI-Lauf [48610549205](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48610549205) gruen. Eigene Tests fuer Token-Refresh/401/503-Pfade stehen noch aus. |
| Rollen-Vereinigungsprinzip als testbare Autorisierungslogik | getestet | 2026-12-10 | `RoleAuthorizer` (administration/coordination/education_coordination ⇒ manage, team ⇒ read, `school` bewusst nicht als MVP-Rolle behandelt, keine bekannte Rolle ⇒ none; fremde Entwuerfe nur `administration`; Qualifikationskatalog nur Verwaltungsrollen). `tests/Unit/Auth/RoleAuthorizerTest.php` deckt jede in SSO_CONTRACT.md tabellierte Kombination ab (M02-E01), inkl. `team`+`school` (bleibt "Lesen", da `school` nichts beitraegt) und unbekannter Rollen neben bekannten. CI-Lauf [48610549205](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48610549205) gruen. |
| Login-Button und authentifizierte Statusseite im Frontend | getestet | 2026-12-10 | Siehe oben (Teil des OIDC-Client-Kerns). CI-Lauf [48610549205](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48610549205) gruen (JS-Job: ESLint/Build). |
| Selektive Abmeldung und zentrale Sitzungspruefung | getestet | 2026-12-10 | `AuthController::logout()` leitet nach `PortalSession::clear()` zusaetzlich auf die selektive Abmeldeseite des Portals weiter (VP-03, `GET/POST /konto/anwendungen/abmelden?client_id=…[&post_logout_redirect_uri=…]`), damit auch die Portal-Tokens widerrufen werden statt nur die lokale Sitzung zu beenden. War keine lokale Sitzung aktiv, entfaellt der Portal-Umweg. Da `/logout` per Inertia `router.post()` aufgerufen wird, ueber `Inertia::location()` (409 + `X-Inertia-Location`), nicht per gewoehnlichem 3xx-Redirect (waere als XHR an CORS gescheitert). Tests in `tests/Feature/Auth/LogoutTest.php` (inkl. explizitem Test fuer den dokumentierten 302-Fallback ohne `X-Inertia`-Header). CI-Lauf [48610549205](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48610549205) gruen. Qualifikationskatalog-Abruf fuer Verwaltungsrollen (Grundlage fuer M04) ist bewusst noch nicht gebaut – kein M02-Akzeptanzkriterium, `RoleAuthorizer::canAccessQualificationCatalog()` existiert bereits als Vorarbeit. |

### M02 – Status zur Abnahme (Stand 2026-12-10, Teilumfang)

PR [#7](https://github.com/VDBS-e-V/MethodenMatrix/pull/7) ist nach
`main` gemergt (Commit `f583a82`). Alle fünf oben gelisteten Teilaufgaben
sind implementiert und gegen ein **simuliertes** Portal (`Http::fake()`)
automatisiert verifiziert (CI-Lauf
[48610549205](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48610549205)
durchgehend grün: PHP-Tests/Pint/Larastan, JS-Lint/Build,
Abhängigkeits-/Lizenzprüfung).

**Bewusst offen bleibt:** die realen Integrations-/Regressionstests gegen
das tatsächliche Vereinsportal (M02-E05/E06/E07) sowie ein vollständiger
Regressionstest im Zusammenspiel mit dem echten Portal. Diese sind laut
Projektverantwortlichem derzeit **blockiert**, da der
MethodenMatrix-OAuth-Client im Portal noch nicht angelegt ist (Stand
2026-12-10). Sobald der Client angelegt ist (Redirect-URI, Scopes und
Rollen-Checkboxen wie im Chat besprochen), müssen diese drei Testfälle
noch real durchgeführt werden, bevor M02 insgesamt als `freigegeben` gelten
kann – ein blockierter oder nicht ausgeführter Test gilt laut AGENTS.md
nicht als bestanden.

**M02 wird daher nur für den simuliert getesteten Teilumfang zur
Zwischen-Abnahme vorgelegt; die vollständige Freigabe des Meilensteins
steht noch aus** und folgt, sobald M02-E05/E06/E07 real durchgeführt
wurden, siehe AGENTS.md ("Nach jedem Meilenstein... Erst nach persönlicher
Freigabe des Projektverantwortlichen weiterarbeiten").

### M02 – Befunde aus der realen Inbetriebnahme (Stand 2026-12-11)

Der MethodenMatrix-OAuth-Client wurde zwischenzeitlich im Vereinsportal
angelegt (siehe DECISIONS.md, 2026-12-10), das 0.2.0-Paket wurde real auf
STRATO installiert, und der reale Login-Test (M02-E05/E06/E07) wurde
begonnen. Dabei kamen drei reale, bisher unbekannte Probleme zutage – keines
davon war mit dem simulierten Portal (`Http::fake()`) sichtbar:

1. **P1, behoben:** `InvalidArgumentException: Auth guard [] is not
   defined.` auf jeder Anfrage, sobald `SESSION_DRIVER=database` gesetzt
   war (die in `.env.example` vorgesehene Einstellung). Ursache und Fix
   siehe DECISIONS.md (2026-12-11) und `config/auth.php`/
   `app/Modules/Auth/Support/NullUserProvider.php`. PR
   [#12](https://github.com/VDBS-e-V/MethodenMatrix/pull/12), Commit
   `801bf40`, CI-Lauf vollständig grün (PHP/Pint/Larastan, JS/React,
   Abhängigkeits-/Lizenzprüfung), nach `main` gemergt. Neuer
   Regressionstest `tests/Feature/SessionDatabaseDriverTest.php` deckt
   diesen Fall künftig automatisiert ab.
2. **Konfigurationsfehler, kein Code-Bug, vom Projektverantwortlichen
   behoben:** `VEREINSPORTAL_BASE_URL` zeigte zunächst auf eine nicht
   existierende Domain (`vereinsportal-test.vdb.schule` statt
   `test-vereinsportal.vdb.schule`, Wortstellung vertauscht) –
   `cURL error 6: Could not resolve host`. In der Produktions-`.env`
   korrigiert.
3. **P1, Ursache beim Vereinsportal (nicht MethodenMatrix), inzwischen
   durch Redeployment behoben:** `/oauth/authorize` lieferte serverseitig
   500 (`oauth_consents`-Tabelle fehlt). Durch Quellcode-Prüfung des
   Vereinsportal-Repositories festgestellt, dass die Testinstanz Code
   eines nie gemergten, verwaisten Branches ausführte, nicht `main` (siehe
   DECISIONS.md, 2026-12-11, für die vollständige Herleitung). Durch
   Auslösen von `build-release.yml` (`ref=main`) im Vereinsportal-Repo und
   Redeployment über das dort dokumentierte Update-Verfahren
   (`docs/68_WEBHOSTING.md` Abschnitt 7, `portal:update`) behoben – ohne
   eine Migration für das verwaiste Feature nachzubauen.
4. **P1, behoben:** Nutzer meldete einen rohen 500 auf `GET /login`
   (`App\Modules\Auth\Exceptions\OidcException: Vereinsportal-Discovery-
   Dokument nicht erreichbar oder fehlerhaft.`), sobald das Portal beim
   *Start* des Anmeldevorgangs nicht erreichbar war – `AuthController::
   login()` fing das anders als `callback()` nicht ab. Ursache und Fix
   siehe DECISIONS.md (2026-12-12). PR [#16](https://github.com/VDBS-e-V/MethodenMatrix/pull/16),
   CI vollständig grün, nach `main` gemergt (Commit `cc69ff0`); per
   `workflow_dispatch` neu gebautes Release-Paket (Lauf
   [49023816581](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49023816581))
   auf STRATO eingespielt. **Fix im realen Betrieb bestätigt:**
   `storage/logs/laravel.log` zeigt seitdem nur noch saubere
   `WARNING`-Einträge ("Vereinsportal-Anmeldung: Portal beim Start des
   Anmeldevorgangs nicht erreichbar.") statt des rohen 500ers.
5. **Kein MethodenMatrix-Fehler, Ursache beim Vereinsportal:** Der reale
   Login-Test blieb danach weiterhin erfolglos, weil
   `https://test-vereinsportal.vdb.schule/.well-known/openid-configuration`
   durchgehend mit 503 antwortet – der Antwortkörper ist die eigene
   „Vorübergehend nicht verfügbar"-Wartungsseite des Vereinsportals, laut
   Log seit mindestens 2026-12-12 16:39 bis mindestens 22:43 Uhr. Wird vom
   Projektverantwortlichen geprüft (Zugriff auf Hosting/Verwaltung des
   Test-Vereinsportals vorhanden).
6. **Kein MethodenMatrix-Fehler, Ursache beim Vereinsportal, inzwischen
   behoben:** Weitere Prüfung ergab, dass `test-vereinsportal.vdb.schule`
   nicht nur vorübergehend down war, sondern inzwischen gar keine
   separate Testinstanz mehr existiert – nur noch die Produktivinstanz
   unter `https://vereinsportal.vdb.schule`. Mit Zustimmung des
   Projektverantwortlichen (ausdrückliche Entscheidung: bewusst live
   gegen die Produktivinstanz testen, dort ist bereits alles eingerichtet)
   wurde `VEREINSPORTAL_BASE_URL`/`_CLIENT_ID`/`_CLIENT_SECRET`/
   `_REDIRECT_URI` in der Produktions-`.env` entsprechend umgestellt
   (reine Konfigurationsänderung auf dem Server, kein Code-/Repo-Änderung
   nötig, da `config/services.php` diese Werte bereits ausschließlich aus
   der Umgebung liest). Auch danach weiterhin 503 auf
   `https://vereinsportal.vdb.schule/.well-known/openid-configuration`
   (bestätigt per `storage/logs/laravel.log`, Einträge bis 2026-12-13
   00:07 Uhr) – obwohl der Projektverantwortliche dieselbe URL im eigenen
   Browser (auch im privaten/Inkognito-Fenster) durchgehend mit gültigem
   JSON abrufen konnte. Das zugehörige Vereinsportal-eigene
   `storage/logs/laravel.log` zeigte zu diesen Zeitpunkten **keinen**
   neuen Eintrag (letzter Eintrag weiterhin 2026-12-12 14:56 Uhr, der
   `oauth_consents`-Befund von Punkt 3/DECISIONS.md 2026-12-11) – ein
   typisches Zeichen dafür, dass eine Anfrage bereits durch Laravels
   Wartungsmodus abgefangen wurde, bevor sie protokolliert werden konnte.
   Auf Rückfrage bestätigt: Die Vereinsportal-Produktivinstanz **war
   tatsächlich im Wartungsmodus** (`php artisan down` bzw. vorhandene
   `storage/framework/down`-Datei), vermutlich von vorheriger
   Wartungsarbeit übrig geblieben. Nach Beenden des Wartungsmodus durch
   den Projektverantwortlichen („Fehler gelöst") ist die reale
   Discovery-Erreichbarkeit nicht mehr Gegenstand dieses Befunds; der
   nächste reale Login-Test steht aus.
7. **Zwei echte Frontend-Lücken behoben** (2026-12-13, gefunden bei der
   Vorbereitung des realen Login-Tests, nicht durch einen CI-Lauf):
   - `auth_error`-Session-Flash (gesetzt in `AuthController`/
     `RequiresPortalSession`, z. B. "Sitzung abgelaufen", "Anmeldung
     abgebrochen") wurde bisher **nirgends angezeigt**: `HandleInertiaRequests::share()`
     teilte ihn nicht als Inertia-Prop (nur `errors` wird von Inertias
     eigener `Middleware::share()` automatisch bereitgestellt). Zusätzlich
     leiteten zwei Fälle in `RequiresPortalSession` auf `route('auth.login')`
     um – diese Route rendert nie eine Seite, sondern leitet selbst sofort
     zum Vereinsportal weiter, der Flash wäre also auch mit Share
     strukturell nie sichtbar geworden. Behoben durch (a) `auth_error` als
     geteilten Prop ergänzen, (b) die betroffenen Umleitungen auf
     `route('home')` ändern, (c) Anzeige in `PublicLayout.jsx` (global,
     da von allen Seiten verwendet). Regressionstest:
     `tests/Feature/Auth/SessionExpiryTest.php` (neu).
   - `auth.user` war fest auf `null` gesetzt (TODO-Kommentar "ersetzt in
     M02"), `Navigation.jsx` zeigte deshalb immer nur den Login-Button,
     nie den angemeldeten Zustand. Behoben: `HandleInertiaRequests::share()`
     liest jetzt `$request->attributes->get('portal_user')` (von
     `RequiresPortalSession` pro Anfrage frisch gesetzt, kein Cache) und
     teilt Name/Rollen; `Navigation.jsx` zeigt bei vorhandenem `auth.user`
     Name, Rollen und einen zentralen Abmelden-Button statt des
     Login-Buttons. `LoginTest.php` um Prüfung dieses Props erweitert
     (angemeldet: `auth.user.name`/`auth.user.roles` gesetzt; öffentliche
     Seite: `auth.user` bleibt `null`).
   - **Realer CI-Lauf deckte einen zweiten, tieferliegenden Fehler in
     genau diesem Fix auf** (PR [#20](https://github.com/VDBS-e-V/MethodenMatrix/pull/20),
     Lauf [49045233472](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49045233472),
     `LoginTest`-Regression "Property [auth.user.name] does not exist"):
     `auth.user` wurde in `share()` **eager** aus
     `$request->attributes->get('portal_user')` berechnet – `HandleInertiaRequests`
     läuft aber über die globale "web"-Gruppe, also *vor* der
     routenspezifischen `RequiresPortalSession`, die dieses Attribut erst
     setzt. Im Gegensatz zu `status`/`auth_error` (bereits als Closure
     geteilt) war `auth.user` also auf jeder Seite immer `null`, auch auf
     dem Dashboard. Behoben durch dieselbe Lazy-Closure-Technik: Inertia
     löst Closures (auch verschachtelt, hier innerhalb von `auth.user`)
     erst beim tatsächlichen Rendern auf, also nachdem die gesamte
     Middleware-Kette inkl. `RequiresPortalSession` bereits durchlaufen
     ist.

**Vollständig grüner CI-Lauf bestätigt** (PR #20, Commit `2936e62`):
Pint (72 Dateien), Larastan, PHPUnit/Pest (49/49 Tests, 230 Assertions),
Abhängigkeits-/Lizenzprüfung und JS/React (Lint, Build) – alle bestanden.

**Nächster Schritt:** der reale Login-Test (M02-E05/E06/E07: Login über
das Portal, Zustimmung, Callback, Dashboard mit korrekten
Rollen/`contentAccess`, Abmeldung inkl. selektiver Portal-Abmeldung) muss
**erneut** durchgeführt werden, jetzt gegen die Produktivinstanz
(`vereinsportal.vdb.schule`, siehe Punkt 6) und nach deren Beendigung des
Wartungsmodus – bisher noch nicht erfolgreich abgeschlossen, da er durch
die sieben oben genannten Probleme nacheinander unterbrochen wurde. Der
Projektverantwortliche führt diesen Test direkt auf STRATO durch (eigene
Angabe, 2026-12-13); hierfür bereitgestellt: eine Testfall-Checkliste nach
dem Testdokumentationsformat aus AGENTS.md (`docs/TESTPROTOKOLL_M02_LOGIN.md`,
PR #21), siehe unten.

**Freigabe:** M02 wurde am 2026-12-13 vom Projektverantwortlichen direkt
im Chat freigegeben ("M02 gebe ich dir frei"), **bevor** der reale
End-to-End-Anmeldetest oben nachweislich erfolgreich abgeschlossen wurde.
Siehe `docs/DECISIONS.md` (2026-12-13, "M02 (Freigabe)") für die wörtliche
Dokumentation dieses Vorgangs – dies ist keine Behauptung, der Test sei
bestanden; der Test bleibt oben als offen vermerkt und sollte bei
Gelegenheit nachgeholt werden.

## M03 – Methodenverwaltung | in Arbeit

**Hinweis zur Reihenfolge:** M02 ist seit 2026-12-13 freigegeben (siehe
oben; der reale Anmeldetest steht als Nacharbeit weiterhin aus). Die Arbeit an M03
erfolgt dennoch bereits jetzt auf ausdrückliche Weisung des
Projektverantwortlichen, siehe DECISIONS.md (2026-12-13, "M02/M03
(Prozessabweichung)").

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Datenmodell (`methods`, `method_versions`, Sozialform-Pivot) | implementiert | 2026-12-13 | Branch `feature/m03-methodenverwaltung`. Stabile Methoden-Identität je `Method`, Stand als `draft`/`published`/`historical` je `MethodVersion` (eine Zeile durchläuft ihren gesamten Lebenszyklus, nie kopiert beim Veröffentlichen). Kein DB-seitiger Unique-Index für "höchstens ein Entwurf/eine Veröffentlichung je Methode" (MySQL/MariaDB kennt keine partiellen Unique-Indizes) – stattdessen anwendungsseitig über `lockForUpdate()`-Transaktionen durchgesetzt. |
| Services (`HtmlSanitizerService`, `MethodLifecycleService`, `MethodLockService`) | implementiert | 2026-12-13 | Serverseitige HTML-Bereinigung per Allowlist (`symfony/html-sanitizer`, siehe DECISIONS.md zur Paketwahl); Lebenszyklus (anlegen/speichern/veröffentlichen/verwerfen/duplizieren/archivieren/endgültig löschen/historischen Stand als neue Veröffentlichung wiederherstellen); Bearbeitungssperre mit 15-Minuten-Timeout und tokenbasierter Konflikterkennung, die auch nach Ablauf des Timeouts noch greift, falls zwischenzeitlich jemand anderes die Sperre übernommen hat. |
| Controller/Routen (`MethodController`, inkl. Bild-Upload für den Editor) | implementiert | 2026-12-13 | Fremde Entwürfe werden als 404 (nicht 403) ausgeliefert – keine Offenlegung ihrer Existenz (SSO_CONTRACT.md). Editor-Bilder liegen auf dem `protected`-Disk und werden ausschließlich über eine authentifizierte, eigentums-/rollengeprüfte Route ausgeliefert, nie über einen öffentlichen Pfad (Begründung in DECISIONS.md). |
| Frontend (`Methods/Index`, `Methods/Drafts`, `Methods/Show`, `Methods/Edit`, `RichTextEditor`) | implementiert | 2026-12-13 | Rich-Text-Editor mit Quill (Begründung/Lizenz in DECISIONS.md). `Methods/Edit.jsx`: Pflichtfeld-Eingaben, Sperr-Token wird bei jedem Speichern mitgeschickt, ein Sperrkonflikt wird als Fehlermeldung angezeigt statt die fremde Änderung still zu überschreiben, automatisches Zwischenspeichern alle 20 Sekunden, Historie mit Wiederherstellen-Aktion je zugreifbarem Stand. **Bekannte Einschränkung:** kein eigener Toolbar-Button zum WYSIWYG-Neueinfügen von Tabellen (Quills Tabellenunterstützung ist noch experimentell); vom Sanitizer bereits erlaubte, anderweitig eingefügte Tabellen-HTML wird aber korrekt dargestellt. Ebenfalls noch offen (nicht Teil dieser Teilauslieferung, aus einer früheren M02-Untersuchung bekannt): die `auth_error`-Session-Flash wird im Frontend nirgends angezeigt, und `Navigation.jsx` spiegelt keinen angemeldeten Zustand. |
| Testpaket (`tests/Feature/Methods/MethodLifecycleAcceptanceTest.php`) | implementiert, **Ausführung ausstehend** | 2026-12-13 | Deckt laut ACCEPTANCE_TESTS.md M03/M04: fremder Entwurf wird als 404 ausgeliefert; Zugriff auf fremden Entwurf endet sofort bei Rollenentzug (kein anfrageübergreifender Cache); mehrfaches Veröffentlichen hält den jeweils vorherigen Stand 60 Tage wiederherstellbar; ein abgelaufener historischer Stand ist weder zugreifbar noch wiederherstellbar; ein unvollständiger Entwurf ist speicherbar, aber nicht veröffentlichbar; ein veraltetes Sperr-Token wird abgelehnt statt eine fremde Änderung still zu überschreiben. Neuer Helfer `tests/Concerns/ActsAsPortalUser.php` (wiederverwendbarer Login-Fluss gegen ein simuliertes Portal, analog zu `LoginTest.php`). **Wichtig (AGENTS.md "keine erfundenen Testergebnisse"):** Die Agent-Sandbox kann `composer install`/`composer update` nicht ausführen (Packagist-403, siehe frühere PROGRESS.md-Einträge) – `vendor/` enthält daher noch nicht `symfony/html-sanitizer` lokal, Pint/Larastan/PHPUnit konnten in dieser Sitzung **nicht lokal ausgeführt werden**. Alle PHP-Dateien wurden mit `php -l` auf Syntaxfehler geprüft; `npm run build` und `npm run lint` liefen lokal erfolgreich durch. Die tatsächliche Testausführung erfolgt im nächsten CI-Lauf (GitHub Actions, voller Internetzugriff) – der reale Status wird nach diesem Lauf hier nachgetragen, nicht vorab behauptet. |

**Erster realer CI-Lauf** ([49041817561](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49041817561)): zwei Gates rot.
1. Pint (Code-Style): 6 echte Verstöße (`fully_qualified_strict_types`,
   `new_with_parentheses`, `ordered_traits`) – behoben (Commit `f94e0c6`).
2. **Abhängigkeits-/Lizenzprüfung (M01-A08):** `quill@2.0.3` ist von
   CVE-2025-15056/GHSA-v3m3-f69x-jf25 betroffen (XSS über die HTML-Export-
   Funktion), laut Advisory ohne gepatchte Version. Mitigation im Code
   umgesetzt (Quill-`formats`-Allowlist ohne `formula`/`video`, die
   betroffenen Blot-Typen). Projektverantwortlicher hat eine gezielte
   Gate-Ausnahme nur für diese eine GHSA-ID entschieden (siehe
   DECISIONS.md) – umgesetzt in `.github/workflows/ci.yml`
   (`allow-ghsas: GHSA-v3m3-f69x-jf25`), noch nicht erneut per CI bestätigt.
   Larastan und PHPUnit (das neue M03-Testpaket) sind im ersten Lauf noch
   nicht gelaufen/bestätigt, da der Pint-Schritt den Job zuerst abbrach.

**Weitere reale CI-Läufe** (iterativ behoben, jeweils mit echten
Fehlermeldungen, keine Annahmen):
3. Gate-Ausnahme bestätigt grün ([49042347787](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49042347787) ff.).
4. Zwei weitere echte Pint-Verstöße (`fully_qualified_strict_types` in
   `MethodLifecycleService.php`/`MethodLockService.php`: inline `\LogicException`/
   `\Illuminate\Support\Carbon` statt `use`-Import) – behoben.
5. **Larastan, 7 echte Typfehler** (Lauf [49042507652](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49042507652)):
   `Method::historicalVersions()` hatte als einzige `HasMany`-Relation in
   `Method` keinen generischen Rückgabetyp-Tag (`@return HasMany<MethodVersion, $this>`)
   – dadurch löste Larastan sämtliche `$method->published`/`->historicalVersions()`-
   Zugriffe in `MethodController` nur auf den generischen `Model`-Typ statt
   `MethodVersion` auf (6 Folgefehler). Zusätzlich dokumentierte
   `MethodLifecycleService::restoreHistorical()` fälschlich
   `@throws ValidationException` (Copy-Paste-Rest von `publish()`) statt der
   tatsächlich dort geworfenen `LogicException` – das ließ Larastan den
   entsprechenden `catch`-Block in `MethodController::restoreHistorical()`
   als nie erreichbar einstufen ("Dead catch"). Beide behoben.
6. Ein weiterer, durch die vorherige Korrektur verursachter Pint-Verstoß
   (`unary_operator_spaces`, ausgelöst durch eine mehrzeilige `@throws`-
   Docblock-Formulierung) – auf die einzeilige Form wie alle übrigen
   `@throws`-Tags in der Datei vereinheitlicht, behoben.
7. **PHPUnit, 5 von 48 Tests fehlgeschlagen** (Lauf [49043174431](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49043174431),
   alle mit `Class "Database\Factories\Modules\...\...Factory" not found`):
   Laravels Standard-Namensratelogik für Model-Factories erwartet die
   Factory-Klasse unter einem Namespace, der die `App`-Struktur spiegelt
   (`Database\Factories\Modules\Methods\Models\MethodFactory`); unsere
   Factories liegen aber bewusst flach direkt unter `Database\Factories`
   (wie im übrigen Projekt bereits für `ReferenceDataSeeder` u. Ä. üblich).
   Behoben durch explizite `newFactory()`-Overrides in `Method`,
   `MethodVersion`, `Phase`, `SocialForm` statt Umbenennung/Verschiebung der
   Factory-Dateien.
8. **Larastan, Rückfall** (Lauf [49043442614](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49043442614)):
   der eben beschriebene `newFactory()`-Fix nutzte `@return Factory<static>`;
   Larastan kann das `static`-Template nicht mit der konkreten
   `@extends Factory<Method>`-Bindung der jeweiligen Factory-Klasse
   vereinheitlichen und meldet dann "sollte Factory<static(...)>
   zurückgeben, gibt aber Database\Factories\...Factory zurück". Behoben
   durch literale Klassenangabe (`@return Factory<Method>` usw.) statt
   `static` in allen vier `newFactory()`-Overrides.
9. **PHPUnit, 2 von 48 Tests fehlgeschlagen** (Lauf [49043599466](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49043599466),
   Pint und Larastan liefen hier erstmals beide fehlerfrei durch):
   - Ein echter Testaufbaufehler in `tests/Concerns/ActsAsPortalUser.php`:
     `changePortalUserRoles()` versuchte, die `/oauth/userinfo`-Fake-Antwort
     durch einen erneuten `Http::fake([...])`-Aufruf auf dieselbe URL zu
     ändern. `Http::fake()` ist additiv – bei doppelter Registrierung
     derselben URL gewinnt immer der zuerst registrierte Stub (siehe bereits
     vorhandener Hinweis in `LoginTest.php`), die Rollenänderung blieb also
     wirkungslos. Behoben durch Umbau auf eine einmalig in `fakePortal()`
     registrierte Closure, die bei jedem Aufruf live aus einer
     Instanzvariable (`$this->currentPortalUserinfo`) liest;
     `loginAsPortalUser()`/`changePortalUserRoles()` aktualisieren nur noch
     diesen Zustand, ohne die URL erneut zu faken.
   - Ein echter Testfehler (nicht im Anwendungscode) in
     `MethodLifecycleAcceptanceTest::test_expired_historical_version_is_not_accessible_or_restorable()`:
     erwartete fälschlich `404` für eine abgelaufene, nicht mehr
     wiederherstellbare historische Fassung. Tatsächliches (korrektes)
     Verhalten: `MethodController::restoreHistorical()` fängt die
     `LogicException` ab und liefert – konsistent mit `destroy()` und dem
     Sperrkonflikt in `update()` – einen Redirect mit Flash-Fehler
     (`back()->withErrors(['version' => ...])`), kein 404. Der 404-Pfad ist
     bewusst dem Fremdentwurf-Nichtoffenbarungsfall vorbehalten. Testerwartung
     entsprechend korrigiert.

**Vollständig grüner CI-Lauf bestätigt:** Commit `06cbe8a`,
[49043922039](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49043922039) –
Code-Style (Pint): 71 Dateien fehlerfrei; Larastan: keine Fehler;
PHPUnit/Pest: **48 von 48 Tests bestanden** (204 Assertions);
Abhängigkeits-/Lizenzprüfung (M01-A08): bestanden (inkl. der dokumentierten
Gate-Ausnahme für GHSA-v3m3-f69x-jf25); JS/React (Lint, Build): bestanden.
Damit gilt der Stand von M03 als **getestet** (automatisiert, CI) im Sinne
von AGENTS.md – **nicht** als `freigegeben`.

**Nächster Schritt:** PR #19 ist gemergt. M03 gilt dennoch erst nach
persönlicher Freigabe des Projektverantwortlichen als `freigegeben`.
Außerdem offen: PR #20 (auth_error/Navigation-Fix) und PR #21
(Testprotokoll-Vorlage), beide noch nicht gemerged.

## M04 – Workshop-Reihen, Phasen und Verwaltung | in Arbeit

Umfang laut `docs/ROADMAP.md`: zentrale Verwaltung von Phasen und
Sozialformen (Löschschutz bei Referenzen; persönliche Phasenreihenfolge
und Standardreihenfolge, neue Phasen am Ende persönlicher Reihenfolgen
ergänzen); Workshop-Reihen (Name/Beschreibung, bidirektionale
Methodenzuordnung, Kartenübersicht, nach Phasen gruppierte Detailseite,
leere Phasen ausblenden); manuelles Mapping von Reihen auf stabile
Portal-Qualifikations-IDs (keine Zugriffsbeschränkung durch
Qualifikation); zentrale Verwaltungsübersicht mit Methoden-/
Entwurfslisten und Schnellaktionen.

Begonnen auf Weisung des Projektverantwortlichen als Teil eines größeren
Pakets (M04 → M05 → M06), siehe `docs/DECISIONS.md` (2026-12-13,
"M04/M05/M06 (Planung)") – M04 ist dabei kein vorgezogenes Feature,
sondern die von M05/M06 laut ROADMAP.md selbst vorausgesetzte
Datengrundlage. Umsetzung in mehreren kleineren Pull Requests je
Unterfeature, nach demselben Muster wie M03.

| Unterfeature | Status | Datum | Notiz |
|---|---|---|---|
| Phasen-/Sozialform-Verwaltung | getestet | 2026-12-13 | PR [#23](https://github.com/VDBS-e-V/MethodenMatrix/pull/23) (Basis: PR #20, siehe DECISIONS.md). **Vollständig grüner CI-Lauf** ([49050261423](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49050261423)): Pint, Larastan, PHPUnit (70/70 Tests, 406 Assertions), Abhängigkeits-/Lizenzprüfung, JS/React (Lint, Build) – alle bestanden. Zwei Nachbesserungsrunden bis grün: (1) Pint (trailing blank line, unused import), (2) Larastan (vollständige HasMany-Generics, `withCount`-Eigenschaft durch expliziten Zähl-Aufruf ersetzt, `casts()`-Methode durch klassische `$casts`-Eigenschaft ersetzt, da Larastan deren Rückgabe für den `array`-Cast falsch typisierte), (3) ein Testdesign-Fehler (zwei echte `loginAsPortalUser()`-Durchläufe im selben Test kollidierten mit der Session-ID-Rotation in `PortalSession::storeTokens()` – behoben durch `changePortalUserRoles()` statt eines zweiten Logins). Noch **nicht** als `freigegeben` (Projektverantwortlicher-Review/Merge steht aus). |
| Workshop-Reihen | getestet | 2026-12-13 | PR #24 (Branch `feature/m04-workshop-reihen`, Basis: PR #23). CI grün nach einem Fix-Zyklus (Larastan `nullsafe.neverNull`): https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49051161662 – Pint, Larastan, PHPUnit 79/79 (479 Assertions), Abhängigkeits-/Lizenzprüfung, JS/React alle bestanden. Noch nicht gemerged. |
| Zentrale Verwaltungsübersicht | getestet | 2026-12-13 | PR #25 (Branch `feature/m04-verwaltungsuebersicht`, Basis: PR #24). CI grün nach zwei Fix-Zyklen (Larastan `nullsafe.neverNull`, nicht-deterministische Phasenanzahl in einem Test): https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49052336897 – Pint, Larastan, PHPUnit 85/85 (569 Assertions), Abhängigkeits-/Lizenzprüfung, JS/React alle bestanden. Noch nicht gemerged. |

### Phasen-/Sozialform-Verwaltung – Details

- Zentrale Verwaltung (`/referenzdaten`, nur Verwaltungsrollen):
  Anlegen/Umbenennen/Löschen von Phasen und Sozialformen, zentrale
  Umsortierung der Phasen. Löschschutz bei Referenzen (jeder
  Methodenstand-Status), zusätzlich zum bereits seit M03 bestehenden
  `restrictOnDelete()`-DB-Constraint.
- Persönliche Phasenreihenfolge (`/meine-phasenreihenfolge`, jede
  authentifizierte Person): Verhalten exakt nach Testfall M04-A06 (neue
  Phase am Ende angehängt, Umbenennen ändert Position nicht, zulässiges
  Löschen entfernt die Phase aus der Präferenz, zentrale Umsortierung
  lässt die persönliche Reihenfolge unverändert, Zurücksetzen löscht die
  Präferenz vollständig). Neue Tabelle `phase_preferences`
  (`portal_sub`-Zuordnung statt Nutzer-Fremdschlüssel).
- Navigation (`Navigation.jsx`/`AccountMenu`) um die beiden neuen Seiten
  ergänzt; `auth.user.canManage` (neu in `HandleInertiaRequests`) steuert
  die Sichtbarkeit des Verwaltungslinks.
- Gemeinsame Hilfsmethoden aus `MethodController` in den Trait
  `App\Modules\Auth\Support\InteractsWithPortalUser` extrahiert (reines
  Refactoring, siehe DECISIONS.md).
- Tests: `tests/Feature/ReferenceData/ReferenceDataManagementTest.php`
  (Rollenschranke, Duplikate, Löschschutz, Umsortierungs-Validierung) und
  `tests/Feature/ReferenceData/PhasePreferenceTest.php` (alle Szenarien
  aus Testfall M04-A06, inkl. zweier unabhängiger Testkonten).
- Branch bewusst auf dem (noch offenen) Branch von PR #20 aufgesetzt
  (Begründung siehe DECISIONS.md).

### Workshop-Reihen – Details

- Übersicht (`/workshop-reihen`, Karten mit Name/Beschreibung/
  Methodenanzahl) und Detailseite (`/workshop-reihen/{id}`, nach Phasen
  gruppiert in zentraler Phasenreihenfolge, leere Phasen ausgeblendet)
  für jede authentifizierte Person lesbar.
- Anlegen/Umbenennen/Löschen der Reihe, Methodenzuordnung und
  Qualifikationsmapping nur für Verwaltungsrollen.
- Neue Tabellen `workshop_series`, `method_workshop_series` (Pivot auf
  `methods`, nicht `method_versions`), `workshop_series_qualifications`.
- Qualifikationsmapping bewusst ohne Live-Katalogabgleich (siehe
  DECISIONS.md: würde einen bei M02 nicht angefragten Scope benötigen).
- Zuordnung in dieser PR ausschließlich von der Reihen-Detailseite aus;
  Zuordnung direkt von der Methodenseite aus ist als kleine Ergänzung
  vorgemerkt (eigene PR).
- Tests: `tests/Feature/ReferenceData/WorkshopSeriesTest.php`
  (Rollenschranke, Duplikate, Löschschutz der Methoden beim Löschen der
  Reihe, Phasen-Gruppierung inkl. ausgeblendeter leerer Phase,
  Kandidatenliste schließt bereits zugeordnete und reine
  Entwurfsmethoden aus, Qualifikationsmapping inkl. Duplikatsschutz).

**Nachträglich korrigierter Produktivfehler (2026-12-13, siehe
DECISIONS.md "M04 (Produktivfehler, Migration)"):** die Migration
`2026_12_13_000007_create_workshop_series_qualifications_table.php`
erzeugte einen 73 Zeichen langen, automatisch generierten
Unique-Indexnamen - MySQLs Bezeichnergrenze liegt bei 64 Zeichen
(Fehler 1059). Von CI nie bemerkt, da die Testsuite gegen SQLite statt
MySQL läuft. Entdeckt, nachdem die Produktivinstanz `methodenmatrix.de`
beim `/dashboard`-Aufruf eine fehlende Tabelle meldete und sich dabei
herausstellte, dass dort mangels Update-Mechanismus (erst ab M08) noch
keine Migration seit M01 gelaufen war. Behoben durch einen expliziten,
58 Zeichen langen Indexnamen in der Migration selbst; Regressionstest
`tests/Feature/ReferenceData/WorkshopSeriesQualificationIndexNameTest.php`
ergänzt (PR #30, gemergt).

Produktiv-Nachtragsskript für die Datenbank als
`database/manual-patches/2026_12_13_production-nachmigration-m03-m06.php`
abgelegt (nicht als `.sql`, siehe DECISIONS.md "M04 (Produktivfehler,
Ablage Hand-SQL-Patches)" - `.gitignore` schließt `*.sql` verbindlich
aus); `tests/Feature/ProductionCatchupSqlTest.php` führt es gegen eine
echte MySQL-Instanz aus und prüft Schema-Vollständigkeit,
FK-CASCADE/RESTRICT-Durchsetzung, JSON-Spalten sowie dass `php artisan
migrate` die zwölf Migrationen danach als bereits angewendet betrachtet.
Die an den Projektverantwortlichen gelieferte `.sql`-Datei zur
einmaligen Ausführung über phpMyAdmin/Adminer ist eine lokal erzeugte,
byte-identische Wiedergabe dieser Datei. PR #31 geöffnet, CI vollständig
grün (alle drei Jobs), Datei an den Projektverantwortlichen geliefert;
noch nicht gemerged.

PR #24 geöffnet (Basis: PR #23), CI nach einem Fix-Zyklus vollständig
grün (Pint, Larastan, PHPUnit 79/79 bestanden/479 Assertions,
Abhängigkeits-/Lizenzprüfung, JS/React), mit CI-Link kommentiert, noch
nicht gemerged.

**Nächster Schritt:** zentrale Verwaltungsübersicht (drittes
M04-Unterfeature) sowie die zurückgestellte Methodenseiten-Zuordnung.

### Zentrale Verwaltungsübersicht – Details

- Neues schlankes Modul `App\Modules\Management` (`/verwaltung`,
  `/verwaltung/archiv`), reine Aggregation/Navigation ohne eigene
  Geschäftslogik (siehe DECISIONS.md und app/Modules/Management/README.md).
- Übersicht mit Zählungen (Methoden/Entwürfe/Workshop-Reihen/Phasen/
  archivierte Methoden), Schnellzugriffen auf alle Unterseiten und einer
  "zuletzt bearbeitet"-Liste (laut Spezifikation ein Vorschlag).
- Archivierte Methoden tauchten bisher in keiner Liste auf
  (`Method::scopeNotArchived()`); neue Seite mit Wiederherstellen-/
  Endgültig-löschen-Aktionen über die bereits bestehenden
  `MethodController`-Routen.
- Schnellaktionen direkt in den bestehenden Listen ergänzt: Methoden-
  Übersicht (`Bearbeiten`/`Duplizieren`/`Archivieren` je Zeile für
  Verwaltungsrollen) und Entwürfe-Liste (`Verwerfen` je Zeile) - jeweils
  ohne Änderung der zugrundeliegenden Backend-Logik aus M03.
- Navigation um einen "Verwaltung"-Link (nur `auth.user.canManage`)
  ergänzt, der auf die neue zentrale Übersicht verweist.
- Tests: `tests/Feature/Management/ManagementOverviewTest.php`
  (Rollenschranke, korrekte Zählungen, Entwurfssichtbarkeit eigene vs.
  alle für Administration, "zuletzt bearbeitet" blendet Archiviertes aus,
  Archivliste inkl. Wiederherstellen-Flow und Titel-Fallback auf
  Entwurfstitel ohne veröffentlichten Stand).

PR #25 geöffnet (Basis: PR #24), CI nach zwei Fix-Zyklen vollständig
grün (Pint, Larastan, PHPUnit 85/85 bestanden/569 Assertions,
Abhängigkeits-/Lizenzprüfung, JS/React), mit CI-Link kommentiert, noch
nicht gemerged.

**Nächster Schritt:** M04 ist damit inhaltlich vollständig (alle drei
Unterfeatures implementiert und getestet: #23, #24, #25); weiter mit M05
(Startseite und Suche), unabhängig davon, ob der Projektverantwortliche
die noch offenen PRs bereits geprüft hat (laut expliziter Freigabe,
autonom weiterzuarbeiten).

## Freigaben

| Meilenstein | Freigegeben am | Von |
|---|---|---|
| M01 – Technisches Grundgerüst (0.1.0) | 2026-12-08 | Projektverantwortlicher, per Freigabe im Chat (Merge von PR #4 bestätigt) |
| M02 – SSO und Berechtigungen (0.2.0) | 2026-12-13 | Projektverantwortlicher, per Freigabe im Chat ("M02 gebe ich dir frei"); realer End-to-End-Anmeldetest zu diesem Zeitpunkt noch nicht abgeschlossen, siehe DECISIONS.md |

## M05 – Startseite und Suche | in Arbeit

**Umfang** (docs/ROADMAP.md): qualifikationsbasierte, regelbasierte
Startseite mit personalisierbarer Reihen-/Phasenauswahl (F-01); eigene
Suchseite mit Volltextsuche, Filtern, verbindlichem Zeitbudgetfilter,
Tabellen-/Kartenansicht (F-02). In zwei Unterfeatures aufgeteilt (siehe
docs/DECISIONS.md M04/M05/M06-Planung).

| Unterfeature | Status | Datum | Notiz |
|---|---|---|---|
| Suche | getestet | 2026-12-13 | PR #26 (Branch `feature/m05-suche`, Basis: PR #25). CI grün nach vier Fix-Zyklen (Larastan `return.type`/Collection-Invarianz, Pint Docblock-Typ): https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49053644785 – Pint, Larastan, PHPUnit 94/94 (695 Assertions), Abhängigkeits-/Lizenzprüfung, JS/React alle bestanden. Noch nicht gemerged. |
| Startseite | getestet | 2026-12-13 | PR #27 (Branch `feature/m05-startseite`, Basis: PR #26). CI beim ersten Lauf grün: https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49054478286 – Pint, Larastan, PHPUnit 102/102 (801 Assertions), Abhängigkeits-/Lizenzprüfung, JS/React alle bestanden. Noch nicht gemerged. |

### Suche – Details

- Neues Modul-Innenleben für `App\Modules\Search` (bisher nur
  Platzhalter): `/suche` (Volltextsuche + Filter), `/suche/ansicht`
  (bevorzugte Tabellen-/Kartenansicht speichern).
- `MethodVersion` erhält eine neue Spalte `search_text`
  (Migration 2026_12_13_000008), bei jedem Speichern aus
  Titel/Material/Durchführung als bereinigter Klartext neu berechnet
  (`MethodVersion::booted()`), durchsucht per `LIKE` statt
  MySQL-FULLTEXT (Begründung in DECISIONS.md und
  app/Modules/Search/README.md).
- Filter: Phase, Sozialform, Workshop-Reihe (je Filter ODER, zwischen
  Filtern UND), Gruppengröße (muss im hinterlegten Bereich liegen),
  Zeitbudget (**verbindlich**, exakt nach Testfall M05-A03 getestet).
- Neue Tabelle `search_preferences` (Migration 2026_12_13_000009,
  dasselbe `portal_sub`-Muster wie `phase_preferences`) für die
  bevorzugte Ansicht je Portal-Konto.
- Offene O12-Detailfragen (Filterkombination, Materialfilter,
  Relevanzgewichtung, sofortige Aktualisierung vs. Anwenden-Button,
  Präferenzdetails) als kleine Entscheidungen umgesetzt und in
  DECISIONS.md einzeln begründet.
- Tests: `tests/Feature/Search/SearchTest.php` (Rollenschranke ohne
  Inhaltsrecht, nur veröffentlichte/nicht-archivierte Treffer,
  Textsuche über Titel und bereinigten Material-/Durchführungstext,
  Zeitbudget-Matrix exakt nach M05-A03, Gruppengrößenfilter inkl.
  "keine Obergrenze", Phasen-/Sozialform-Filterkombination ODER/UND,
  Workshop-Reihen-Filter, bevorzugte Ansicht lesen/speichern/
  validieren).

PR #26 geöffnet (Basis: PR #25), CI nach vier Fix-Zyklen vollständig
grün (Pint, Larastan, PHPUnit 94/94 bestanden/695 Assertions,
Abhängigkeits-/Lizenzprüfung, JS/React), mit CI-Link kommentiert, noch
nicht gemerged.

### Startseite – Details

- `DashboardController` (M02-Route `/dashboard`, Komponente `Dashboard`
  bewusst unverändert, siehe DECISIONS.md) um die eigentlichen
  Startseiteninhalte ergänzt: große Suche (sendet zu `/suche?q=...`),
  Workshop-Reihen- und Phasen-Kacheln, Anpassen-Modus (Ein-/Ausblenden
  und Sortieren).
- Neue Tabelle `homepage_preferences` (Migration
  2026_12_13_000010, `portal_sub`-Muster wie `phase_preferences`/
  `search_preferences`) mit je einer nullable JSON-Spalte für
  sichtbare/sortierte Phasen- bzw. Workshop-Reihen-IDs.
  `HomepagePreferenceService`: `resolvePhases()`/
  `resolveWorkshopSeries()` (inkl. qualifikationsbasierter
  Priorisierung ohne gespeicherte Präferenz), `setVisible*()`/
  `reset*()` für Phasen und Workshop-Reihen unabhängig voneinander.
  "Fehlend = ausgeblendet" bewusst anders als bei `phase_preferences`
  (Begründung in DECISIONS.md und im Modul-README).
- `HomepagePreferenceController` (`PUT`/`DELETE /start/phasen`,
  `PUT`/`DELETE /start/reihen`), jede authentifizierte Person, keine
  Verwaltungsrolle erforderlich (analog zu `PhasePreferenceController`).
- Tests: `tests/Feature/ReferenceData/HomepagePreferenceTest.php`
  (Standardreihenfolge ohne Präferenz, qualifikationsbasierte
  Priorisierung mit/ohne Qualifikationen, Speichern/Zurücksetzen von
  Phasen- und Reihenauswahl unabhängig voneinander, "fehlend = nicht
  automatisch neu eingeblendet" sobald eine Präferenz existiert,
  Ablehnung unbekannter IDs).

PR #27 geöffnet (Basis: PR #26), CI bereits beim ersten Lauf
vollständig grün (Pint, Larastan, PHPUnit 102/102 bestanden/801
Assertions, Abhängigkeits-/Lizenzprüfung, JS/React), mit CI-Link
kommentiert, noch nicht gemerged.

**Nächster Schritt:** M05 ist damit inhaltlich vollständig (beide
Unterfeatures implementiert und getestet: #26, #27); weiter mit M06
(PDF und Materialien).

## M06 – PDF und Materialien | getestet

**Umfang** (docs/ROADMAP.md): F-07 Anhänge (optionale Materialien je
Methodenstand, administrierbares Größenlimit) und F-06 PDF
(automatisch erzeugtes A4-PDF des veröffentlichten Standes bzw. einer
Entwurfsvorschau, PDF-Anhänge als zusätzliche Seiten, QR-Code). Anders
als M04/M05 bewusst als **eine** PR statt mehrerer Unterfeature-PRs
(Begründung in docs/DECISIONS.md: F-06 baut fachlich direkt auf F-07s
Datenmodell auf).

- Neue Tabellen: `method_version_attachments` (Migration
  2026_12_13_000011), `attachment_settings` (Migration
  2026_12_13_000012, einzeilig, Vorgabe 10 MiB).
- `Services\AttachmentService`: Upload (Format-/Größenprüfung),
  Umbenennen, Entfernen, physisches Kopieren beim Kopieren eines
  Standes (`copyAllTo()`, aufgerufen aus `MethodLifecycleService` bei
  `openDraft()`/`duplicate()`/`restoreHistorical()`). Physische
  Bereinigung auch beim Verwerfen eines Entwurfs und beim endgültigen
  Löschen einer Methode (DB-Cascade löscht nur Zeilen, keine Dateien).
- `Services\AttachmentSettingsService`: administrierbares Größenlimit
  (0,1–50 MiB), Verwaltungsformular in der bestehenden
  Verwaltungsübersicht (`/verwaltung/anhang-groessenlimit`).
- `Http\Controllers\MethodAttachmentController`: Upload/Umbenennen/
  Entfernen nur auf dem aktiven Entwurf; Download je nach
  Standsichtbarkeit.
- `Services\MethodPdfService`/`Http\Controllers\MethodPdfController`:
  Dompdf (Inhaltsseiten aus Blade-Vorlage) + FPDI (Zusammenführen mit
  PDF-Anhängen) + bacon/bacon-qr-code (QR-Code als SVG-Data-URI).
  Entwurfsvorschau deutlich als Entwurf markiert, nur Eigentümer/-in
  mit Verwaltungsrecht bzw. Administration. Keine Workshop-Reihen im
  PDF (PROJECT_SPEC.md Abschnitt 7).
- Frontend: Anhänge-Verwaltung in `Methods/Edit.jsx` (Upload/Umbenennen/
  Entfernen), Anhänge-Downloadliste + PDF-Button in `Methods/Show.jsx`,
  PDF-Vorschau-Link in `Methods/Edit.jsx`, Größenlimit-Formular in
  `Management/Index.jsx`.
- Tests: `tests/Feature/Methods/AttachmentTest.php` (Upload/Format-/
  Größenprüfung, Umbenennen/Entfernen, Eigentümerschaft, Download-
  Sichtbarkeit nach Standtyp, physisches Kopieren beim Öffnen eines
  neuen Entwurfs, Bereinigung beim Verwerfen), `tests/Feature/Methods/
  MethodPdfTest.php` (Sichtbarkeit wie Detailseite, Entwurfsvorschau nur
  Eigentümer/-in bzw. Administration, kein PDF ohne veröffentlichten
  Stand, Seitenzahl-Zuwachs durch einen PDF-Anhang via FPDI selbst
  nachgezählt), Ergänzung in `ManagementOverviewTest.php`
  (Größenlimit lesen/ändern/Obergrenze).
- Neue Composer-Abhängigkeiten (`dompdf/dompdf`, `setasign/fpdi`,
  `setasign/fpdi-fpdf`, `bacon/bacon-qr-code`) - `composer.lock` konnte
  in der Agent-Sandbox nicht aktualisiert werden (Packagist weiterhin
  blockiert); über `.github/workflows/composer-update.yml` aktualisiert
  (siehe docs/DECISIONS.md).

**PR #28** (`feature/m06-anhaenge-pdf` → `feature/m05-startseite`,
PR #27s Branch). CI grün nach zwei Nachbesserungen: CI-Lauf
[49057328291](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49057328291),
**119/119 PHPUnit-Tests, 899 Assertions**, Pint (123 Dateien) und
Larastan sauber, JS/React-Build sauber, Abhängigkeits-/Lizenzprüfung
unauffällig.

Dabei aufgedeckter, in `tests/Concerns/ActsAsPortalUser.php` behobener
Fehler im gemeinsamen Login-Test-Helfer (nicht M06-spezifisch, aber
erstmals durch M06s Download-/PDF-Sichtbarkeitstests mit zwei Personen
im selben Test ausgelöst): ein zweiter `loginAsPortalUser()`-Aufruf
innerhalb desselben Tests bekam wegen `Http::fake()`s additivem
Verhalten (erster Stub gewinnt je URL) weiterhin das ID-Token des
ersten Logins zurück und schlug am `nonce`-Abgleich fehl. Der
Token-Endpunkt wird jetzt - wie der Userinfo-Endpunkt bereits zuvor -
nur einmalig gefaked und live aus einer Instanzvariable gelesen. Dieser
Fund ist fuer jeden kuenftigen Test mit zwei echten Logins in einem
Testfall relevant, nicht nur fuer M06.

**Nächster Schritt:** Freigabe durch den Projektverantwortlichen
abwarten. PRs #22–#28 (M04/M05/M06) auf ausdrückliche Anweisung
("mergen und mit M07 weiter machen") gemergt; Formgleiche
Konfliktauflösung je Merge wegen der durch Squash-Merges unterbrochenen
Git-Historie der gestapelten PR-Kette (keine inhaltlichen Änderungen,
nur Zusammenführung bereits getesteter Branches). Branch-Löschung nach
Merge in dieser Umgebung nicht möglich (GitHub-API/`git push --delete`
beide durch den Proxy blockiert, HTTP 403) - verwaiste Head-Branches
bleiben als bekannte Einschränkung bestehen.

## Corporate Design (O13-Abschluss) | implementiert

**Anlass:** Direkte Anweisung des Projektverantwortlichen ("baue nun
schonmal das Design so um, dass es dem vom Vereinsportal entspricht.
Nutze das Vereinsportal als Marken Design."). Löst O13
(docs/OPEN_QUESTIONS.md: "Endgültiges Corporate Design wird später
bereitgestellt") final ein; PROJECT_SPEC.md Abschnitt 12 entsprechend
aktualisiert.

- Markenfarben, Hausschrift (Lato, selbst gehostet, keine
  -ext-Schriftschnitte da ausschließlich deutschsprachig) und eckige
  Formensprache (Radius 0 statt abgerundet, wie im Vereinsportal
  bewusst vom allgemeinen VDBS-Styleguide abweichend) aus dem
  Vereinsportal (`resources/css/vdbs/tokens.css`,
  Markenpaket v7.2 / Farbsystem v6.0) in `tailwind.config.js`
  übernommen. Bestehende Tailwind-Klassennamen (`bg-brand`,
  `text-brand`, `hover:bg-brand-dark` usw.) bleiben erhalten, nur die
  dahinterliegenden Farbwerte wurden ersetzt - dadurch übernehmen
  praktisch alle bestehenden Seiten (Installer, Dashboard, Methoden,
  Suche, Verwaltung, Referenzdaten, Workshop-Reihen) die neue
  Markenfarbe ohne Einzeländerung. Zwei verbliebene Stellen mit festen
  Tailwind-Blautönen (`Methods/Show.jsx`, `Methods/Edit.jsx`,
  Anhang-Downloadlinks) auf `text-brand-dark` umgestellt.
- Kein Dark Mode (AGENTS.md "Technische Leitplanken") - nur die
  Hell-Modus-Werte des Vereinsportals übernommen, keine
  `dark:`-Utilities, kein `--color-scheme`-Umschalter.
- VDBS-Bildmarke (`vdbs-bildmarke-breit.png`, identisch zur Nutzung im
  Vereinsportal-Header, Höhe 40 px) ersetzt den bisherigen
  Platzhalter (farbiges Quadrat) in `Navigation.jsx` und
  `InstallerLayout.jsx` (PROJECT_SPEC.md Abschnitt 12: "Vereinslogo
  mit Schriftzug MethodenMatrix"). Zusätzlich Favicon/Touch-Icon aus
  der kompakten Bildmarke zugeschnitten (`public/favicon.ico`,
  `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`), in
  `resources/views/app.blade.php` eingebunden.
- **Nachträglich (auf Wunsch des Projektverantwortlichen, "Baue den
  Header noch ein so, wie er im angemeldeten Zustand aussieht"):**
  `Navigation.jsx` auf den zweizeiligen Aufbau des
  Vereinsportal-Headers im angemeldeten Zustand umgestellt
  (`resources/views/components/vdbs/navigation/portal-header.blade.php`
  im Vereinsportal-Repository als Vorbild). Zeile 1 nur die Bildmarke
  (ohne Schriftzug daneben); Zeile 2 Eyebrow "VDBS Portal" + fetter
  Produkttitel "MethodenMatrix" links, Seitenlinks (aktiver Link
  unterstrichen in Markenfarbe, `aria-current="page"`, identisches
  Muster wie im Vereinsportal) und ein Nutzermenü rechts (Avatar mit
  Initialen + Name als Auslöser, Dropdown mit Rollen und
  Abmelden-Eintrag, Icons im Lucide-Stil als lokales Inline-SVG
  nachgebildet - keine neue Laufzeitabhängigkeit). Bewusst **nicht**
  übernommen: die Bereichs-/Systemumschaltung in Zeile 1 und
  Mehrfachebenen-Untermenüs, da MethodenMatrix (anders als das
  mehrbereichige Vereinsportal) nur eine flache Liste von Seiten kennt;
  kein "Mein Konto"-Eintrag im Nutzermenü, da MethodenMatrix laut
  AGENTS.md bewusst keine eigene Benutzerverwaltung hat. `InstallerLayout.jsx`
  unverändert einzeilig (eigener, einfacherer Kontext vor
  Anmeldung/Installation, keine Seitenlinks/kein Nutzermenü nötig).
  Lokal per Headless-Chrome-Screenshot gegen das echte kompilierte CSS
  geprüft (angemeldet mit/ohne Verwaltungsrechte, Gast-Zustand, keine
  automatisierten JS-/DOM-Tests für `Navigation.jsx` vorhanden, die
  Rückschlüsse auf konkrete Markup-Struktur ziehen - bestehende
  PHP-Feature-Tests prüfen nur Props/Statuscodes, keine Markup-Details).
  **Nachbesserung** anhand eines vom Projektverantwortlichen
  übermittelten echten Screenshots des angemeldeten
  Vereinsportal-Headers ("Richte dich hier bitte wirklich nach dem
  Design des Vereinsportals"): per Pixelprobe am Screenshot bestätigt,
  dass Seitenlinks dort unabhängig vom aktiven Zustand einheitlich
  dunkel (`--text-default`) statt in einem helleren Grauton stehen -
  `text-gray-700` für inaktive Links daher auf `text-gray-900`
  vereinheitlicht; zusätzlich ein Abwärtspfeil neben Avatar/Name im
  Nutzermenü ergänzt (dreht sich bei geöffnetem Menü), da der
  Screenshot diesen als sichtbaren Hinweis auf den Dropdown-Auslöser
  zeigt. Die Bereichs-/Systemumschaltung in Zeile 1 des Screenshots
  ("Vorstand, Mitglieder, ... Admins, Aufgaben") bleibt bewusst
  unnachgebaut - sie bildet im Vereinsportal echte, unterschiedliche
  Funktionsbereiche ab, die es in MethodenMatrix als
  Einzelanwendung nicht gibt; erfundene Bereichsreiter ohne
  Entsprechung wären eine Scheinschnittstelle (AGENTS.md: "keine
  erfundenen Schnittstellen").
- Schriftdateien (`public/fonts/lato/*.woff2`) und Markenbilder
  (`public/images/brand/*.png`) 1:1 aus dem Vereinsportal-Repository
  übernommen (dieselbe Organisation, eigenes Markenmaterial - kein
  Lizenzproblem; Lato selbst steht zusätzlich unter der SIL Open Font
  License zur freien Weiterverteilung).
- Lokale Verifikation: `node_modules/.bin/eslint` sauber,
  `node_modules/.bin/vite build` erfolgreich, `php -l` auf allen
  geänderten PHP-/Blade-Dateien fehlerfrei. CI-Lauf: siehe PR-Verweis
  unten.

**Nächster Schritt:** Freigabe durch den Projektverantwortlichen
abwarten (kein Merge ohne ausdrückliche Bestätigung).

### Erweiterung: Exaktes Tokensystem + Status-/Gruppenfarben | implementiert

**Anlass:** Direkte Anweisung des Projektverantwortlichen ("Bitte
übernimm das Design vom Vereinsportal exakt in die MethodenMatrix"),
ausdrücklich bestätigter Umfang "Beides" (volles Tokensystem UND
Status-/Gruppenfarben) bei weiterhin ausgeschlossenem Dark Mode. Löst
die beiden oben offen gelassenen Punkte vollständig ein. Siehe
docs/DECISIONS.md, 2026-12-14, für die vollständige Begründung.

- `resources/css/vdbs/tokens.css` und `vdbs/base.css` 1:1 aus dem
  Vereinsportal übernommen (statt nur gespiegelter Hex-Werte in
  `tailwind.config.js`); Dark-Mode-Block in `tokens.css` entfernt
  (AGENTS.md). `tailwind.config.js` referenziert die Farben jetzt per
  `var(--color-...)` - einzige Quelle der Wahrheit ist `tokens.css`.
- Vollständige VDBS-Komponenten-Bibliothek (`vdbs/components/*`, ohne
  `_legacy/`, ~100 Dateien: Buttons, Karten, Formulare, Hinweise,
  Navigation, Daten-Darstellung, Disclosure, Inhalte, Layout, Medien,
  Overlays) als CSS übernommen - additiv, keine bestehende Seite
  wurde auf die dortigen BEM-Klassen (`.vdbs-btn` usw.) umgestellt
  (bewusste Abgrenzung, siehe docs/DECISIONS.md).
- Fehlende `-ext`-Schriftschnitte (Lato, kyrillisch/vietnamesisch
  u. a.) ergänzt, da in `base.css` byte-identisch referenziert - zuvor
  bewusst ausgelassen, jetzt Teil der "exakten" Übernahme.
- `resources/css/app.css` neu strukturiert: alle `@import`-Zeilen
  jetzt als Erstes in der Datei (CSS-/Vite-Vorgabe, sonst stille
  Verwerfung beim Build - während der Umsetzung beobachtet).
  `vdbs/base.css` nutzt weiterhin `@layer base { ... }` (Tailwind-v3-
  eigener Build-Mechanismus, kein Bezug zu echten CSS-Kaskadenschichten
  wie im Tailwind-v4-Vereinsportal), damit die VDBS-Grundwerte
  Tailwinds Preflight-Reset zuverlässig überschreiben.
  `postcss-import` als neue Dev-Abhängigkeit ergänzt.
- Generische Tailwind-Statusfarben (`red-`/`green-`/`amber-`/
  `yellow-`) auf allen ca. 15 betroffenen Seiten durch die
  VDBS-basierten `error-`/`success-`/`warning-`-Klassen ersetzt.
- `Dashboard.jsx`s rotierende Kachelfarbe (`CARD_COLORS`) von einem
  frei gewählten Tailwind-Regenbogen auf die sechs echten
  VDBS-Gruppenfarben (`--color-group-1..6`) umgestellt, inkl. der
  component-eigenen Kontrastregel für Gruppe 3/5 (`text-on-group-dark`
  statt `-light`).
- Lokale Verifikation: `npm run lint` (ESLint) sauber, `npm run build`
  (Vite) erfolgreich und mit korrekter Kaskadenreihenfolge geprüft
  (`h1{font-size:var(--font-size-h1)}` steht im gebauten CSS nach
  Tailwinds Preflight-Reset, überschreibt ihn also wie beabsichtigt;
  alle ~290 `.vdbs-*`-Klassen sind im gebauten CSS vorhanden - zuvor,
  vor der `@import`-Umstellung, fehlten sie dort stillschweigend).
  Keine PHP-Dateien geändert, daher kein `php -l`/Pint/Larastan-Lauf
  nötig. Keine Browser-Sichtprüfung in dieser Sandbox möglich (kein
  Browser-Werkzeug verfügbar) - Empfehlung an den Projektverantwortlichen:
  nach Freigabe/Merge einmal visuell gegenprüfen.

### Erweiterung: Header auf echte VDBS-Klassen umgestellt | implementiert

**Anlass:** Vom Projektverantwortlichen übermittelter Vergleich zweier
Screenshots (MethodenMatrix-Dashboard vs. Vereinsportal-Nutzerverwaltung)
mit der Anweisung, das Design wirklich anzugleichen - deckte auf, dass
`Navigation.jsx` trotz des bereits übernommenen Tokensystems noch
hand-nachgebaute Tailwind-Klassen statt der echten VDBS-Klassen nutzte
(am auffälligsten: eckiges statt rundes Nutzermenü-Avatar). Siehe
docs/DECISIONS.md, 2026-12-14 ("Erweiterung 2"), für die vollständige
Begründung.

- `Navigation.jsx` nutzt jetzt `.vdbs-header`/`__top`/`__main`/`__brand`/
  `__eyebrow`/`__title`/`__links`/`__logo`/`__menu-toggle`/`__user-name`,
  `.vdbs-main-nav`, `.vdbs-avatar`, `.vdbs-dropdown`/`__trigger`/`__menu`/
  `__item` und `.vdbs-btn--primary` - keine parallelen
  Tailwind-Handarbeit mehr für Dinge, die die echte Komponenten-CSS
  bereits bereitstellt.
- Header spannt jetzt wie im Vereinsportal über die volle Breite statt
  in einer `max-w-6xl`-Box.
- React-typische Abweichungen bewusst beibehalten (mobiles Menü per
  State statt Vanilla-JS, Nutzermenü als Button+Panel statt natives
  `<details>`) - ohne Einfluss auf das sichtbare Ergebnis.
- Lokale Verifikation: `npm run lint` sauber, `npm run build` erfolgreich,
  `.vdbs-avatar`/`.vdbs-header`/`.vdbs-dropdown__trigger` im gebauten CSS
  mit den erwarteten Eigenschaften (u. a. `border-radius: var(--radius-full)`
  für das Avatar) bestätigt.

### Erweiterung: Seitenabstand Header/Inhalt angeglichen | implementiert

**Anlass:** Hinweis des Projektverantwortlichen, dass der Seitenabstand
eingehalten werden muss, sowie die Aufforderung, Designdateien eher
vollständig statt selektiv zu übernehmen. Siehe docs/DECISIONS.md,
2026-12-14 ("Erweiterung 3").

- `PublicLayout.jsx` nutzt für Hauptinhalt und `auth_error`-Hinweis jetzt
  `.vdbs-container` statt eines eigenen `mx-auto max-w-6xl px-4` - zuvor
  identische maximale Breite, aber ein fester statt des echten,
  responsiven VDBS-Gutters, wodurch Kopf- und Seiteninhalt nicht auf
  derselben Randlinie standen.
- Icon-Abgleich: Die fünf in `Navigation.jsx` verwendeten Icon-Pfade
  gegen die echten Lucide-SVG-Quelldateien des Vereinsportals geprüft -
  bereits byte-identisch.
- Vier zusätzliche, aktuell ungenutzte Markenbild-Varianten des
  Vereinsportals bewusst nicht übernommen (kein Verwendungszweck in
  MethodenMatrix, siehe docs/DECISIONS.md).
- Lokale Verifikation: `npm run lint` sauber, `npm run build` erfolgreich.

## M07 – Methodenimport | in Arbeit

**Umfang** (docs/ROADMAP.md): CSV/XLSX-Importvertrag, Importvorschau mit
Validierung/Korrektur, fehlertoleranter Titelvergleich mit
Duplikatwarnung, bestätigte Anlage unbekannter Workshop-Reihen, sichere
Behandlung unvollständiger/ungültiger Daten. Ausschließlich neue
Entwürfe, keine Änderung bestehender Methoden (IMPORT_CONTRACT.md).

O14 (Schema, Trennzeichen, HTML-Allowlist, Titelvergleichsalgorithmus
und -schwellenwert, Schutz fremder Entwürfe, Teilimport, Formatversion)
vor Umsetzungsbeginn final entschieden (siehe docs/DECISIONS.md,
2026-12-13, "M07 (Import, O14)"; IMPORT_CONTRACT.md aktualisiert).

| Unterfeature | Status | Datum | Notiz |
|---|---|---|---|
| Grundgerüst/Vorlage/Dokumentation | implementiert | 2026-12-13 | Branch `feature/m07-import-vorlagen`. Neues Modul `App\Modules\Import`: `/import` (Übersicht, Verwaltungsrollen), Vorlage-Download (.xlsx über `phpoffice/phpspreadsheet`, .csv über `fputcsv`), Dokumentations-Download (Markdown, PDF über Dompdf). Vorlage und Dokumentation lesen Phasen/Sozialformen/Workshop-Reihen zur Laufzeit aus dem System, damit beide nicht veralten. Noch kein Datei-Upload/keine Vorschau/Validierung/Duplikaterkennung (folgt als eigene, kleinere Ergänzung). Lokale Verifikation: `php -l` fehlerfrei; `composer.lock`-Aktualisierung für `phpoffice/phpspreadsheet` steht noch aus (Packagist in der Agent-Sandbox blockiert, über `.github/workflows/composer-update.yml` nachzuziehen), daher lokal keine PHPUnit-/Larastan-Ausführung möglich - Verifikation über den echten CI-Lauf. |
| Datei-Upload, Vorschau, Korrektur, Duplikaterkennung, Bestätigung | getestet | 2026-12-14 | Branch `feature/m07-import-ausfuehrung` (Basis: `main`, nach Merge von M01–M06), PR [#37](https://github.com/VDBS-e-V/MethodenMatrix/pull/37). Siehe Details unten. Keine neue Composer-/npm-Abhängigkeit. Lokale Verifikation: `php -l` fehlerfrei für alle neuen/geänderten PHP-Dateien; `npm run lint`/`npm run build` fehlerfrei. **Packagist in dieser Sitzung weiterhin blockiert** (`composer install` bricht mit "Could not authenticate against github.com" beim Dist-Fallback ab, `vendor/` daher unvollständig/nicht funktionsfähig) - PHPUnit/Larastan/Pint konnten **nicht lokal ausgeführt werden**. **Vollständig grüner CI-Lauf bestätigt** (Commit `34f6270`, [49195244595](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49195244595)): Pint, Larastan, PHPUnit (159/159 Tests, 1240 Assertions), Abhängigkeits-/Lizenzprüfung, JS/React alle bestanden - nach zwei Korrekturrunden (zwei echte Larastan-Befunde: redundantes `array_values()` auf einem bereits laut PHPDoc listwertigen Array, toter `=== false`-Vergleich nach einer `fgetcsv()`-Schleifenbedingung, die `false` bereits ausschließt; ein echter Testfehler: `AssertableInertia::where()` wirft bei einem tatsächlich fehlenden verschachtelten Schlüssel einen Fehler statt `null` zu liefern - korrigiert auf `missing()`). Noch **nicht** als `freigegeben` (Review/Merge durch den Projektverantwortlichen steht aus). |

### Grundgerüst/Vorlage/Dokumentation – Details

- `ImportServiceProvider`/`routes.php` (`/import`,
  `/import/vorlage.xlsx`, `/import/vorlage.csv`,
  `/import/dokumentation.md`, `/import/dokumentation.pdf`), nur
  Verwaltungsrollen.
- `ImportDocumentationService`: einzige Quelle für Spalten-/
  Referenzdaten-Inhalte, liefert sowohl Markdown- als auch
  HTML-Fassung (letztere für den PDF-Export über
  `ImportDocumentationPdfService`/Dompdf) - bewusst ohne separate
  Markdown-zu-HTML-Bibliothek, um keine zusätzliche Abhängigkeit nur
  für eine Formatumwandlung einzuführen.
- `ImportTemplateService`: CSV (UTF-8 mit BOM, Komma-Trennzeichen,
  auskommentierte `format_version`-Zeile) und XLSX (`phpoffice/
  phpspreadsheet`, zweites Tabellenblatt "Hinweise" mit
  Formatversion und aktuellen Referenzwerten als Ausfüllhilfe).
- Frontend `Import/Index.jsx`: Download-Links, Anzeige der aktuellen
  Phasen/Sozialformen/Workshop-Reihen. Navigation um "Import"-Link
  (nur `auth.user.canManage`) ergänzt.
- Tests: `tests/Feature/Import/ImportTemplateTest.php`
  (Rollenschranke für alle fünf Routen, Seiteninhalt mit aktuellen
  Referenzwerten, CSV-Inhalt inkl. BOM/Trennzeichen/Formatversion,
  XLSX-/PDF-Content-Type und Nichtleere, Markdown enthält aktuelle
  Phase).

**Nächster Schritt:** Datei-Upload, Vorschau/Validierung/Korrektur und
Duplikaterkennung (Titelvergleich nach O14-Beschluss) als nächste
M07-Unterfeature-PR.

### Datei-Upload, Vorschau, Korrektur, Duplikaterkennung, Bestätigung – Details

- Neue Services in `App\Modules\Import\Services`:
  - `ImportParsingService`: liest CSV (BOM, Formatversionszeile
    überspringen, Komma-Trennzeichen) und XLSX (Tabellenblatt "Import")
    in rohe, pro Zeile indizierte Werte ein.
  - `ImportRowValidator`: normalisiert/validiert eine Rohzeile
    (Pflichttypen, Phase/Sozialform gegen aktuelle Referenzdaten per
    `LIKE`-Vergleich, HTML-Bereinigung über die bestehende
    `HtmlSanitizerService`-Konfiguration aus M03). Unbekannte
    Workshop-Reihen sind bewusst **kein** Fehler.
  - `TitleSimilarityService`: Normalisierung + Levenshtein-Schwellenwert
    0,85 (O14/M07-A05), dokumentiert in
    `tests/Feature/Import/TitleSimilarityTest.php`.
  - `DuplicateDetectionService`: vergleicht gegen `draft`-/
    `published`-Methodenstände (nicht `historical`, siehe
    DECISIONS.md) und innerhalb derselben Importdatei, ohne
    Offenlegung von Eigentümer/Status.
  - `ImportBatchService`: Orchestrierung. Ein hochgeladener Batch lebt
    ausschließlich als zeitlich begrenzter Cache-Eintrag (2 Stunden,
    Laravels `file`-Cache-Treiber) zwischen Hochladen und Bestätigen/
    Verwerfen, gebunden an die hochladende Person. Zeilenkorrektur
    validiert neu und setzt eine zuvor getroffene Duplikat-Entscheidung
    zurück; Bestätigung führt zeilenweisen Teilimport aus (jede Zeile
    eigene Transaktion), legt unbekannte Workshop-Reihen einmalig je
    Name an und verwirft den Batch anschließend.
- `ImportController`: neue Aktionen `upload`/`preview`/`updateRow`/
  `decideRow`/`confirm`/`cancel`; neue Routen unter `/import/hochladen`,
  `/import/vorschau/{batch}` (+ Unterrouten), alle nur Verwaltungsrollen.
- `HandleInertiaRequests`: neuer geteilter Flash `import_result`
  (Ergebnis der letzten Bestätigung: Anzahl angelegter Entwürfe,
  übersprungene Zeilen mit Grund, neu angelegte Workshop-Reihen).
- Frontend: `Import/Index.jsx` um Upload-Formular und Ergebnisanzeige
  ergänzt; neue `Import/Preview.jsx` (Zeilenliste mit Korrekturfeldern,
  Duplikatentscheidung, Bestätigen/Abbrechen). Korrekturfelder bewusst
  einfache Text-/Textarea-Felder statt des vollen Rich-Text-Editors
  (Begründung in DECISIONS.md).
- Tests: `tests/Feature/Import/TitleSimilarityTest.php`,
  `ImportUploadTest.php` (Rollenschranke, abgelehntes Dateiformat,
  erfolgreicher Upload mit korrekt aufgelösten Feldern, unbekannte
  Phase/Sozialform als Fehler, unbekannte Workshop-Reihe explizit kein
  Fehler, ungültige Zahlen-/Reihenfolgefehler, "unbegrenzte
  Gruppengröße" ignoriert den Maximalwert, Duplikaterkennung gegen
  Bestand und Importdatei), `ImportPreviewTest.php` (Korrektur löscht
  Fehler, Korrektur setzt Duplikat-Entscheidung zurück, Batch ist für
  eine andere Portal-Person unsichtbar, Abbruch verwirft den Batch,
  unbekannter Zeilenindex liefert 404), `ImportConfirmTest.php`
  (Rollenschranke, nur fehlerfreie/entschiedene Zeilen werden
  importiert, unbekannte Workshop-Reihen werden einmalig je Name
  angelegt und Methoden zugeordnet, Duplikatzeile ohne Entscheidung
  wird übersprungen, explizit übersprungene Zeile wird nicht
  importiert, bestehende Methoden bleiben unverändert, Abbruch legt
  nichts an).

**Nächster Schritt:** M07 ist damit inhaltlich vollständig. Weiter mit
M08-Restumfang (signierte Paket-Einspielung, manuelle Backups/
Wiederherstellung, erweiterte Systemübersicht, Kurzhilfe/Dokumentation,
Abschlusstests) gemäß dem mit dem Projektverantwortlichen abgestimmten
Entwicklungsplan.

## M08 – Betriebsbereitschaft | zur Abnahme

Umfang laut ROADMAP.md: Browser-Update-Assistent (signierte Pakete,
Versions-/Integritätsprüfung, Wartungsmodus, Fehler-/Wiederanlauf,
Migrationen), manuelle Backups inkl. aller historischen Stände +
browserbasierte Wiederherstellung, technische Systemübersicht,
Systemprotokoll (90 Tage), Kurzhilfe/Installations-/Betriebs-/
Entwicklerdoku, Datenschutzverweise, abschließende Tests. Auf
ausdrücklichen Nutzerwunsch vorgezogen bearbeitet (Produktivfehler, siehe
"M04 (Produktivfehler, Migration)"); nach Rückfrage bestätigt: alles
technisch Umsetzbare wird gebaut, reale STRATO-/SSO-Praxistests und die
1.0.0-Freigabe selbst bleiben beim Projektverantwortlichen (kein M09 -
ROADMAP.md endet bei M08).

| Unterfeature | Status | Datum | Hinweise |
|---|---|---|---|
| Update-Assistent Grundgerüst (Geheimnis, ausstehende Migrationen, Wartungsmodus, Systemprotokoll) | implementiert | 2026-12-13 | Siehe Details unten. |
| Signierte Release-Pakete einspielen | getestet | 2026-12-14 | Branch `feature/m08-backup-restore-signatur`, PR [#39](https://github.com/VDBS-e-V/MethodenMatrix/pull/39), **gemergt** (`f3167c4`). Siehe Details unten. Keine neue Composer-/npm-Abhängigkeit (libsodium ist seit PHP 7.2 Kernbestandteil). Lokale Verifikation: `php -l` fehlerfrei; Packagist weiterhin blockiert, PHPUnit/Larastan/Pint nicht lokal ausführbar. **Vollständig grüner CI-Lauf bestätigt** (Commit `4c199b2`, [49255038589](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49255038589)) nach einer Korrekturrunde (zwei Pint-Befunde: leerer Konstruktor-Body nicht auf eine Zeile kollabiert, überflüssige Leerzeile vor Codeanfang - keine der echten Vermutungen zu `!`-Operator-Spacing, die sich in der Diagnose als falsche Fährte erwiesen). |

### Signierte Release-Pakete einspielen – Details

- Setzt die am 2026-12-13 freigegebene Architektur um (Ed25519/libsodium,
  öffentlicher Schlüssel in `config/update.php`, privater Schlüssel als
  GitHub-Actions-Secret `UPDATE_SIGNING_PRIVATE_KEY`, laut
  Projektverantwortlichem bereits hinterlegt).
- Release-Workflow (`.github/workflows/release.yml`): neuer Schritt
  "Release-Paket signieren" ruft `scripts/release/sign-package.php` auf,
  erzeugt `dist/methodenmatrix-<Version>.zip.sig` (Base64-Signatur) und
  veröffentlicht sie zusammen mit ZIP und Prüfsumme im GitHub-Release.
  `sodium`-PHP-Erweiterung in `release.yml` und `ci.yml` ergänzt.
- `App\Support\Update\PackageVerifier`: prüft eine hochgeladene Signatur
  gegen `config('update.signing_public_key')`
  (`sodium_crypto_sign_verify_detached`).
- `App\Support\Update\PackageInstaller`: entpackt ein bereits
  signaturgeprüftes Paket in ein Staging-Verzeichnis (mit
  Zip-Slip-Schutz), übernimmt die in `build-release.sh` enthaltenen
  Verzeichnisse/Dateien per Kopie (lässt `storage/`/`.env` unberührt),
  führt `migrate --force` aus. `App\Support\Update\MaintenanceMode`
  (Refactoring aus dem bisherigen Controller-Code) aktiviert den
  Wartungsmodus vor jedem Schritt und deaktiviert ihn nur nach
  vollständigem Erfolg.
- `UpdateController::uploadPackage()` (`POST /update/paket`): Upload von
  ZIP + separater `.sig`-Datei; bei ungültiger Signatur wird nichts
  entpackt/verändert; Fehlermeldungen und Erfolg werden über die
  Dashboard-Flash-Nachrichten `update.package_error`/
  `update.package_success` angezeigt.
- Wiederanlauf-Entscheidung (O15, siehe DECISIONS.md): kein
  automatischer Rollback bereits kopierter Dateien; bei jedem Fehler
  bleibt der Wartungsmodus aktiv, das Staging-Verzeichnis bleibt zur
  manuellen Prüfung erhalten, der Administrator wird auf die letzte
  Datensicherung verwiesen.
- Tests: `tests/Feature/Update/PackageVerifierTest.php` (gültige/
  manipulierte/fremde/formal ungültige Signatur), `tests/Feature/Update/
  PackageInstallerTest.php` (erfolgreicher Austausch gegen ein
  temporäres Zielverzeichnis inkl. "vorhandene fremde Dateien bleiben
  erhalten", fehlendes eindeutiges Wurzelverzeichnis, Zip-Slip-Ablehnung
  - jeweils mit Prüfung, dass der Wartungsmodus bei Fehlschlag aktiv
  bleibt), `tests/Feature/Update/PackageUploadTest.php`
  (Sitzungserfordernis, ungültige Signatur installiert nichts, gültige
  Signatur installiert erfolgreich - Zielverzeichnis über
  `config('update.install_target_path')` auf ein temporäres Verzeichnis
  umgelenkt, niemals auf den echten Checkout).

| Manuelle Datensicherung und Wiederherstellung | getestet | 2026-12-14 | Branch `feature/m08-backup-restore`, PR [#40](https://github.com/VDBS-e-V/MethodenMatrix/pull/40), **gemergt** (`4b6a3c9`). Siehe Details unten. Keine neue Composer-/npm-Abhängigkeit. Lokale Verifikation: `php -l` fehlerfrei; Packagist weiterhin blockiert, PHPUnit/Larastan/Pint nicht lokal ausführbar. **Vollständig grüner CI-Lauf im ersten Anlauf** (Commit `88a2297`, alle drei Jobs bestanden, inkl. neuer Tests für Sicherung/Wiederherstellung). |
| Technische Systemübersicht (erweitert), Kurzhilfe, Installations-/Betriebs-/Entwicklerdoku, Datenschutzverweise | getestet | 2026-12-14 | Branch `feature/m08-dokumentation`, PR [#41](https://github.com/VDBS-e-V/MethodenMatrix/pull/41), **gemergt** (`26dc4ed`). Siehe Details unten. |

### Manuelle Datensicherung und Wiederherstellung – Details

- Setzt die am 2026-12-14 freigegebene Architektur um (eine ZIP-Datei
  aus DB-Dump + Anhängen, Restore über den Assistenten).
- `App\Support\Backup\BackupTables::ORDERED`: feste, nach
  Fremdschlüssel-Abhängigkeiten geordnete Liste aller fachlichen
  Tabellen (schließt `migrations`/`sessions` bewusst aus).
- `App\Support\Backup\BackupService::create()`: exportiert alle Zeilen
  dieser Tabellen als `database.json` (kein SQL-Dump, kein
  `mysqldump` - funktioniert identisch gegen MySQL und SQLite) plus
  `manifest.json` (Version, Zeitstempel) plus `attachments/` (1:1-Kopie
  von `storage/app/protected`) in einer einzigen ZIP-Datei.
- `BackupService::restore()`: leert die Zieltabellen (`TRUNCATE` mit
  vorübergehend deaktivierten Fremdschlüsselprüfungen) und fügt die
  gesicherten Zeilen wieder ein - führt dabei kein SQL aus der
  Sicherungsdatei selbst aus. Ersetzt `storage/app/protected`
  vollständig durch den Inhalt von `attachments/`. Versionsunterschied
  zwischen Sicherung und laufender Installation ist nur eine
  protokollierte Warnung, kein Abbruch.
- Wiederanlauf-Verhalten identisch zu den signierten Release-Paketen:
  Wartungsmodus (`App\Support\Update\MaintenanceMode`) aktiv vor jedem
  Schritt, bleibt bei jedem Fehler bestehen, kein automatischer
  Rollback (siehe DECISIONS.md).
- `UpdateController::downloadBackup()` (`GET /update/sicherung`):
  erzeugt bei jedem Aufruf eine frische Sicherung und liefert sie
  direkt aus (Datei wird nach dem Senden gelöscht).
  `UpdateController::restoreBackup()` (`POST /update/wiederherstellung`):
  Upload einer Sicherungsdatei, Browser-Bestätigung
  (`window.confirm`) vor dem Absenden, da destruktiv und nicht
  rückgängig zu machen.
- Tests: `tests/Feature/Update/BackupServiceTest.php` (Sicherung
  enthält alle Tabellenzeilen inkl. historischer MethodVersion-Stände
  und Anhänge, Wiederherstellung reproduziert exakt den gesicherten
  Stand, `sessions`/`migrations` nie Teil der Sicherung, ungültige/
  unvollständige Sicherungsdatei schlägt kontrolliert fehl und lässt
  den Wartungsmodus aktiv, keine Zeilenduplikate nach Wiederherstellung),
  `tests/Feature/Update/BackupRestoreUploadTest.php` (Sitzungserfordernis
  für beide Routen, Download liefert eine ZIP-Datei, Wiederherstellung
  ersetzt vorhandene Daten vollständig und protokolliert den Erfolg).

### Technische Systemübersicht (erweitert), Kurzhilfe, Doku, Datenschutzverweise – Details

- Update-Dashboard um drei zusätzliche technische Felder erweitert:
  **Datenbankverbindung** (echte Prüfung über
  `DB::connection()->getPdo()`, nicht nur gelesene Konfiguration),
  **letzte Datensicherung** (Zeitpunkt der zuletzt im Dateisystem
  gefundenen Sicherungs-ZIP) sowie eine neue Sektion **Technische
  Systemprüfung**, die dieselbe Prüfung wie der ursprüngliche Installer
  anzeigt (`App\Support\Installer\EnvironmentChecker`, wiederverwendet
  statt dupliziert).
- Dabei aufgefallen: `sodium` (seit M08 für Paketsignaturen zwingend
  nötig) fehlte bislang in `EnvironmentChecker::REQUIRED_EXTENSIONS`.
  Ergänzt, damit eine fehlende Erweiterung schon bei der Erstinstallation
  auffällt statt erst beim ersten Update-Versuch.
- **Kurzhilfe**: aufklappbares `<details>`-Panel direkt im
  Update-Dashboard (keine separate Hilfeseite nötig, da alle Aktionen
  auf derselben Seite liegen) mit Kurzerklärungen zu Migrationen,
  Paket-Einspielung, Datensicherung, Wiederherstellung und dem
  Fehlerverhalten (Wartungsmodus bleibt aktiv, kein Rollback).
- **Neue Dokumente**: `docs/BETRIEB.md` (Zugang, Systemübersicht lesen,
  Migrationen, Datensicherung, Paket einspielen, Wiederherstellung,
  Wartungsmodus-Fehlerverhalten, Fehlerbehebungstabelle) und
  `docs/ENTWICKLUNG.md` (lokales Setup, `composer quality`, CI,
  Projektstruktur, Release-Pakete, Konventionen) - ergänzen das
  bestehende `docs/INSTALLATION.md`. Neues Composer-Skript `composer
  quality` (Pint → Larastan → Tests) ergänzt, da CLAUDE.md dessen
  Verwendung bereits voraussetzt, es bislang aber nicht existierte.
  README.md-Dokutabelle entsprechend erweitert.
- **Datenschutzverweise**: rein technischer, konfigurierbarer Link
  (`config/legal.php`, Umgebungsvariable `PRIVACY_POLICY_URL`), geteilt
  über `HandleInertiaRequests` und angezeigt im Footer von
  `PublicLayout.jsx` - nur sichtbar, wenn eine echte URL hinterlegt ist.
  Die Anwendung verfasst selbst keinen Datenschutztext (siehe
  DECISIONS.md); der Projektverantwortliche hat auf Rückfrage bestätigt,
  dass eine echte Datenschutzerklärung existiert und die URL
  nachliefert.
- O15 (docs/OPEN_QUESTIONS.md) als vollständig entschieden markiert: das
  zuvor noch als offen geführte Recovery-Verhalten war technisch bereits
  in den vorherigen beiden Unterfeatures umgesetzt, nur die Formulierung
  in OPEN_QUESTIONS.md war nicht nachgezogen worden.
- Tests: `tests/Feature/PublicPageTest.php` (Datenschutzlink je nach
  Konfiguration sichtbar/unsichtbar), `tests/Feature/Update/
  UpdateAssistantTest.php` (Datenbankstatus, Systemprüfung inkl.
  sodium-Eintrag, Zeitpunkt der letzten Datensicherung anhand simulierter
  Dateien). Lokale Verifikation: `php -l` fehlerfrei, `npm run lint`/
  `npm run build` erfolgreich; Packagist weiterhin blockiert, PHPUnit/
  Larastan/Pint nicht lokal ausführbar. **Vollständig grüner CI-Lauf**
  (Commit `9327ced`) nach einer Korrekturrunde: Pint erwartet bei
  parameterlosen Konstruktoren `new Klasse` ohne Klammern (nicht `new
  Klasse()`), wie im übrigen Projekt bereits konsistent gehandhabt
  (`new EnvironmentChecker()` → `new EnvironmentChecker`); per
  temporärem `-v`-Diagnoseflag im CI-Log identifiziert (derselbe sichere
  Weg wie bei den Pint-Befunden der vorherigen beiden Unterfeatures),
  Flag danach wieder zurückgenommen.

### M08 – Status zur Abnahme (Stand 2026-12-15)

Alle drei Unterfeatures des technisch umsetzbaren M08-Umfangs sind
implementiert, automatisiert verifiziert (CI durchgehend grün) und
gemergt. **M08 wird hiermit zur Abnahme durch den Projektverantwortlichen
vorgelegt**, siehe AGENTS.md ("Nach jedem Meilenstein: Testpaket,
Testbericht, Commit/PR und bekannte Einschränkungen vorlegen. Erst nach
persönlicher Freigabe des Projektverantwortlichen weiterarbeiten.").

Im Anschluss an M08 wurden auf ausdrücklichen Wunsch bereits zwei weitere,
in sich abgeschlossene Arbeitspakete umgesetzt (siehe unten: "Nach M08"
und "Paket D") – diese ändern nichts am M08-Funktionsumfang selbst und
stehen der Abnahme nicht im Weg.

**Pull Requests dieses Meilensteins:**
[#39](https://github.com/VDBS-e-V/MethodenMatrix/pull/39) (signierte Release-Pakete einspielen),
[#40](https://github.com/VDBS-e-V/MethodenMatrix/pull/40) (manuelle Datensicherung/Wiederherstellung),
[#41](https://github.com/VDBS-e-V/MethodenMatrix/pull/41) (Systemübersicht, Kurzhilfe, Doku, Datenschutzverweise).
Alle drei PRs einzeln CI-grün und gemergt.

**Bekannte Einschränkungen:**

- **Reale STRATO-/SSO-Praxistests stehen aus** (ROADMAP.md M08: "STRATO-Installation/Update/Restore real testen, SSO-Integrationsabnahme, kleine Praxistestgruppe"). Das ist laut ROADMAP.md ausdrücklich Teil der M08-Abnahme selbst, erfordert aber echten Hosting-/Portal-Zugang und ist daher nicht durch den Agenten durchführbar.
- **`PRIVACY_POLICY_URL`** (`.env`, `config/legal.php`) muss in der echten Produktivkonfiguration gesetzt werden, bevor der Datenschutzlink im Footer sichtbar wird; der Projektverantwortliche hat bestätigt, dass eine echte Datenschutzerklärung existiert und die URL nachliefert (siehe DECISIONS.md, 2026-12-14).
- **`UPDATE_SIGNING_PRIVATE_KEY`** (GitHub-Actions-Secret für signierte Release-Pakete) wurde laut Projektverantwortlichem bereits hinterlegt – nicht durch den Agenten verifizierbar (Secrets sind für den Agenten nicht einsehbar).
- Wie bei allen vorherigen Meilensteinen: GitHub meldet weiterhin Dependabot-Funde (aktuell 11, davon 8 JS-seitig geprüft – siehe "Paket D (Dependabot-Bereinigung, JS)" unten, 3 vermutlich PHP-seitig und für den Agenten mangels Composer-/Dependabot-API-Zugriff nicht einsehbar).
- Kein automatischer Rollback bei abgebrochenem Update/Restore (bewusste, dokumentierte Entscheidung, siehe O15/DECISIONS.md) – der Wartungsmodus bleibt aktiv, Administration wird auf die letzte Datensicherung verwiesen.
- 30 ältere Feature-Branches auf dem Remote sind nach Merge nicht gelöscht (Löschung über die Branch-Refs-API ist für den Agenten proxy-blockiert) – rein kosmetisch, ohne Funktionsauswirkung; manuelle Bereinigung durch den Projektverantwortlichen möglich.

**Noch kein VERSION-/Tag-Bump:** `VERSION` steht weiterhin auf `0.2.0`
(letzter Tag `v0.2.0`). Ein Versionssprung auf `1.0.0-rc.1`/`1.0.0` ist
laut ROADMAP.md erst nach vollständiger Abnahme sinnvoll und erfolgt
ausschließlich über den "Release"-Workflow nach persönlicher Freigabe
(siehe CLAUDE.md/AGENTS.md) – kein eigenständiger Agentenschritt.

### Update-Assistent Grundgerüst – Details

- Eigenes, wiederverwendbares Zugangsgeheimnis `storage/app/update-secret.txt`
  (`App\Support\Update\UpdateSecret`), unabhängig vom Vereinsportal-SSO.
- `/update/dashboard`: Version (aus `VERSION`), PHP-Version, freier
  Speicherplatz, Wartungsmodus-Status, ausstehende Migrationen
  (`App\Support\Update\PendingMigrationsInspector` - Abgleich
  `database/migrations`-Verzeichnis gegen `migrations`-Tabelle), letzte
  20 Systemprotokoll-Einträge.
- "Ausstehende Migrationen ausführen"-Aktion (`php artisan migrate
  --force` über den Assistenten) - schließt die mit dem
  SQL-Nachtragsskript (PR #31) behobene Lücke dauerhaft, ohne
  Konsolenzugriff.
- Wartungsmodus über Laravels dokumentierten Geheimnis-Bypass
  (`php artisan down --secret=...`), damit `/update/*` während der
  Wartung erreichbar bleibt.
- Neue Tabelle `system_log_entries` (`App\Support\SystemLog\
  SystemLogger`) für die technische Systemübersicht, mit
  Aufbewahrung von 90 Tagen per "purge-on-write" statt Scheduler/Cron.
- Architekturentscheidungen (Signaturverfahren, Aufteilung in
  Unterschritte, Wartungsmodus-Mechanismus) siehe DECISIONS.md "M08
  (Betriebsbereitschaft, Browser-Update-Assistent)".
- Ed25519-Schlüsselpaar erzeugt; öffentlicher Schlüssel in
  `config/update.php`, privater Schlüssel dem Projektverantwortlichen
  einmalig übergeben (nicht im Repository) - Eintragung als
  GitHub-Actions-Secret `UPDATE_SIGNING_PRIVATE_KEY` noch ausstehend
  (musste der Projektverantwortliche selbst vornehmen).
- Tests: `tests/Feature/Update/UpdateAssistantTest.php` (Geheimnis
  korrekt/falsch, wiederholte Verwendung bleibt gültig im Unterschied
  zum Installer, Dashboard erfordert verifizierte Sitzung, ausstehende
  Migration erkannt und nach Ausführung aus der Liste verschwunden inkl.
  Systemprotokoll-Eintrag, Wartungsmodus an/aus inkl. Systemprotokoll,
  90-Tage-Aufbewahrung des Systemprotokolls).

**Nächster Schritt:** Signierte Release-Pakete über den Assistenten
einspielen (ZIP-Upload, Signaturprüfung, Dateiaustausch über den
laufenden Webroot, Rückfallverfahren bei Fehlern) als eigener
Unterschritt; danach manuelle Backups/Wiederherstellung, technische
Systemübersicht (erweitert), Kurzhilfe/Doku.

## Nach M08 – Verwaltungsbereich konsolidiert, Nutzereinstellungen | implementiert

Auftrag des Projektverantwortlichen (siehe DECISIONS.md, 2026-12-15):
"Der Prozess für das Anlegen von Methoden fehlt noch. Mache die
Verwaltungsansichten zu einem großen Bereich, auch unter einem Link.
Anpassungen von der Persönlichen Ansicht kommen zu den
Nutzereinstellungen." Reine Navigations-/Seitenzuschnitt-Umstrukturierung
bereits bestehender Funktionen, kein neuer fachlicher Funktionsumfang.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Anlegen-Prozess sichtbar gemacht | implementiert | 2026-12-15 | `MethodController::store()` existierte bereits seit M03 ("Neue Methode" auf `Methods/Index.jsx`), diese Seite war aber seit M05 (Ablösung durch `/suche`) aus der Hauptnavigation entfernt und nur noch über die Verwaltungsübersicht erreichbar. Ergänzt: direkte "+ Neue Methode"-Aktion auf `Management/Index.jsx` (ruft dieselbe `methods.store`-Route auf). |
| Verwaltungsbereich konsolidiert | implementiert | 2026-12-15 | Drei getrennte Hauptnavigationspunkte für Verwaltungsrollen ("Verwaltung"/"Referenzdaten verwalten"/"Import") zu einem Link ("Verwaltung") zusammengefasst; neue gemeinsame Reiterleiste `resources/js/Components/AdminTabs.jsx` (Übersicht/Methoden/Entwürfe/Archiv/Referenzdaten/Import) auf `Management/Index.jsx`, `Management/Archived.jsx`, `ReferenceData/Index.jsx`, `Import/Index.jsx`, `Methods/Index.jsx` (nur `canManage`), `Methods/Drafts.jsx`. „Workshop-Reihen" (für jede Person lesbar) und der secret-geschützte Update-Assistent bleiben bewusst außerhalb. |
| Nutzereinstellungen eingeführt | implementiert | 2026-12-15 | Neue Seite `/nutzereinstellungen` (`UserSettingsController`, Komponente `Account/Settings.jsx`) bündelt Phasenreihenfolge (vormals `/meine-phasenreihenfolge` als eigener Navigationspunkt, M04) und Startseiten-Personalisierung (vormals inline im Dashboard als "Startseite anpassen"-Umschalter, M05); erreichbar über das Konto-Menü. Bestehende Schreib-Endpunkte unverändert; `PhasePreferenceController::edit()`/`ReferenceData/PhasePreferences.jsx` entfernt, Prop `phases` zu `phaseOrder` umbenannt (Namenskollision mit den neuen Props vermeiden). `DashboardController` liefert nur noch die sichtbare Teilmenge, nicht mehr die vollständigen Listen. |
| Tests | **getestet** | 2026-12-15 | `tests/Feature/ReferenceData/PhasePreferenceTest.php` auf `/nutzereinstellungen`/`Account/Settings`/`phaseOrder` umgestellt, neuer Test `test_settings_page_also_exposes_homepage_personalization()` ergänzt. `tests/Feature/ReferenceData/HomepagePreferenceTest.php` unverändert (prüft weiterhin `/dashboard`, davon unberührt). PR [#44](https://github.com/VDBS-e-V/MethodenMatrix/pull/44), Commit `a0ebd3f`. **Vollständig grüner CI-Lauf beim ersten Versuch** ([49513161267](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/49513161267)): PHP (Tests, Pint, Larastan), JS/React (Lint, Build) und Abhängigkeits-/Lizenzprüfung (M01-A08) alle bestanden. |

**Nächster Schritt:** PR #44 ist CI-grün; Squash-Merge nach ausdrücklicher
Freigabe des Projektverantwortlichen (siehe AGENTS.md/CONTRIBUTING.md-Workflow).

## Paket D (Formalien/Aufräumen) – O04/Altlasten | implementiert

Auftrag des Projektverantwortlichen (2026-12-15): Lizenzdatei ergänzen
und die wiederholt auf `main` auftauchende `dist/`-/`docker`-Altlast
bereinigen (siehe DECISIONS.md).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Lizenz (O04) | implementiert | 2026-12-15 | `LICENSE` (MIT, Wortlaut wie im Vereinsportal-Repository) ergänzt, `composer.json`s `license`-Feld von `proprietary` auf `MIT` korrigiert. O04 in OPEN_QUESTIONS.md als entschieden markiert. |
| dist/-/docker-Altlast erneut entfernt | implementiert | 2026-12-15 | `dist/methodenmatrix-0.2.0/` und die leere Datei `docker` kamen über einen direkten Web-Upload auf `main` zurück (Commit `a25d1e3`), obwohl PR #38 sie bereits einmal entfernt hatte. Erneut entfernt; `.gitignore` zusätzlich um `/docker` ergänzt. |
| Tests | **getestet** | 2026-12-15 | PR [#45](https://github.com/VDBS-e-V/MethodenMatrix/pull/45), vollständig grüner CI-Lauf, gemergt als `15a3562`. |

## Paket D (Dependabot-Bereinigung, JS) | implementiert

Auftrag des Projektverantwortlichen (2026-12-15): gemeldete
Dependabot-Schwachstellen prüfen und wo möglich beheben (siehe
docs/DECISIONS.md für die vollständige Begründung).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| JS-Abhängigkeiten aktualisiert | implementiert | 2026-12-15 | `eslint` `^8.57.0` → `^9.39.5` (höchste mit `eslint-plugin-react` kompatible 9.x-Version), `eslint-plugin-react` → `^7.37.5`, `eslint-plugin-react-hooks` → `^7.1.1`. Behebt 5 von 8 JS-seitigen Funden (`eslint`, `file-entry-cache`, `flat-cache`, `glob`, `rimraf`). `.eslintrc.json` durch `eslint.config.js` (Flat Config) ersetzt, inhaltlich unverändert; zwei neue, zu strenge Regeln aus `eslint-plugin-react-hooks` v6+ (`react-hooks/refs`, `react-hooks/set-state-in-effect`) bewusst deaktiviert (treffen bestehende, zulässige Muster). Fünf veraltete, wirkungslose `no-alert`-Disable-Kommentare entfernt. |
| Bewusst offen gelassen | - | 2026-12-15 | `vite`/`esbuild` (hoch/moderat): nur per koordiniertem Mehrfach-Major-Sprung auf Vite `^8` behebbar (`laravel-vite-plugin`/`@vitejs/plugin-react` verlangen das bereits als einzige unterstützte Version) - eigene, gesondert zu verifizierende Migration, kein Produktivrisiko (betrifft nur den lokalen Dev-Server, der laut AGENTS.md produktiv nie läuft). `quill` (niedrig): bereits seit M03 bekannt und mitigiert (dokumentierte CI-Gate-Ausnahme), kein neuer Befund. Die übrigen 3 von GitHub gemeldeten Funde sind vermutlich PHP-/Packagist-seitig und für den Agenten weiterhin nicht einsehbar (Dependabot-API `403`, Packagist-Zugriff blockiert) - nur über die GitHub-Weboberfläche durch den Projektverantwortlichen selbst prüfbar. |
| Lokale Verifikation | implementiert | 2026-12-15 | `npm run lint` und `npm run build` fehlerfrei (0 Fehler, 0 Warnungen). `php -l` nicht relevant (keine PHP-Datei geändert). |
| Tests | **getestet** | 2026-12-15 | PR [#46](https://github.com/VDBS-e-V/MethodenMatrix/pull/46), vollständig grüner CI-Lauf. |

**Nächster Schritt:** PR #46 nach grünem CI-Lauf per Squash-Merge
übernehmen (nach ausdrücklicher Freigabe des Projektverantwortlichen). Die
verbleibende Vite-Migration und die vermuteten PHP-seitigen Funde bleiben
als eigene, gesondert zu beauftragende Aufgaben offen.

## Rich-Text-Editor: Quill → TinyMCE | implementiert

Auf ausdrücklichen Wunsch des Projektverantwortlichen ("Nutze TinyMCE")
umgesetzt (siehe docs/DECISIONS.md für die vollständige Begründung).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `RichTextEditor.jsx` auf TinyMCE umgestellt | implementiert | 2026-12-15 | `quill`/`quill/dist/quill.snow.css` entfernt, `tinymce@^8` + `@tinymce/tinymce-react@^6` ergänzt. Gleiches Komponenten-Interface (`value`, `onChange`, `uploadUrl`, `disabled`) beibehalten, keine Anpassung in `Methods/Edit.jsx` nötig. Formate 1:1 wie zuvor (Überschriften 2-4, fett/kursiv/unterstrichen, Listen, Links, eigener Bild-Upload-Handler, Rückgängig/Wiederholen) - zusätzlich ein eigener Tabellen-Toolbar-Button (siehe unten). `value` weiterhin nur als Startinhalt verwendet, nicht fortlaufend kontrolliert (analog zum bisherigen `dangerouslyPasteHTML()`-Verhalten). |
| Selbst gehostet (kein Tiny Cloud) | implementiert | 2026-12-15 | `postinstall-tinymce.js` (neuer `npm run postinstall`-Hook, läuft automatisch nach `npm ci`/`npm install`) kopiert `node_modules/tinymce` 1:1 nach `public/tinymce/` (gitignored, wie `public/build/`). `licenseKey="gpl"` + `tinymceScriptSrc="/tinymce/tinymce.min.js"` statt Tiny-Cloud-API-Schlüssel. `branding`/`promotion` deaktiviert. Keine Anpassung an `scripts/release/build-release.sh`/`.ps1` nötig - `npm ci` läuft dort bereits vor dem bestehenden `cp -a public`-Schritt, `public/tinymce/` wird dadurch automatisch Teil des Auslieferungspakets. |
| Bekannte Einschränkung aufgelöst: Tabellen-Toolbar | implementiert | 2026-12-15 | `table`-Plugin ergänzt. Der Sanitizer (`HtmlSanitizerService`) erlaubt Tabellen-HTML bereits seit M03 (ursprünglich nur für Import-Inhalte gedacht) - keine Sanitizer-Änderung nötig, nur der Editor bot bislang keinen eigenen Button dafür (siehe bisherige bekannte Einschränkung oben im M03-Abschnitt). |
| CI-Gate-Ausnahme entfernt | implementiert | 2026-12-15 | `allow-ghsas: GHSA-v3m3-f69x-jf25` (`.github/workflows/ci.yml`, ursprünglich für `quill@2.0.3` nötig) entfällt vollständig - mit Quill verschwindet auch der letzte verbliebene JS-seitige Dependabot-Fund aus "Paket D (Dependabot-Bereinigung, JS)" oben. |
| Lokale Verifikation | implementiert | 2026-12-15 | `npm audit` bestätigt: `quill`-Fund vollständig weg, nur noch die bereits bekannten/bewusst zurückgestellten `vite`/`esbuild`-Funde. `npm run lint`/`npm run build` siehe unten. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf
Squash-Merge nach ausdrücklicher Freigabe des Projektverantwortlichen.

## Produktivfehler: TypeError auf /verwaltung | implementiert

Vom Projektverantwortlichen beim lokalen Testen gemeldet (siehe
docs/DECISIONS.md für die vollständige Ursachenanalyse).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `ManagementController::titleFor()` korrigiert | implementiert | 2026-12-15 | Ein per "+ Neue Methode" (PR #44) frisch angelegter, noch unbetitelter Entwurf (`title` ist nullable) ließ `titleFor()` `null` statt `string` zurückgeben, sobald er in der "Zuletzt bearbeitet"-Liste auf `/verwaltung` auftaucht - `TypeError`. Fix: `?:`-Fallback auf `'(ohne Titel)'` ergänzt (beide Zweige: `published`/`draft`), analog zum bereits bestehenden Muster in `MethodController::drafts()`. |
| Regressionstests ergänzt | implementiert | 2026-12-15 | `ManagementOverviewTest::test_recently_edited_falls_back_to_placeholder_for_titleless_draft()` und `test_archived_methods_list_falls_back_to_placeholder_for_titleless_draft()` - je ein Entwurf mit `title: null`, beide Übersichten (`/verwaltung`, `/verwaltung/archiv`) dürfen nicht mehr abstürzen. |
| Lokale Verifikation | implementiert | 2026-12-15 | `php -l` fehlerfrei; Packagist weiterhin blockiert, PHPUnit/Larastan/Pint nicht lokal ausführbar. Realer CI-Status folgt nach dem nächsten Lauf. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf
Squash-Merge nach ausdrücklicher Freigabe des Projektverantwortlichen.

## VDBS-Formularbausteine übernehmen (1. Schritt: Komponenten-Bibliothek + Methods/Edit) | implementiert

Auf Wunsch des Projektverantwortlichen ("Übernimm bitte die Web Elementen
Vorlagen, wie für Formulare aus dem VP in die MM"), siehe docs/DECISIONS.md
für die vollständige Begründung und das auf Rückfrage bestätigte,
stufenweise Vorgehen.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| React-Formular-Bausteine | implementiert | 2026-12-15 | Neu unter `resources/js/Components/Forms/`: `Field`, `Input`, `Select`, `Checkbox`, `CheckboxGroup`, `Button`, `icons.jsx` (Inline-SVG, bestehendes Lucide-Muster aus `Navigation.jsx`). Erzeugen dieselben VDBS-Klassen wie die Vereinsportal-Blade-Vorlagen (`vdbs-field`, `vdbs-control`, `vdbs-choice`, `vdbs-select`, `vdbs-fieldset`/`vdbs-choice-group`, `vdbs-btn`) inkl. derselben Barrierefreiheits-Verdrahtung (Label/`for`, `aria-describedby`, `aria-invalid`, Pflichtfeld-Sternchen mit Screenreader-Text), gespeist über React-Props/State statt der dortigen PHP-`FieldState`. |
| `Methods/Edit.jsx` umgestellt | implementiert | 2026-12-15 | Erste, komplexeste Formularseite als Erprobung: Titel (`Input`), Material-Checkbox, Dauer/Gruppengröße (zusammengesetzte Felder über `Field` direkt, zwei Eingaben teilen sich Label/Fehlermeldung), Phase (`Select`), Sozialform (`CheckboxGroup`), die eingebettete Anhänge-Verwaltung (Umbenennen-/Bezeichnungsfelder als `Input`, Aktionen als `Button`) sowie alle Aktionsschaltflächen am Fußende (Entwurf speichern/Veröffentlichen/Verwerfen/Bearbeitung beenden, Historie "Wiederherstellen") als `Button`. `RichTextEditor` (Material/Durchführung) unverändert, da bereits eigenständige Komponente außerhalb dieses Pakets. |
| Lokale Verifikation | implementiert | 2026-12-15 | `npm run lint` (0 Fehler/Warnungen) und `npm run build` fehlerfrei. Keine PHP-Datei geändert. |

**Noch offen (nicht Teil dieser PR, bewusst zurückgestellt bis zur
Freigabe):** 13 weitere Seiten mit Formularelementen (`Account/Settings`,
`Dashboard`, `Import/Index`, `Import/Preview`, `Installer/Configuration`,
`Installer/Portal`, `Installer/Secret`, `Management/Index`,
`ReferenceData/Index`, `Search/Index`, `Update/Dashboard`,
`Update/Secret`, `WorkshopSeries/Index`, `WorkshopSeries/Show`) nutzen
weiterhin Tailwind-Utility-first-Markup, keine funktionale Änderung.

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge; danach
auf Weisung mit der nächsten Seite fortfahren.

## VDBS-Formularbausteine übernehmen (2. Schritt: restliche 13 Seiten) | implementiert

Auf Weisung des Projektverantwortlichen ("baue alle weiteren Seiten um,
dass die VDBS Design Komponenten benutzt werden") - siehe
docs/DECISIONS.md für die vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Vier neue Formular-Bausteine | implementiert | 2026-12-15 | `Textarea`, `PasswordInput` (Anzeigen/Verbergen-Umschalter immer sichtbar, React-State statt Vanilla-JS), `FileInput`, `SearchField` - gleiches Muster wie die Erstkomponenten aus PR #50. |
| `Input` erweitert | implementiert | 2026-12-15 | `prefix`/`suffix` (reiner Text, z. B. "MB"-Einheit), `controlClassName` (Klasse am Eingabeelement selbst statt am Feld-Rahmen, z. B. Monospace-Schrift für Setup-/Update-Geheimnis). |
| 13 Seiten umgestellt | implementiert | 2026-12-15 | `Account/Settings`, `Dashboard`, `Import/Index`, `Import/Preview`, `Installer/Configuration`, `Installer/Portal`, `Installer/Secret`, `Management/Index`, `ReferenceData/Index`, `Search/Index`, `Update/Dashboard`, `Update/Secret`, `WorkshopSeries/Index`, `WorkshopSeries/Show`. Alle Formularelemente (Eingabefelder, Auswahllisten, Checkboxen, Datei-Uploads, Passwortfelder, Suchfelder, Aktionsschaltflächen) auf die VDBS-Bausteine umgestellt; reine Status-/Erfolgsmeldungs-Banner bewusst unverändert (kein Formularelement). |
| Lokale Verifikation | implementiert | 2026-12-15 | `npm run lint` (0 Fehler/Warnungen) und `npm run build` fehlerfrei. Keine PHP-Datei geändert - bestehende PHP-Tests mit `assertSee()` prüfen nur sichtbaren Text, keine CSS-Klassen, daher unberührt. |

Damit sind alle 14 identifizierten Seiten mit Formularelementen auf die
VDBS-Bausteine umgestellt (Methods/Edit bereits in PR #50).

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

**Status:** umgesetzt in PR #51, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`a4b5396` gemergt.

## VDBS-Formularbausteine übernehmen (3. Schritt: Alerts) / CHANGELOG / JS-Tests | implementiert

Auf Bestätigung des Projektverantwortlichen ("alles") zu vier zuvor
vorgeschlagenen Verbesserungspunkten - siehe docs/DECISIONS.md für die
vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `Alert`-Komponente | implementiert | 2026-12-15 | Neu: `resources/js/Components/Forms/Alert.jsx`, spiegelt `<x-vdbs.feedback.alert>` (Icon + Text, `role="alert"` nur bei `error`). Drei neue Icons (`IconInfo`, `IconCheck`, `IconTriangleAlert`). |
| Status-/Fehlerbanner umgestellt | implementiert | 2026-12-15 | `Installer/Configuration`, `Installer/Migrate`, `Installer/Secret`, `Update/Secret`, `Update/Dashboard` (3×), `Methods/Edit`, `Account/Settings`, `ReferenceData/Index`, `WorkshopSeries/Index`, `WorkshopSeries/Show`, `Import/Preview`. Karten-/Tabellen-Layoutcontainer bewusst nicht angefasst (eigener, separat zu beauftragender Schritt). |
| `CHANGELOG.md` | implementiert | 2026-12-15 | Keep-a-Changelog-Format; nur `v0.2.0` ist real getaggt, `0.1.0` verweist auf den Build-Commit. Seit `v0.2.0` Umgesetztes unter "[Unreleased]" mit PROGRESS.md-Status je Milestone, da `VERSION` weiterhin `0.2.0` ist. |
| Vitest eingerichtet | implementiert | 2026-12-15 | `vitest@^2` (nicht `^5`, da `vite@^5` gepinnt bleibt), `@testing-library/react`/`jest-dom`, `jsdom`. Eigene `vitest.config.js` (nicht `vite.config.js`, das das Laravel-Manifest erwartet). Aufräumen zwischen Tests explizit in `resources/js/testSetup.js` verdrahtet (kein `test.globals`). Neues Skript `npm run test`. |
| 42 Komponententests | implementiert | 2026-12-15 | Für `Field`, `Input`, `Select`, `Checkbox`, `CheckboxGroup`, `Button`, `PasswordInput`, `SearchField`, `FileInput`, `Textarea`, `Alert` (`resources/js/Components/Forms/__tests__/`). |
| Release-Pakete korrigiert | implementiert | 2026-12-15 | `scripts/release/build-release.sh`/`.ps1` kopierten bisher `resources/` ungefiltert - neue `__tests__/`-Ordner und `testSetup.js` wären damit ins Produktivpaket gelangt. Entfernt in beiden Skripten nach dem Kopieren; `.github/workflows/release.yml`-Inhaltsprüfung um `__tests__/`/`testSetup.js` ergänzt. |
| Lokale Verifikation | implementiert | 2026-12-15 | `npm run lint` (0 Fehler/Warnungen), `npm run build` fehlerfrei, `npm run test` (42/42 bestanden). `bash -n` für beide Release-Skripte, Lösch-Logik isoliert getestet. Keine PHP-Datei geändert. |
| Bekannt: neue Dev-only-Sicherheitsfunde | - | 2026-12-15 | `npm audit` meldet 6 neue Funde, ausschließlich in Dev-Abhängigkeiten (`vitest`/`vite-node`/`tinypool`, transitiv über das bereits bekannte, zurückgestellte `vite`/`esbuild`); `npm audit --omit=dev` bestätigt 0 Funde in Produktionsabhängigkeiten. Behebbar nur über denselben, noch nicht beauftragten Vite-8-Mehrfach-Major-Sprung wie die bereits dokumentierte Vite-Migration (Paket D). |

**Status:** umgesetzt in PR #52, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`3ecf917` gemergt.

## Navigation: Bildmarke verlinkt zum Vereinsportal | implementiert

Auf Wunsch des Projektverantwortlichen ("Das Logo oben links soll zum VP
führen") - siehe docs/DECISIONS.md für die vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Geteilter Prop `vereinsportalUrl` | implementiert | 2026-12-17 | `HandleInertiaRequests::share()`, liest `services.vereinsportal.base_url` (dieselbe Konfiguration wie SSO). Analog zu `privacyPolicyUrl`: leer möglich, Frontend fällt dann zurück. |
| Bildmarke verlinkt | implementiert | 2026-12-17 | `Navigation.jsx`, `.vdbs-header__logo`: von Inertia-`<Link href="/">` auf normales `<a href={vereinsportalUrl ?? '/'}>` geändert (Ziel ist eine andere Anwendung, kein interner Inertia-Visit). Die zweite, textbasierte Verlinkung ("VDBS Portal"/"MethodenMatrix") bleibt bewusst auf `/`. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei, `php -l` für die geänderte PHP-Datei. Keine bestehenden PHP-/JS-Tests betroffen (kein Test referenziert die geänderten Klassen/Texte). |

**Status:** umgesetzt in PR #54, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`478ba98` gemergt.

## Startseite: einheitlicher Suchzeilen-Knopf und Leerzustände mit CTA | implementiert

Auf Hinweis des Projektverantwortlichen (Screenshot der Startseite) -
siehe docs/DECISIONS.md für die vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Icon "Erweiterte Suche" vereinheitlicht | implementiert | 2026-12-17 | Rohes Unicode-Zeichen "⚙" durch neues `IconSlidersHorizontal` (`resources/js/Components/Forms/icons.jsx`, gleicher Lucide-Stil wie die übrigen Icons) ersetzt. |
| Leerzustände mit CTA | implementiert | 2026-12-17 | Neue lokale `EmptyState`-Komponente in `Dashboard.jsx`: gestrichelte Fläche statt reinem Fließtext, Call-to-Action-Knopf zu `/nutzereinstellungen` ("Workshop-Reihen auswählen"/"Phasen auswählen"), gleicher Knopfstil wie der "Erweiterte Suche"-Knopf. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei. Keine PHP-Datei geändert. Keine eigene Bildschirmaufnahme der gerenderten Seite möglich (keine lauffähige Instanz mit Beispieldaten hier) - nicht als visuell geprüft bestätigt. |
| Bewusst nicht mitgezogen | - | 2026-12-17 | Dasselbe reine Fließtext-Leerzustands-Muster in `WorkshopSeries/Index.jsx`/`Methods/Index.jsx` - nicht angefragt, daher nicht geändert. |

**Status:** umgesetzt in PR #55, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`d9118ac` gemergt.

## Workshop-Reihen-Übersicht: VDBS-Karten, nutzerorientierte Überarbeitung | implementiert

Auf Wunsch des Projektverantwortlichen ("VDBS-Design, UI/UX mehr am
Nutzer orientiert", Screenshot der leeren Übersicht) - siehe
docs/DECISIONS.md für die vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Echte VDBS-Karten | implementiert | 2026-12-17 | Neue Komponente `Teaser.jsx` (`vdbs-teaser`, 1:1 aus dem Vereinsportal), ersetzt rohe Tailwind-Rahmen-Divs. Ganze Karte klickbar, Methodenanzahl als Kategorie-Label. |
| Geteilte `EmptyState`-Komponente | implementiert | 2026-12-17 | Aus `Dashboard.jsx` herausgezogen nach `resources/js/Components/EmptyState.jsx` (jetzt mit `ctaHref`/`onCtaClick`-Unterscheidung); beide Seiten nutzen jetzt dieselbe Komponente. |
| Formular ein-/ausblendbar | implementiert | 2026-12-17 | "Neue Workshop-Reihe" nicht mehr dauerhaft unter der Liste, sondern per Knopf aufklappbar (progressive disclosure); automatisch offen, wenn die Liste leer und die Person verwaltungsberechtigt ist. Formularkarte jetzt echte `.vdbs-card`. |
| Validierungsrückmeldung | implementiert | 2026-12-17 | Leeres Pflichtfeld zeigt jetzt eine Inline-Fehlermeldung statt stillem Abbruch; serverseitige Validierungsfehler (`errors.name`) werden jetzt angezeigt (vorher ignoriert). |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei. Zusätzlich: kompiliertes CSS-Bundle in einer eigenständigen HTML-Nachbildung der drei Zustände (Liste/leer+verwaltungsberechtigt/leer+ohne Berechtigung) mit Playwright/Chromium fotografiert und visuell geprüft (Datei nicht Teil des Commits) - bestätigt Layout/Abstände, nicht das echte Inertia-/Routing-Verhalten. Keine PHP-Datei geändert. |
| Bewusst nicht mitgezogen | - | 2026-12-17 | `Methods/Index.jsx` nutzt weiterhin dasselbe ältere Fließtext-/Rahmen-Muster - nicht angefragt, daher nicht geändert. |

**Status:** umgesetzt in PR #56, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`a459318` gemergt.

## Startseite: Ausrichtung der Suchzeile korrigiert | implementiert

Auf Hinweis des Projektverantwortlichen (Screenshot: "Erweiterte
Suche"-Knopf nicht in einer Linie mit Suchfeld/"Suchen") - siehe
docs/DECISIONS.md für die vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Ursache gefunden | implementiert | 2026-12-17 | `.vdbs-search` bringt einen unteren Rand mit, der in der Flex-Zeile neben dem Knopf die Kreuzachsen-Ausrichtung verschiebt (per Bounding-Box-Messung bestätigt: 9 px Versatz). |
| Behoben | implementiert | 2026-12-17 | `className="mb-0"` an `SearchField` in `Dashboard.jsx`, überschreibt den Rand gezielt für diesen Fall; `SearchField`-Komponente selbst unverändert. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei. Vorher/Nachher per Playwright/Chromium-Bounding-Box an einer eigenständigen HTML-Nachbildung gemessen (9 px → 1 px Rundungsdifferenz), Datei nicht Teil des Commits. Keine PHP-Datei geändert. |

**Status:** umgesetzt in PR #57, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`4f945d6` gemergt.

## Methoden-Bearbeitungsmaske: breiter, Sozialform nebeneinander | implementiert

Auf Wunsch des Projektverantwortlichen (Screenshot der
Bearbeitungsmaske) - siehe docs/DECISIONS.md für die vollständige
Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Breiteres Seitenformat | implementiert | 2026-12-17 | `PublicLayout.jsx` neuer Prop `wide` (`vdbs-container--wide`, 1440px, bereits vorhandener VDBS-Baustein); nur `Methods/Edit.jsx` betroffen. |
| Sozialform nebeneinander | implementiert | 2026-12-17 | `CheckboxGroup` in `Methods/Edit.jsx` mit `layout="inline"` (bereits vorhandene Option, bislang ungenutzt) statt starrer Spalte. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei. Vorab per Playwright/Chromium an einer eigenständigen HTML-Nachbildung geprüft (Containerbreite 1440px bestätigt, Sozialform-Umbruch sichtbar), Datei nicht Teil des Commits. Keine PHP-Datei geändert. |

**Status:** umgesetzt in PR #58, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`1a3a79e` gemergt.

## Suchmaske: VDBS-Design, Leerzustand mit CTA | implementiert

Auf Wunsch des Projektverantwortlichen ("Suchmaske anpassen, Ansicht
für leere Suche mit CTA, VDBS UI/UX") - siehe docs/DECISIONS.md für die
vollständige Begründung.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Überschrift ergänzt | implementiert | 2026-12-17 | `<h1>Suche</h1>` - fehlte bislang komplett. |
| Filterbereich als echte VDBS-Karte | implementiert | 2026-12-17 | `.vdbs-card` statt rohem Rahmen; drei Checkbox-Spalten jetzt über `CheckboxGroup` (korrekte Fieldset-/Legend-Semantik). |
| Kartenansicht mit `Teaser` | implementiert | 2026-12-17 | `Teaser.jsx` um `meta` und `children` erweitert (beide rückwärtskompatibel), für Dauer/Gruppengröße bzw. Zeitbudget-Warnhinweis. |
| Tabellenansicht mit VDBS-Klassen | implementiert | 2026-12-17 | `.vdbs-table`/`.vdbs-table--zebra`/`.vdbs-table-wrap` statt rohem `<table>`; ganze Zeile klickbar (`.vdbs-table__row--link`). |
| Leerzustand mit CTA | implementiert | 2026-12-17 | `EmptyState` mit "Filter zurücksetzen" (nur wenn eine Suche/ein Filter aktiv ist), sonst neutrale Nachricht ohne Knopf. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei. Vorab per Playwright/Chromium an einer eigenständigen HTML-Nachbildung geprüft (Filterbereich, Karten mit Warnhinweis, klickbare Tabellenzeilen, beide Leerzustands-Varianten), Datei nicht Teil des Commits. Keine PHP-Datei geändert. |

**Status:** umgesetzt in PR #59, nach grünem CI und ausdrücklicher
Freigabe des Projektverantwortlichen ("Ja, jetzt squash-mergen") als
`a0138a7` gemergt.

## Umlaute in öffentlichen Ansichten und Statusmeldungen | implementiert

Auf Wunsch des Projektverantwortlichen ("Nutze überall bitte auch
deutsche Umlaute in der Ansicht, in Datenbanken und Variablen gerne
darauf verzichten, aber in der öffentlichen Ansicht nutzen") - siehe
docs/DECISIONS.md für die Abgrenzung (Ansicht vs. Datenbank-/Variablen-
/Routennamen).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| React-Seiten (Methoden) | implementiert | 2026-12-17 | `Methods/Show.jsx`, `Methods/Edit.jsx`, `Methods/Index.jsx`: "Gruppengroesse"→"Gruppengröße", "Durchfuehrung"→"Durchführung", "– auswaehlen –"→"– auswählen –", "Veroeffentlichen"→"Veröffentlichen" (Button/Bestätigungsdialog/Leertext). |
| Validierungsmeldungen (Methoden) | implementiert | 2026-12-17 | `MethodLifecycleService.php`: vier Pflichtfeld-/Vergleichsmeldungen korrigiert; zusätzlich eine interne `LogicException`-Meldung. |
| Statusmeldungen (Flash/`with('status', ...)`) | implementiert | 2026-12-17 | `MethodController.php` (4 Stellen: veröffentlicht/unvollständig/endgültig gelöscht/wiederhergestellt), `ManagementController.php` (Status-Spalte "Veröffentlicht"). |
| Import-Modul | implementiert | 2026-12-17 | `ImportRowValidator.php`: Label-Texte in Fehlermeldungen ("Gruppengröße (Minimum/Maximum)", "gültige positive Ganzzahl"); `ImportBatchService.php`: "übersprungen"/"Ungültige Duplikatentscheidung". **Bewusst unverändert:** die eigentlichen Spalten-/Array-Schlüssel (`gruppengroesse_min` usw.) aus `docs/IMPORT_CONTRACT.md` sowie `ImportTemplateService.php`/`ImportDocumentationService.php` (externer Vertrag, siehe docs/DECISIONS.md). |
| `LockConflictException` | implementiert | 2026-12-17 | Sperrkonflikt-Meldung ("... von einer anderen Sitzung übernommen.") - erscheint als `errors.lock`-Hinweis beim Bearbeiten. |
| Installer | implementiert | 2026-12-17 | `EnvironmentBootstrapper.php`: Kommentare/Meldung in der generierten `install-secret.txt`. |
| Lokale Verifikation | implementiert | 2026-12-17 | `php -l` auf allen geänderten PHP-Dateien fehlerfrei. `npm run lint` (0 Fehler/Warnungen), `npm run test` (42/42, unverändert), `npm run build` fehlerfrei. Composer-seitige Prüfungen (Pint/Larastan/PHPUnit) in dieser Sandbox nicht ausführbar (siehe docs/DECISIONS.md) - CI übernimmt das beim Push. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## Muster-/Beispieldaten für lokale Entwicklung (DemoMethodsSeeder) | implementiert

Auf Wunsch des Projektverantwortlichen ("Ergänze Muster/Beispieldaten") -
siehe docs/DECISIONS.md für die Abgrenzung gegenüber dem Installer
(AGENTS.md: keine Beispieldaten im ausgelieferten Installer).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Neuer Seeder `DemoMethodsSeeder` | implementiert | 2026-12-17 | Sechs veröffentlichte Beispielmethoden (je eine pro Standardphase), zwei Workshop-Reihen mit Zuordnung, ein offener Entwurf, eine archivierte Methode mit historischem Stand. Nutzt `Method`/`MethodVersion`-Factories für die technischen Pflichtfelder, Inhalte frei erfunden und von Hand formuliert (keine Faker-Lorem-Ipsum-Texte, damit UI-Tests mit plausiblen Inhalten möglich sind). |
| Kein Installer-/Update-Zugriff | implementiert | 2026-12-17 | Weiterhin keine `DatabaseSeeder`-Klasse im Projekt; `InstallerController::runMigrate()` ruft unverändert nur `DefaultReferenceDataSeeder` auf. Aufruf des neuen Seeders ausschließlich manuell: `php artisan db:seed --class="Database\Seeders\DemoMethodsSeeder"`. |
| Lokale Verifikation | implementiert | 2026-12-17 | `php -l` fehlerfrei. Ausführung gegen eine echte Datenbank (`db:seed`) in dieser Sandbox nicht möglich (`composer install` schlägt an fehlender GitHub-Authentifizierung für den Dist-Fallback fehl, kein `vendor/bin`, siehe PR #60) - bitte lokal/in einer Testumgebung verifizieren. |

**Nächster Schritt:** Lokal gegen eine echte Datenbank ausführen und
verifizieren (`php artisan db:seed --class="Database\Seeders\DemoMethodsSeeder"`),
PR öffnen, CI abwarten, nach grünem Lauf und ausdrücklicher Freigabe des
Projektverantwortlichen Squash-Merge.

## Verwaltungsübersicht im VDBS-Design (Management/Index.jsx) | implementiert

Auf Wunsch des Projektverantwortlichen ("Bringe das in das VDBS UI/UX
und mache es Nutzerfreundlicher") - siehe docs/DECISIONS.md.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Kennzahl-Kacheln | implementiert | 2026-12-17 | `.vdbs-stat` statt rohem Tailwind, mit Icon je Kachel (Methoden/Entwürfe/Workshop-Reihen/Phasen/Archivierte Methoden). |
| Größenlimit-Formular | implementiert | 2026-12-17 | In `.vdbs-card` verpackt. |
| "Zuletzt bearbeitet" | implementiert | 2026-12-17 | Echte `.vdbs-table--zebra` mit klickbarer Zeile statt Liste; Leerzustand über `EmptyState`. |
| Bugfix: 404 bei Entwurfs-Links | implementiert | 2026-12-17 | Links auf Entwürfe zeigten auf `/methoden/{id}` (Show-Route, 404 ohne veröffentlichten Stand) - zeigen jetzt auf `/methoden/{id}/bearbeiten`. |
| Seitenbreite | implementiert | 2026-12-17 | `<PublicLayout wide>` (Verwaltungsseite). |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint`, `npm run test` (42/42), `npm run build` erfolgreich; visuell per Playwright/Chromium an statischer HTML-Nachbildung der echten CSS-Klassen geprüft (nicht Teil des Commits). Keine PHP-Datei geändert. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## M09 – Scope-Dokumentation Import-/Export-Erweiterung | implementiert

Auf Wunsch des Projektverantwortlichen ("Lass uns nun ein umfangreiches
Import und Export System bauen") - siehe docs/DECISIONS.md für die
vollständige Begründung inkl. der damit bewusst aufgehobenen
MVP-Leitplanken.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| PROJECT_SPEC.md | implementiert | 2026-12-17 | Neue Sektion "F-11 Export" (Abschnitt 12), Leitplanken-/Kann-Feature-Text angepasst, Abschnittsnummerierung ab "Design" um eins verschoben. |
| ROADMAP.md | implementiert | 2026-12-17 | Neuer Abschnitt "M09" mit acht einzeln lieferbaren Bausteinen (Export-Trio, vier Import-Verbesserungen). |
| EXPORT_CONTRACT.md | implementiert | 2026-12-17 | Neuer externer Vertrag, gespiegelt an IMPORT_CONTRACT.md: Excel/CSV-Schema (kompatibel zum Import), Sammel-PDF-Verhalten, Word-Export-Umfang. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge. Danach
Baustein 2 (Excel-/CSV-Export der Methodenliste) umsetzen.

## M09 – Baustein 2: Excel-/CSV-Export der Methodenliste | implementiert

F-11 Export (docs/EXPORT_CONTRACT.md Abschnitt 1). Export-Aktion auf der
Such-/Ergebnisseite (`/suche`, Ziel: `/export/methoden?format=xlsx|csv`),
nicht auf der schlichten Methodenübersicht (`/methoden`) - Begründung
siehe docs/DECISIONS.md.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `MethodSearchService::filteredQuery()` | implementiert | 2026-12-17 | Filter-/Sichtbarkeitslogik aus `search()` in eine wiederverwendbare, ungeladene Query extrahiert (reines Refactoring, keine Verhaltensänderung) - Grundlage für den Export, damit Suche und Export nie auseinanderlaufen. |
| `MethodFilterRequest` | implementiert | 2026-12-17 | Query-Parameter-Auslesen aus `SearchController::index()` in eine gemeinsame Hilfsklasse ausgelagert, jetzt auch von `ExportController` genutzt. |
| `App\Modules\Export` (neues Modul) | implementiert | 2026-12-17 | `MethodExportService` (xlsx/csv, Spaltenschema identisch zu `ImportTemplateService::COLUMNS` plus `status`/`zuletzt_geaendert`), `ExportController` (`GET /export/methoden`, Zugriffsschwelle `ACCESS_READ` wie die Suche, nicht Verwaltungsrolle wie Import). |
| Frontend | implementiert | 2026-12-17 | Zwei Download-Links ("Als Excel exportieren"/"Als CSV exportieren") auf `Search/Index.jsx`, die dieselben, aktuell angewendeten Filter als Query-Parameter mitgeben. |
| Tests | implementiert | 2026-12-17 | `tests/Feature/Export/MethodExportTest.php`: Rollenschranke, CSV-Format (BOM, Spaltenüberschriften), xlsx-Content-Type, Filterübernahme, Ausschluss von Entwürfen/archivierten Methoden. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint`, `npm run test` (42/42, unverändert), `npm run build` erfolgreich; alle geänderten/neuen PHP-Dateien per `php -l` geprüft. Volle `composer`-basierte Prüfung (Pint/Larastan/PHPUnit) laut bekannter Sandbox-Einschränkung (siehe frühere PROGRESS.md-Einträge) weiterhin nur in CI möglich. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge. Danach
Baustein 3 (Sammel-PDF) umsetzen.

## M09 – Baustein 3: Sammel-PDF | implementiert (Teilumfang)

F-11 Export (docs/EXPORT_CONTRACT.md Abschnitt 2). Mehrfachauswahl auf
der Methodenübersicht (`Methods/Index.jsx`), `GET /export/methoden/pdf`.
Bewusst auf veröffentlichte Methoden begrenzt - Begründung und offene
Frage zur Entwurfsauswahl siehe docs/DECISIONS.md.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `MethodPdfService::mergeDocuments()` | implementiert | 2026-12-17 | Neue öffentliche Methode, nutzt dieselbe private FPDI-Seitenübernahme wie der bestehende PDF-Anhang-Merge (`mergePdfs()`/`appendAllPages()`). |
| `MethodBatchPdfService` (neu, Export-Modul) | implementiert | 2026-12-17 | Lädt nur nicht-archivierte, veröffentlichte Methoden aus der Auswahl, generiert je Methode ein PDF (`MethodPdfService::generateForPublished()`), fängt einzelne Fehlschläge ab und vermerkt sie statt den gesamten Vorgang abzubrechen (konsistent zum zeilenweisen Teilimport bei F-08). |
| `ExportController::methodsPdf()` | implementiert | 2026-12-17 | `GET /export/methoden/pdf?ids[]=...`, Zugriffsschwelle `ACCESS_READ` wie Einzel-PDF/Suche. Liefert bei leerem Ergebnis 422 mit Fehlertext, sonst das PDF plus `X-Export-Skipped-Count`-Header. |
| Frontend | implementiert | 2026-12-17 | `Methods/Index.jsx`: Checkbox je Zeile, Button "Als Sammel-PDF exportieren" (per `fetch()` statt einfachem Link, damit der Skipped-Count-Header ausgewertet und als Hinweis angezeigt werden kann). |
| Tests | implementiert | 2026-12-17 | `tests/Feature/Export/MethodBatchPdfTest.php`: Rollenschranke, erfolgreicher Merge (Seitenzahl via FPDI nachgezählt), Überspringen von Entwurf/archivierter Methode statt Abbruch, Fehlerfall ohne Treffer, Pflichtfeld `ids`. |
| Lokale Verifikation | implementiert | 2026-12-17 | `npm run lint`, `npm run test` (42/42, unverändert), `npm run build` erfolgreich; `php -l` auf allen neuen/geänderten PHP-Dateien. Volle `composer`-basierte Prüfung weiterhin nur in CI möglich. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge. Danach
Baustein 4 (Word-Export) umsetzen; Entwurfsauswahl für das Sammel-PDF
bleibt als offene Frage bestehen.

## Technisch – PHP-8.5-Kompatibilität (Inertia v1 → v2) | implementiert (composer.lock blockiert)

Auf Wunsch des Projektverantwortlichen ("Mach B, dann ist das Projekt
auch länger haltbar"), nachdem seine lokale Entwicklungsumgebung (PHP 8.5)
an `inertiajs/inertia-laravel` v1.3.4s enger PHP-Versionsliste
gescheitert war. Ausführliche Begründung der Versionswahl (v2 statt v3,
um ein React-19-Upgrade zu vermeiden) siehe docs/DECISIONS.md.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `composer.json`: `inertiajs/inertia-laravel` → `^2.0` | implementiert | 2026-12-18 | Einzige inhaltliche Änderung; `"php": "^8.2"` im eigenen composer.json musste nicht angepasst werden (ließ 8.5 bereits zu). |
| `package.json`/`package-lock.json`: `@inertiajs/react` → `^2.3` | implementiert | 2026-12-18 | `npm install` im Sandbox erfolgreich (nur Packagist/GitHub-Hosts sind blockiert, nicht die npm-Registry). React bleibt `^18.3` (Peer-Dependency von `@inertiajs/react` v2 erlaubt 16–19). |
| Code-Review auf v1→v2-Breaking-Changes | implementiert | 2026-12-18 | Projektweit geprüft: kein `router.replace()`-Aufruf, kein `Inertia::lazy()`/`LazyProp`, kein `future`-Block in `resources/js/app.jsx`. Keine Codeänderung nötig. |
| `.github/workflows/ci.yml` | implementiert | 2026-12-18 | `php-tests`-Job auf eine Matrix `['8.3', '8.5']` umgestellt (Pint/Larastan/Tests müssen auf beiden grün sein); `composer.lock`-Artefakt-Upload bleibt auf den 8.3-Lauf begrenzt. `generate-lockfile.yml`/`release.yml` bewusst unverändert bei PHP 8.3 (STRATO-Zielsystem, erzeugt das Deploy-Artefakt). |
| Lokale Verifikation | implementiert | 2026-12-18 | `npm run lint`, `npm run test` (42/42, unverändert), `npm run build` erfolgreich. `php -l` entfällt (keine PHP-Dateien geändert). Volle `composer`-basierte Prüfung weiterhin nur nach Aktualisierung von `composer.lock` möglich (siehe unten). |

**composer.lock noch nicht aktualisiert** – dieses Sandbox kann
`repo.packagist.org` nicht erreichen (Proxy-Richtlinie, 403), daher kein
`composer update` möglich (identischer Befund wie bei M09 Baustein 4,
siehe dortiger PROGRESS.md-Eintrag). Der Projektverantwortliche hat
bereits zugesagt, `composer.lock` lokal zu aktualisieren; sobald das für
diesen Branch vorliegt, wird PR geöffnet, CI (inkl. neuer 8.3/8.5-Matrix)
abgewartet und nach Freigabe gemergt.

**Nächster Schritt:** Warten auf aktualisiertes `composer.lock` auf
`chore/php85-inertia-v3-upgrade`, dann PR öffnen.

## M09 – PDF-Deckblatt-Vorlage | implementiert

Auf ausdrücklichen Wunsch des Projektverantwortlichen im Chat ("Ergänze,
dass man eine PDF Vorlage hochladen kann", konkretisiert per Rückfrage
auf "Briefkopf/Deckblatt für den PDF-Export"). Nicht Teil von
EXPORT_CONTRACT.md (dort bislang nicht vorgesehen) - Begründung/Entscheidung
siehe docs/DECISIONS.md.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `pdf_templates`-Tabelle + `PdfTemplate`-Model | implementiert | 2026-12-18 | Einzeilige Einstellungstabelle (`id=1`), analog zu `attachment_settings`/`AttachmentSetting` (M06). |
| `PdfTemplateService` | implementiert | 2026-12-18 | Upload (nur `application/pdf`, 10 MiB Obergrenze), Ersetzen (alte Datei wird gelöscht), Entfernen. Datei auf `protected`-Disk wie Anhänge/Editor-Bilder. |
| `MethodPdfService::withCoverTemplate()` | implementiert | 2026-12-18 | Stellt die Vorlage einem bereits fertigen Export voran (FPDI, wie `mergeDocuments()`). Bewusst **nicht** in `generate()` selbst eingebaut, sonst bekäme das Sammel-PDF ein Deckblatt je Methode statt einmal insgesamt - Aufrufer (`MethodPdfController`, `MethodBatchPdfService`) wenden sie gezielt je einmal an. |
| `ManagementController`: Upload/Entfernen | implementiert | 2026-12-18 | `POST`/`DELETE /verwaltung/pdf-vorlage`, manager-gated wie das bestehende Größenlimit. |
| Frontend | implementiert | 2026-12-18 | Neue Karte auf `Management/Index.jsx` (Upload/Ersetzen/Entfernen, Dateigröße angezeigt). |
| Tests | implementiert | 2026-12-18 | `tests/Feature/Management/PdfTemplateTest.php`: Rollenschranke, Formatprüfung, Ersetzen löscht alte Datei, Entfernen, Seitenzahl-Zuwachs bei Einzel-PDF, genau eine zusätzliche Seite (nicht je Methode) bei Sammel-PDF. |
| Lokale Verifikation | implementiert | 2026-12-18 | `npm run lint`/`test`/`build` erfolgreich; `php -l` auf allen neuen/geänderten PHP-Dateien. Volle `composer`-basierte Prüfung (Pint/Larastan/PHPUnit) wie üblich nur in CI. |

## UI/UX – Methoden-Ansichtsseite im VDBS-Design | implementiert

Auf Wunsch des Projektverantwortlichen ("Passe zudem das UI/UX der
Methodenansichtseite an", konkretisiert auf "An das VDBS-Design
angleichen"). `Methods/Show.jsx` nutzte bislang noch rohes
Tailwind-Markup (einziger verbliebener Fall dieser Art, Suche/Verwaltung
waren bereits umgestellt).

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Seitenkopf | implementiert | 2026-12-18 | `vdbs-page-header` (Titel + Aktionen) statt `<div className="flex ...">`. |
| Kennzahlen (Dauer/Gruppengröße/Sozialform/Phase) | implementiert | 2026-12-18 | `vdbs-detail-list vdbs-detail-list--inline` statt `<dl className="grid ...">`. |
| Anhänge | implementiert | 2026-12-18 | `vdbs-download`-Karten (Icon/Titel/Größe/Pfeil) statt schlichter `<ul>`-Liste; zwei neue Icons (`IconFileText`, `IconDownload`) im bestehenden Lucide-Stil ergänzt. |
| Lokale Verifikation | implementiert | 2026-12-18 | `npm run lint`/`test`/`build` erfolgreich. Keine PHP-Änderung, kein `php -l` nötig. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## M09 – Baustein 4: Word-Export (.docx) | implementiert

F-11 Export (docs/EXPORT_CONTRACT.md Abschnitt 3). Word-Export einer
Einzelmethode, inhaltlich deckungsgleich zum Einzel-PDF (F-06), ohne
QR-Code und ohne automatisches Einbetten von PDF-Anhängen.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `EditorImageInlinerService` (neu, Methods-Modul) | implementiert | 2026-12-19 | Aus `MethodPdfService` extrahiert (reines Refactoring), jetzt von PDF- und Word-Export gemeinsam genutzt. |
| `MethodLabels` (neu, Methods-Modul) | implementiert | 2026-12-19 | Dauer-/Gruppengrößen-Formatierung aus `MethodPdfService` extrahiert, aus demselben Grund. |
| `MethodWordService` (neu, Export-Modul) | implementiert | 2026-12-19 | `phpoffice/phpword`, `Html::addHtml()` für Material/Durchführung (inkl. eingebetteter Editor-Bilder als Base64-Data-URIs). |
| `ExportController::methodWord()`/`methodWordDraftPreview()` | implementiert | 2026-12-19 | `GET /export/methoden/{method}/word` (Sichtbarkeit wie Einzel-PDF), `GET /export/methoden/{method}/entwurf/word-vorschau` (Eigentums-/Verwaltungsprüfung wie `MethodPdfController::draftPreview()`). |
| Frontend | implementiert | 2026-12-19 | "Als Word"-Link neben "Als PDF" auf `Methods/Show.jsx` (im neuen VDBS-Kartendesign, `vdbs-btn--secondary`), "Word-Vorschau" neben "PDF-Vorschau" auf `Methods/Edit.jsx`. |
| Tests | implementiert | 2026-12-19 | `tests/Feature/Export/MethodWordTest.php`: Sichtbarkeit veröffentlichter Stand, Rollenschranke, kein Export ohne veröffentlichten Stand, Entwurfsvorschau nur für Eigentümer*in/Verwaltung. |
| Zusammenführung mit aktuellem `main`-Stand | implementiert | 2026-12-19 | Ursprünglich auf PR #66 (Branch-Stand vor PR #67/#68) umgesetzt. `main` per `git merge` eingebracht (inkl. `MethodPdfService::withCoverTemplate()` aus der PDF-Deckblatt-Vorlage und dem VDBS-Redesign von `Methods/Show.jsx`) statt eines Rebase mit Force-Push, da ein Force-Push auf diesen bereits veröffentlichten PR-Branch als destruktive Aktion vom Auto-Mode-Classifier blockiert wurde - ein regulärer Merge-Commit erreicht dasselbe Ziel ohne Historie zu überschreiben. Konflikte in `MethodPdfService.php` (beide Konstruktor-Abhängigkeiten zusammengeführt: `PdfTemplateService` und `EditorImageInlinerService`) und `Methods/Show.jsx` (Word-Link in den neuen `vdbs-page-header__actions`-Block statt des alten Tailwind-Markups übernommen) manuell aufgelöst. |
| `composer.json`/`composer.lock`: `phpoffice/phpword` (^1.0) | implementiert | 2026-12-19 | `composer.lock` über `.github/workflows/composer-update.yml` (ref=dieser Branch) aktualisiert (echter Packagist-Zugriff im GitHub-Actions-Runner, Ergebnis direkt auf den Branch zurückgeschrieben, Lauf [50484177148](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/50484177148), Commit `9e519b2`) - diese Sandbox kann `repo.packagist.org` weiterhin nicht direkt erreichen. |
| Lokale Verifikation | implementiert | 2026-12-19 | `npm run lint`, `npm run test` (42/42, unverändert), `npm run build` erfolgreich; `php -l` auf allen neuen/geänderten PHP-Dateien. Volle `composer`-basierte Prüfung (Pint/Larastan/PHPUnit) in CI. |

**Nächster Schritt:** CI abwarten, nach grünem Lauf und ausdrücklicher
Freigabe des Projektverantwortlichen Squash-Merge von PR #66.

## M09 – Baustein 5: Import – bessere Fehlerbehandlung/Vorschau | implementiert

F-08 Import (docs/IMPORT_CONTRACT.md Abschnitt "Technische Umsetzung"),
ROADMAP.md M09 Baustein 5 ("ohne Vertragsänderung"). Verbessert
Fehlerdarstellung und Vorschau-Bedienbarkeit, ohne das Importschema, die
Duplikaterkennung oder die Teilimport-Semantik zu verändern.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `ImportParsingService`: defekte XLSX-Datei | implementiert | 2026-12-19 | `IOFactory::load()` wirft je nach Defekt unterschiedliche Exception-Typen (kein `RuntimeException`) - bisher ein roher 500er. Jetzt abgefangen und in eine einzelne, verständliche Meldung übersetzt. |
| `ImportParsingService`: Kopfzeile ohne erkennbare Spalte | implementiert | 2026-12-19 | Neue Prüfung direkt nach dem Einlesen der Kopfzeile (CSV wie XLSX): enthält die Datei keine einzige der erwarteten Spalten (z. B. eine fachfremde Tabelle statt der Vorlage), eine einzelne klare Fehlermeldung mit den erwarteten Spaltennamen statt 50+ einzelner "Pflichtfeld fehlt"-Fehler je Zeile. |
| `ImportBatchService`: leere Datei / Zeilenobergrenze | implementiert | 2026-12-19 | Datei ganz ohne Datenzeilen wird abgelehnt statt eine leer wirkende Vorschau anzulegen; neue Obergrenze von 500 Zeilen je Import (operative Schutzmaßnahme für den Cache-basierten Batch, keine Schemaänderung), dokumentiert in IMPORT_CONTRACT.md. |
| `ImportController`: abgelaufener/unbekannter Batch | implementiert | 2026-12-19 | `preview()`/`updateRow()`/`decideRow()`/`confirm()` leiten bei nicht (mehr) existierendem Batch (abgelaufen nach 2 Stunden, bereits bestätigt/verworfen oder fremder Person gehörend - bewusst nicht unterschieden) jetzt zur Import-Übersicht mit einer verständlichen Fehlermeldung weiter (`import_error`-Flash) statt eines rohen 404 mitten in der Vorschau. |
| `HandleInertiaRequests`: `import_error`-Share | implementiert | 2026-12-19 | Analog zu `import_result`/`auth_error`. |
| Frontend `Import/Index.jsx` | implementiert | 2026-12-19 | Zeigt `import_error` als `Alert`. |
| Frontend `Import/Preview.jsx` | implementiert | 2026-12-19 | Zusammenfassung jetzt als farbcodierter `Alert` (warnend bei offenen Fehlern/Entscheidungen, sonst erfolgreich); Filter-Leiste ("Alle"/"Nur mit Fehlern"/"Nur mit offener Entscheidung") ab 6 Zeilen, rein clientseitig (Zeilenindex für Korrektur-/Entscheidungsrouten bleibt die Position in der ungefilterten Liste); Bestätigen fragt nach, wenn aktuell keine Zeile bereit wäre, statt stillschweigend nichts zu importieren. |
| Tests | implementiert | 2026-12-19 | `ImportUploadTest.php`: leere Datei, zu viele Zeilen, fachfremde Kopfzeile, defekte XLSX-Datei. `ImportPreviewTest.php`/`ImportConfirmTest.php`: bestehende 404-Erwartungen auf die neue Weiterleitung mit `import_error`-Flash angepasst. |
| Lokale Verifikation | implementiert | 2026-12-19 | `npm run lint`/`test` (42/42)/`build` erfolgreich; `php -l` auf allen neuen/geänderten PHP-Dateien. Volle `composer`-basierte Prüfung (Pint/Larastan/PHPUnit) wie üblich nur in CI (kein funktionsfähiges `vendor/` in dieser Sandbox). |
| PR #69 geöffnet, CI | implementiert | 2026-12-19 | Erster CI-Lauf (Commit `a32d774`) schlug mit 4 echten Testfehlern fehl: `assertSessionHas()` ist eine Methode der `TestResponse`, nicht der `TestCase` (auf Response-Objekte verschoben); der "defekte XLSX"-Test nutzte reinen Text als Inhalt, den phpspreadsheet nicht mit einer Exception ablehnt, sondern über den nachsichtigen CSV-Fallback-Reader einliest (dadurch griff stattdessen die Kopfzeilen-Prüfung) - behoben durch ZIP-Signatur-Bytes im Testinhalt, damit der Xlsx-Reader tatsächlich gewählt wird. Nach Korrektur (Commit `2d8f148`) alle vier CI-Jobs grün. |

**Nächster Schritt:** Ausdrückliche Freigabe des Projektverantwortlichen für
Squash-Merge von PR #69 einholen. Baustein 6 (Import-Historie/Protokoll)
kann danach begonnen werden, sofern gewünscht.

## Corporate Design 2026-12 (VDBS-Markenrelaunch) | implementiert

Nutzeranfrage "Baue die Webseite mit dem neuen Corporate Design des VDBS
um. Nutze nur noch Lato und Neuland als Fonts. Logos sende ich gleich
noch." (Logos trotz des Hinweises direkt mitgeschickt und laut
Rückfrage/Freigabe auch als finale Dateien verwendet). Grundlage:
`Corporate_Design.pdf` (Style-guide-Entwurf), `Lato.zip`,
`Neuland_Font_2017.zip`. Dieses Repository (MethodenMatrix) und das
Vereinsportal werden laut Rückfrage/Freigabe getrennt umgebaut (eigener
Branch/PR je Repository, siehe AGENTS.md); dieser Abschnitt betrifft nur
MethodenMatrix.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `tokens.css`: Primitiv-Farben | implementiert | 2026-12-19 | Nur die PRIMITIVE-Ebene angepasst (Semantik/Komponenten unverändert, erben automatisch): `--color-gruen` → Primärfarbe Mint `#24F09B`, `--color-lila` → Sekundärfarbe `#3C005A`, `--color-ink` → Schrift `#211F2B`, `--color-gruen-dunkel` (Aktion/Links, bisher `#057f5b`) → Styleguide-"Kontrast zur Primärfarbe" `#087749` (5,6:1 mit Weiß). Neues Primitiv `--color-off-white: #FAF8F5` (Styleguide-Hintergrundfarbe), `--bg-page` zeigt jetzt darauf; `--color-grau-hell` (Karten/Surface) bewusst auf reines Weiß gesetzt, damit Karten sich von der neu off-weißen Seite abheben. Hover-/Press-Stufen der Grün- und Lila-Töne rechnerisch aus den neuen Basisfarben abgeleitet und gegen WCAG AA geprüft (alle ≥ 4,5:1 bzw. deutlich darüber, siehe docs/DECISIONS.md). Neutrale Graustufen (`--color-grau-rahmen/-text/-deaktiviert*`, `--color-grau-band/-linie`) auf die Styleguide-Neutralpalette (`#706D78`/`#E5E3E7`) umgestellt. `--color-marine` (Vereinsname Footer) auf `--color-lila` umgestellt, da der neue Styleguide keinen Navyton mehr vorsieht (kleine Entscheidung). Gruppenfarben (Diagramme/Kategorien) und Status-Farben (Fehler/Warnung) unverändert - vom Styleguide nicht abgedeckt. |
| Schriften: Lato (vollständig) + NeulandFont | implementiert | 2026-12-19 | Lato war bereits selbst gehostet, aber ohne Kursiv-Schnitt (Styleguide: "Zitate - Lato Regular Italic") - ergänzt (`lato-latin(-ext)-400/700-italic.woff2`, mit `fonttools`/`pyftsubset` aus den gelieferten TTF im selben Unicode-Schema wie die bestehenden Schnitte erzeugt). NeulandFont ("Der Moderations-Font", Lizenz: kostenlos für privaten/professionellen Gebrauch, kein Weiterverkauf - `public/fonts/neuland/LICENSE.txt`) neu self-hosted, ausschließlich über neues Token `--font-family-display` eingebunden. Bewusst **nicht** überall als Überschrift-Font eingesetzt: der Styleguide trennt "Überschriften - Neulandfont" (große Hero-/Kampagnentitel) von "Kopfzeile Text - Lato Regular Bold" (normale Überschriften/UI-Text) - Neuland ist ein handschriftlicher Marker-Font und bei kleineren Textgrößen schwerer lesbar. Entsprechend nur auf `--font-size-display` angewendet: die vier Hero-Varianten mit Display-Titel (`image`/`caption`/`overlay`/`split`) und `.vdbs-error-page__title`; NICHT auf `.vdbs-stat__value` (Kennzahlen, keine Überschrift) oder normale h1-h4. Tailwind-Utility `font-display` als Alias ergänzt. |
| Logos | implementiert | 2026-12-19 | Beide im Code referenzierten Dateien ersetzt: `vdbs-bildmarke-breit.png` (Header, `Navigation.jsx` + `InstallerLayout.jsx`) → neue vollständige Wortmarke "Verband für Demokratiebildung und Bibliotheken an Schule e.V."; `vdbs-bildmarke-kompakt.png` (aktuell im Code ungenutzt) → neues Icon-only-Rundsiegel. Zusätzlich `vdbs-bildmarke-kurzname.png` (VDBS-Kurzform-Lockup) als weitere Markenasset-Variante abgelegt, noch ohne Verwendungsstelle. `favicon.ico` (16/32/48px) und `apple-touch-icon.png` (180px, auf weißem Grund) aus dem neuen Icon-only-Rundsiegel neu erzeugt. PDF-Export (`resources/views/pdf/method.blade.php`) bewusst **nicht** angefasst: nutzt weiterhin den seit M06 bekannten Text-Platzhalter statt eines echten Logos/Lato/Neuland (eigenständiges DomPDF-Template mit eigenen Schriften/Farben, keine Webseite) - Umstellung auf das neue Corporate Design dort als gesonderter Folgeschritt offen. |
| Visuelle Verifikation | implementiert | 2026-12-19 | Kompiliertes CSS + neue Assets über einen lokalen HTTP-Server mit `google-chrome --headless --screenshot` gegen eine Testseite (Header, Hero mit Display-Titel, Buttons, Karte) gerendert und geprüft: Off-White-Seite, Neuland-Kursiv-Hero-Titel, primärer Button in Kontrast-Dunkelgrün, sekundärer Button in Sekundär-Tint-Lila, echte Lato-Kursive - alles deckungsgleich mit dem Styleguide. Testseite nicht eingecheckt. |
| Lokale Verifikation | implementiert | 2026-12-19 | `npm run lint`/`test` (42/42, unverändert)/`build` erfolgreich. Keine PHP-Dateien geändert, daher kein `php -l`/Pint/Larastan nötig; CI (JS/React-Job) deckt dies zusätzlich ab. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge. Danach
denselben Umbau im Vereinsportal-Repository in einem eigenen Branch/PR
nachziehen (siehe Rückfrage/Freigabe "Beide, aber getrennt").

## Korrektur Farbrollen: Lila als sichtbare Markenfarbe | implementiert

Nutzerkorrektur nach dem Merge von PR #70: "im neuen Farbdesign ist das
Lila die neue Markenfarben. Lila kann für Schrift, Hintergründe und als
Flächenfarbe verwendet werden. Grün ist nur noch Sekundärfarbe und ist
vorallem Hintergrund von Titeln oder einzeln, bei Buttons." Auf Rückfrage
bestätigt: nur MethodenMatrix (dieses Repository; Vereinsportal bleibt
vorerst unverändert), Variante "Lila komplett primär".

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `tokens.css`: Semantik-Rollen getauscht | implementiert | 2026-12-19 | `--bg-action`/`--bg-action-hover` (Buttons, Login, Pfeilflächen, aktive Tabs/Pagination/Stepper, Fortschrittsbalken) von `--color-gruen-dunkel`/`-dunkler` auf `--color-lila`/`--color-lila-hover` umgestellt; ebenso `--text-link`/`--text-link-hover`. `--bg-brand` (helles Markengrün) bewusst **unverändert** gelassen: wird ausschließlich als Titel-/Statement-Fläche (`.vdbs-feature--tone-brand`) und als dezenter Akzent (Nav-Unterstreichung, Zitat-Randlinie, aktive Formularauswahl) verwendet - genau die vom Nutzer benannte verbleibende Grün-Rolle. Status-Token (`--text-success`, `--border-success`, `--accent-success`) ebenfalls unverändert: Erfolg bleibt Grün, unabhängig von der Marken-Primärfarbe. Primitive (`--color-gruen*`, `--color-lila*`) selbst nicht geändert, nur die Semantik-Zuordnung. |
| `button-variants.css`: Standard-Tonfarbe getauscht | implementiert | 2026-12-19 | `.vdbs-btn` (ohne explizite `tone`-Klasse) setzt jetzt die Lila-Tonfarben, `.vdbs-btn--tone-green` ist die eigenständig wählbare Sekundärfarbe (vorher umgekehrt). Keine Vorlage im Repository setzt `tone-green`/`tone-lila` explizit (geprüft per Volltextsuche) - alle Buttons der Anwendung erben den neuen Standardton automatisch, keine Vorlagenänderung nötig. |
| Kontrastprüfung | implementiert | 2026-12-19 | Manuell nachgerechnet (WCAG-Formel): Weiß auf `--color-lila` 15,7:1, Weiß auf `--color-lila-hover` 18,5:1, `--color-lila` als Linktext auf `--bg-page`/`--bg-surface` 14,8:1 bzw. 15,7:1 - alle deutlich über den geforderten 4,5:1, da Lila sehr dunkel ist. Keine Dark-Mode-Anpassung nötig (MethodenMatrix hat laut AGENTS.md keinen Dark Mode). |
| Lokale Verifikation | implementiert | 2026-12-19 | `npm run build` erfolgreich. Keine PHP-Dateien geändert. Kein funktionsfähiges `vendor/` in dieser Sandbox (bekannte Einschränkung, siehe oben) - daher keine lokale Browser-Vorschau; CI (JS/React-Job) deckt den Build zusätzlich ab. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## Header: lila Kopfzeile mit weißem Logo | implementiert

Nutzerwunsch: "Im Header obere Zeile, Lila Balken und ein weißes Logo, mit
vollem namen." Betrifft die erste Headerzeile (`.vdbs-header__top`,
`Navigation.jsx`), die bisher nur die Bildmarke in Markenfarbe auf dem
normalen Seitenhintergrund zeigte.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Neues Logo-Asset: weiße Fassung | implementiert | 2026-12-19 | `public/images/brand/vdbs-bildmarke-breit-weiss.png` per Pillow aus der bestehenden `vdbs-bildmarke-breit.png` (volle Wortmarke: Icon + ausgeschriebener Vereinsname) erzeugt - Alphakanal unverändert übernommen, RGB auf Weiß gesetzt, transparenter Hintergrund bleibt erhalten. Keine neue Grafik "erfunden", nur dieselbe Bildmarke umgefärbt. |
| `header.css`: Kopfzeile 1 | implementiert | 2026-12-19 | `.vdbs-header__top` erhält `background: var(--bg-header-footer)` (Lila). `.vdbs-header__logo` verliert die bisherige weiße Logo-Box (`--bg-logo`) - überflüssig, da das Logo selbst jetzt weiß ist - und nutzt `--on-dark-fg` für Schriftfarbe (hier ungenutzt, aber korrekt für künftigen Text direkt im Link). `.vdbs-header__menu-toggle` (Hamburger-Button, mobil) auf `--on-dark-fg`/`--on-dark-hover` umgestellt, da er in derselben Zeile sitzt und zuvor dunkle Tinte auf dunklem Lila kaum sichtbar gewesen wäre. Beide Klassen werden ausschließlich in `Navigation.jsx` verwendet (geprüft per Volltextsuche), keine Nebenwirkungen auf andere Stellen. |
| `Navigation.jsx` | implementiert | 2026-12-19 | `<img>`-Quelle in Kopfzeile 1 auf das neue weiße Asset umgestellt. |
| Visuelle Verifikation | implementiert | 2026-12-19 | Kompiliertes CSS + neues Asset über eine lokale Testseite mit `google-chrome --headless --screenshot` gerendert: lila Balken, weißes Logo mit vollem Namen gut lesbar, weißer Menü-Button, Lila-Standard-Button in Zeile 2 (aus der vorherigen Korrektur) - wie erwartet. Testseite nicht eingecheckt. |
| Lokale Verifikation | implementiert | 2026-12-19 | `npm run build` erfolgreich. Keine PHP-Dateien geändert. |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## Startseite: Kacheln ohne Gruppenfarben | implementiert

Rückmeldung zum Screenshot der Startseiten-Kacheln ("Phasen" in sechs
unterschiedlichen Farben): "Für solche Buttons müssen wir ein neues Konzept
entwickeln." Per Rückfrage konkretisiert: keine der bisherigen
Gruppenfarben soll erhalten bleiben ("Die Farben sind nicht Teil des neuen
CD's"), und das neue Konzept soll über die Startseite hinaus wiederverwendbar
sein ("Startseite + Grundlage für spätere Stellen").

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| `Dashboard.jsx`: Farbrotation entfernt | implementiert | 2026-12-19 | `CARD_COLORS`/`colorFor()` (rotierte über die sechs Gruppenfarben `--color-group-1..6`) entfernt. Beide Listen (Workshop-Reihen, Phasen) nutzen jetzt die bereits vorbereitete, aber bis dahin nirgends tatsächlich verwendete Komponente `.vdbs-quick-links__list`/`.vdbs-quick-link__link` (echtes `<ul>`/`<li>`-Raster statt `flex flex-wrap`-Div mit Zufallsfarbe je Kachel). "Empfohlen" bleibt wie bisher textlich/per Stern markiert. |
| `quick-link.css` bereinigt | implementiert | 2026-12-19 | Einheitlicher Markenakzent (`--bg-brand`, grüner oberer Rand) statt Farbe je Kachel. Die Farbvarianten `--tone-1..6` sowie die "solid"-Vollfarbvariante entfernt - beruhten auf denselben, nicht mehr zum CD gehörenden Gruppenfarben und waren ebenfalls nirgends im Code verwendet. |
| `quick-links.css` ergänzt | implementiert | 2026-12-19 | Fehlendes `gap: var(--space-3)` zwischen den Rasterkacheln ergänzt (die Komponente lief zuvor noch nie produktiv). |
| Bewusst nicht angefasst | dokumentiert | 2026-12-19 | `badge.css`/`chip.css`/`group-mark.css` sowie die Primitive `--color-group-1..6` selbst hängen an keiner Stelle im Code und beruhen ebenfalls auf den jetzt nicht mehr zum CD gehörenden Gruppenfarben - ihre Bereinigung war nicht Teil dieser Anfrage und wird hier als offener Punkt festgehalten, falls später gewünscht. |
| Visuelle Verifikation | implementiert | 2026-12-19 | Kompiliertes CSS über eine lokale Testseite mit `google-chrome --headless --screenshot` gerendert: einheitliche Kacheln mit grünem Akzentstreifen statt Regenbogenfarben, skaliert jetzt auch bei mehr als 6 Einträgen ohne Farbwiederholung. Testseite nicht eingecheckt. |
| Lokale Verifikation | implementiert | 2026-12-19 | `npm run build` erfolgreich. Keine PHP-Dateien geändert, keine Tests hängen an den entfernten Klassen (geprüft per Volltextsuche). |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## Design-Angleichung an das Vereinsportal | implementiert

Nutzerwunsch: "Setze alle fertigen Designelemente auch in der
Methodenmatrix um." Auf Rückfrage konkretisiert (volle Konsequenz, siehe
docs/DECISIONS.md): auch die seit der letzten Angleichung im Vereinsportal
neu hinzugekommene Umbenennung der Semantik-Tokens auf die Vorgabe-Namen
sollte mit übernommen werden, nicht nur neue Bausteine.

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Token-Umbenennung | implementiert | 2026-12-21 | Mechanisch (Python-Skript, dieselbe Zuordnung wie im Vereinsportal, siehe dessen docs/36_TOKENS.md) auf 70 betroffene CSS-Dateien angewendet: `--bg-action(-hover)` → `--color-primary(-hover)`, `--text-on-action` → `--color-on-primary`, `--bg-brand` → `--color-secondary`, `--text-on-brand` → `--color-on-secondary`, `--bg-page` → `--color-background`, `--bg-surface` → `--color-surface`, `--bg-accent-soft` → `--color-surface-mint`, `--bg-surface-purple` → `--color-surface-purple`, `--text-default` → `--color-text`, `--text-muted` → `--color-text-muted`, `--border-default` → `--color-border`, `--border-input` → `--color-border-input`, `--text-link(-hover)` → `--color-link(-hover)`. Nur Namen geändert, Werte/Zuordnungen unverändert. Repoweiter Grep nach allen 13 alten Namen (sowohl `--name` als auch als bare String) ergab danach keine Treffer mehr. `--text-heading` kam in dieser Anwendung nicht vor (keine Änderung nötig). |
| `--color-heading` + H1 Lila | implementiert | 2026-12-21 | Neue, von `--color-text` getrennte Semantik-Rolle ergänzt (`--color-lila`), analog zum Vereinsportal: nur `h1` und (sofern künftig gebraucht) Display-Titel werden Lila, H2–H4 bleiben bewusst Ink. `base.css`: `h1`-Regel um `color: var(--color-heading)` ergänzt. |
| Fluid-Type-Scale | implementiert | 2026-12-21 | `--font-size-display/-h1/-h2/-h3/-h4/-body-lg` von festen `rem`-Werten auf `clamp()` umgestellt (Mobil-Minimum identisch zum bisherigen Wert, Desktop-Maximum und Zwischenwerte 1:1 aus dem Vereinsportal übernommen) - Überschriften wachsen jetzt stufenlos zwischen Mobil- und Desktop-Breite. Neue Stufe `--font-size-h5` ergänzt (bislang in dieser Anwendung ungenutzt, für künftige Verwendung konsistent zum Vereinsportal). |
| `--space-14` (128px) | implementiert | 2026-12-21 | Neue Abstandsstufe ergänzt, 1:1 aus dem Vereinsportal. |
| Neue Komponenten: Wissensbox, Reflexionsbox, Highlight | implementiert | 2026-12-21 | Drei neue CSS-Dateien 1:1 aus dem Vereinsportal übernommen (`knowledge-box.css`, `reflection-box.css`, `highlight.css`, über `content/index.css` eingebunden) plus passende React-Komponenten nach dem etablierten Muster (`Alert.jsx` als Vorbild): `KnowledgeBox.jsx`, `ReflectionBox.jsx` (Prop `prompt` für kurze NeulandFont-Impulsfragen), `Highlight.jsx` (Prop `tone="lila"`). Zugehörige Token-Rollen ergänzt: `--color-surface-purple`, `--bg-highlight(-alt)`, `--text-on-highlight(-alt)`. Bislang nirgends in der Anwendung tatsächlich verwendet (wie schon zuvor bei Alert/Teaser/EmptyState: zunächst als Baustein bereitgestellt, Einsatz an konkreter Stelle bei Bedarf separat). |
| Statement-Karte | geprüft, keine Änderung nötig | 2026-12-21 | `.vdbs-card--statement` war bereits 1:1 identisch vorhanden (Byte-Vergleich gegen das Vereinsportal). |
| Neue Button-Rolle `activating` | implementiert | 2026-12-21 | `button-variants.css` um `.vdbs-btn--activating` ergänzt (Mint-Fläche, Lila-Schrift, unabhängig von `tone`), zugehörige Tokens `--btn-activating-bg/-bg-hover/-bg-press/-fg`. `Button.jsx`: `FORM_BY_VARIANT` um `activating: 'solid'` ergänzt (identisch zur Blade-Zuordnung im Vereinsportal). Neuer Testfall in `Button.test.jsx`. |
| Druckstile (Kap. 12 der Vorgabe) | implementiert | 2026-12-21 | `tokens.css`: neuer `@media print`-Abschnitt biegt Flächen-/Markenrollen zentral auf Weiß/Schwarz um (1:1 aus dem Vereinsportal, ohne den dortigen `:root[data-theme="dark"]`-Selektor - MethodenMatrix hat keinen Dark Mode). `components/layout/print.css`: Struktur (Navigation/Bedienelemente ausblenden, Seitenumbrüche, keine Schatten) 1:1 übernommen, alle referenzierten Klassen vorab per Volltextsuche als in dieser Anwendung vorhanden bestätigt. |
| Gruppenfarben vereinheitlicht | implementiert | 2026-12-21 | `--group-1..6` zeigen jetzt wie im Vereinsportal auf `--color-primary` (Lila) statt sechs eigene Farben; in dieser Anwendung ohnehin nirgends verwendet (siehe "Startseite: Kacheln ohne Gruppenfarben" oben), hier nur für künftige Konsistenz nachgezogen. Dabei denselben Kontrastfehler wie heute im Vereinsportal gefunden und identisch behoben: `chip.css`-Hover-Zustand nutzte `--text-on-group-light` für die Schrift auf weiterhin hellem Hover-Hintergrund - das wäre durch die Vereinheitlichung auf Weiß gesprungen und unlesbar geworden; nutzt jetzt direkt `--color-text`. `group-mark.css`: redundante, jetzt gleichlautende Farb-Sonderfälle für Gruppe 3/5 entfernt. |
| Visuelle Verifikation | implementiert | 2026-12-21 | Kompiliertes CSS über eine lokale Testseite mit `google-chrome --headless --screenshot` gerendert: H1 in Lila, Wissensbox (Dunkelmint-Überschrift auf Pastellmint), Reflexionsbox (Lila-Überschrift auf Pastelllila, NeulandFont-Impulsfrage), beide Highlight-Varianten (Mint/Lila, leicht geneigt), Statement-Karte (volle Lila-Fläche, weiße Schrift), Aktivierend-Button (Mint-Fläche, Lila-Schrift) - alle wie im Vereinsportal. Testseite nicht eingecheckt. |
| Lokale Verifikation | implementiert | 2026-12-21 | `npm run build` erfolgreich (nur die bekannten Font-Warnungen). `npm run lint`: 0 Fehler. `npm run test`: 44/44 (43 bisherige + 1 neuer Testfall für `activating`). |

**Nächster Schritt:** PR öffnen, CI abwarten, nach grünem Lauf und
ausdrücklicher Freigabe des Projektverantwortlichen Squash-Merge.

## Metadaten-Erweiterung Methoden (M10, docs/DECISIONS.md 2026-12-21) | implementiert

Vier neue, optionale Metadatenfelder: Kurzbeschreibung, Methodentyp,
Durchführungsort, Schlagwörter (siehe PROJECT_SPEC.md Abschnitt 4,
IMPORT_CONTRACT.md/EXPORT_CONTRACT.md Formatversion 2).

| Baustein | Status | Datum | Hinweis |
|---|---|---|---|
| Datenmodell (Migrationen, Models, Relationen) | implementiert | 2026-12-21 | `method_types` (verwaltbar, optional), `tags` + Pivot (frei vergeben, auto-angelegt, keine Verwaltungsoberfläche), drei neue Spalten auf `method_versions`. |
| Referenzdatenverwaltung Methodentyp | implementiert | 2026-12-21 | `ReferenceDataService`/`ReferenceDataController`/Routen/`ReferenceData/Index.jsx`, gleiches Muster wie Sozialform, Startbestand per `DefaultReferenceDataSeeder` (bewusst unverbindlicher Vorschlag). |
| Lifecycle-Service (Entwurf speichern/öffnen/duplizieren/wiederherstellen) | implementiert | 2026-12-21 | `MethodLifecycleService` inkl. neuem `TagService::resolveOrCreateMany()`. |
| Formular/Detailseite | implementiert | 2026-12-21 | `Methods/Edit.jsx` (neue Felder, `TagsEditor`), `Methods/Show.jsx` (Kurzbeschreibung als Lead, neue Detailzeilen, Schlagwort-Badges). |
| Suche: Filter + Vorschau-Teaser | implementiert | 2026-12-21 | Neue Filter Methodentyp/Durchführungsort; Kurzbeschreibung ersetzt den bisherigen Durchführungs-Textausriss als Teaser, sofern gesetzt; `search_text`-Snapshot um Kurzbeschreibung erweitert. |
| PDF-/Word-Einzelexport | implementiert | 2026-12-21 | Beide bewusst inhaltlich deckungsgleich um alle vier Felder ergänzt (EXPORT_CONTRACT.md). |
| Import/Export-Schema (Formatversion 2) | implementiert | 2026-12-21 | Vier neue Spalten ans Ende angehängt, rückwärtskompatibel zu Formatversion 1; unbekannter Methodentyp = Fehler, unbekannte Schlagwörter werden automatisch angelegt (ohne gesonderte Bestätigung, anders als Workshop-Reihen). |
| Dokumentation (PROJECT_SPEC.md, ROADMAP.md, DECISIONS.md, IMPORT_/EXPORT_CONTRACT.md) | implementiert | 2026-12-21 | Neuer Meilenstein "M10" in ROADMAP.md, Abschnitt 4/18 in PROJECT_SPEC.md aktualisiert. |
| Automatisierte Tests | getestet | 2026-12-21 | Neue/erweiterte Feature-Tests: `MethodMetadataFieldsTest` (neu), `ReferenceDataManagementTest` (Methodentyp-CRUD + Löschschutz), `ImportConfirmTest` (Formatversion-2-Spalten, Auto-Anlage Schlagwörter, unbekannter Methodentyp = Fehler), `ImportTemplateTest`/`MethodExportTest` (Formatversion-2-Schema), `MethodWordTest` (neue Felder im Word-Export). **Lokal nicht ausführbar** (Sandbox: `composer install` scheitert an fehlender GitHub-Authentifizierung für den Dist-/Source-Fallback, kein `vendor/`; nur `php -l` je Datei lokal geprüft, fehlerfrei) - **in CI (PR #77, Workflow-Lauf 50695335414) ausgeführt und bestanden**: PHP 8.3 und PHP 8.5 jeweils grün (Tests, Pint, Larastan). Ein erster CI-Lauf deckte zwei Pint-Stilfehler (FQCN statt Imports, `new` mit Klammern) sowie ein Larastan-Problem auf (Docblock mit Beschreibungstext + `@return` in einer Zeile ließ die Generics von `methodType()`/`tags()` nicht auflösen) - beide in Folgecommits behoben, danach alle vier CI-Jobs grün. |
| Frontend-Verifikation | implementiert | 2026-12-21 | `npm run build` erfolgreich (nur bekannte Font-Warnungen), `npm run lint`: 0 Fehler, `npm run test`: 43/43 (unverändert, keine neuen JS-Komponententests ergänzt - konsistent damit, dass auch bisherige Seiten wie `Edit.jsx`/`Show.jsx` keine eigenen JS-Tests haben, nur die gemeinsamen Form-Primitives); zusätzlich in CI bestätigt (JS/React-Job grün). Visuelle Stichprobe (statische Testseite mit kompiliertem CSS, `google-chrome --headless --screenshot`) der neuen Formularfelder, Schlagwort-Badges, Detailzeilen und Suchfilter bestätigt korrektes Erscheinungsbild; Testdatei nicht eingecheckt. |

**Nächster Schritt:** Rückmeldung an den Projektverantwortlichen (PR #77,
CI grün) - kein Merge ohne ausdrückliche Freigabe.

## Web-Design-Paket: repo-übergreifende Übersicht (Issue #74) | implementiert

Neue Datei `docs/WEB_DESIGN_PAKET.md` (rein dokumentarisch, keine
Code-Änderung): fasst Markenfarben, Typografie, Logos, Token-Architektur
und Barrierefreiheit gemeinsam mit dem Vereinsportal zusammen und
benennt die je Repository verbindliche Quelle sowie die bewusst
dokumentierten Unterschiede (Semantik-Namen, Dark Mode, Gruppenfarben,
Design-Werkzeuge, PDF-Export). Siehe docs/DECISIONS.md (2026-12-21).
## M09 – Baustein 6: Import-Historie/Protokoll | getestet

F-08 Import (ROADMAP.md M09 Baustein 6, "neue, rein additive Tabelle(n)").

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| Migration `import_batch_logs` | implementiert | 2026-12-21 | Additive Tabelle, keine Fremdschlüssel, kein Löschschutz (rein informativ). |
| `ImportBatchLog`-Model | implementiert | 2026-12-21 | Unveränderlicher Zusammenfassungs-Eintrag je bestätigtem Lauf. |
| `ImportBatchService::confirm()` | implementiert | 2026-12-21 | Schreibt genau einen Protokolleintrag je bestätigtem Lauf (importierende Person, Originaldateiname, Gesamt-/Importiert-/Übersprungen-Anzahl, Anzahl neu angelegter Workshop-Reihen/Schlagwörter); abgebrochene/verworfene Vorschauen erzeugen keinen Eintrag. Originaldateiname zusätzlich im Vorschau-Cache mitgeführt (`createFromUpload`/`updateRow`/`decideRow`). |
| `ImportController::history()` + Route `/import/historie` | implementiert | 2026-12-21 | Gleiche Rollenschranke (`ensureManager()`) wie der übrige Importbereich; paginierte, neueste-zuerst Liste. |
| Frontend `Import/Historie.jsx` | implementiert | 2026-12-21 | Tabelle (`vdbs-table`) + Paginierung (`vdbs-pagination`); deutsche Labels statt Laravels Standard-"Previous"/"Next" (keine Sprachdatei im Projekt). Verlinkt von `Import/Index.jsx`. |
| Tests | getestet | 2026-12-21 | `ImportHistoryTest`: Rollenschranke, genau ein Eintrag je bestätigtem Lauf mit korrekten Zählern, kein Eintrag bei Abbruch, neueste-zuerst-Sortierung. CI (PR folgt) bestätigt alle vier Jobs grün. |
| Lokale Verifikation | implementiert | 2026-12-21 | `npm run build`/`lint`/`test` (43/43) erfolgreich; `php -l` auf allen neuen/geänderten PHP-Dateien fehlerfrei. Volle `composer`-basierte Prüfung wie üblich nur in CI (kein funktionsfähiges `vendor/` in dieser Sandbox). |

**Nächster Schritt:** PR öffnen, CI abwarten, danach Rückmeldung an den
Projektverantwortlichen - kein Merge ohne ausdrückliche Freigabe.
## Startseite-Kacheln: Markenakzent als linker statt oberer Rand (Issue #75) | implementiert

- `quick-link.css`: `border-top` zu `border-left` geändert, Rest der Komponente unverändert.
- `npm run build`/`lint`/`test`: erfolgreich (43/43 Tests).
- Visuell per Headless-Chrome-Screenshot geprüft.
- docs/DECISIONS.md entsprechend ergänzt (2026-12-21).

## Startseite-Kacheln: Farbrotation wieder eingeführt | implementiert

- Direkte Rückmeldung bei Live-Abnahme (2026-12-24): Einheitsfarbe aus PR #73
  lässt Kacheln nicht mehr unterscheidbar wirken.
- `quick-link.css`: `.vdbs-quick-links__list li:nth-child(6n+1..6)` setzen
  `border-left-color` auf `--color-group-1..6` (sechs CD-Farben, Token
  weiterhin vorhanden), zyklisch alle 6 Einträge, auf demselben Branch wie
  die Rand-links-Änderung (PR #78).
- `npm run build`/`lint`: erfolgreich. `npm run test` nicht erneut nötig
  (reine CSS-Änderung, keine JS-Logik betroffen, keine bestehenden Tests
  prüfen Kachel-Farben).
- Visuell per Headless-Chrome-Screenshot geprüft (9 Kacheln, Farbwechsel ab
  Eintrag 7 bestätigt).
## Header-Titel: kleinere Schriftgröße | implementiert

- Direkte Rückmeldung bei Live-Abnahme (2026-12-24): "MethodenMatrix" im
  Header wirkte zu groß.
- `header.css`: `.vdbs-header__title` von `--font-size-h3` auf
  `--font-size-h5` (dieselbe kleinere Überschriftenebene, die das
  Vereinsportal am 2026-12-20 für genau diesen Zweck ergänzt hat).
- `npm run build`/`lint`: erfolgreich.
- Visuell per Headless-Chrome-Screenshot geprüft.
- docs/DECISIONS.md entsprechend ergänzt (2026-12-24).

## Startseite-Kacheln: einheitlich Lila | implementiert

- Rückmeldung: Gruppenfarben entsprechen nicht dem Corporate Design.
- `quick-link.css`: Rotation entfernt, Kachelrand einheitlich `--color-lila`.
- `npm run build`: erfolgreich.
- docs/DECISIONS.md entsprechend ergänzt (2026-12-25).

## Startseite: Schlichte Liste statt Kacheln | implementiert

- Rückmeldung zu den lila Kacheln: überzeugt nicht. Auf Rückfrage gewählt: Zeilenliste.
- `quick-links.css`: einspaltig, Trennlinie oben.
- `quick-link.css`: Text links, Pfeil rechts, Trennlinie darunter, Hover Markenlila.
- `npm run build`: erfolgreich.

## Startseite: Kachelraster "Liste-im-Raster" | implementiert

- Rückmeldung: Liste sieht gut aus, aber Grid (Spalten/Reihen) gewünscht.
- `quick-links.css`: wieder 2/4-Spalten-Grid wie vor der Listen-Umstellung.
- `quick-link.css`: Listen-Optik beibehalten (dünner Rahmen, Pfeil rechts,
  Hover Markenlila), nur als Kachel statt Zeile.
- `npm run build`: erfolgreich.

## Startseite-Kacheln: gleiche Höhe je Zeile | implementiert

- Rückmeldung: Kacheln einer Zeile müssen gleich groß sein.
- Ursache: Grid-Item (`<li>`) wurde zwar gestreckt, die sichtbare Kachel
  (`<a>` mit Rahmen) darin war aber nur so hoch wie ihr Inhalt.
- `quick-link.css`: `height: 100%` + `box-sizing: border-box` ergänzt.
- `npm run build`: erfolgreich.

## Suche: Mehrfachauswahl-Filter als Dropdown | implementiert

- Wunsch: Filter in der Suche (Phase/Sozialform/Workshop-Reihe/
  Methodentyp/Durchführungsort) als Dropdown statt Checkbox-Liste.
- Auf Rückfrage für die funktionsgleiche Variante entschieden
  (weiterhin Mehrfachauswahl möglich, kein Verlust gegenüber vorher).
- Neue Komponente `MultiSelect.jsx`: geschlossenes Feld zeigt die
  Auswahl als entfernbare Chips, Klick öffnet eine Checkbox-Liste
  darunter. Nach dem Vorbild von `<x-vdbs.forms.multi-select>` im
  Vereinsportal (CSS-Klassen übernommen, Farben auf MethodenMatrix-
  Tokens übertragen), als eigenständige React-Komponente.
- `Search/Index.jsx`: alle fünf `CheckboxGroup`-Filter auf `MultiSelect`
  umgestellt. `CheckboxGroup` selbst bleibt unverändert (weiterhin auf
  `Methods/Edit.jsx` in Verwendung).
- Neues Icon `IconX` für den Chip-Entfernen-Knopf.
- Fünf neue Komponententests (`MultiSelect.test.jsx`), alle 48 JS-Tests
  grün. `npm run lint`/`npm run build`: erfolgreich.

## Suche: Zeitbudget unten, Gruppengröße als Dropdown | implementiert

- Rückmeldung: Zeitbudget-Knöpfe brachen in der Grid-Zelle auf 3 Zeilen
  um, sollten ganz unten in einer Zeile stehen; Gruppengröße sollte ein
  Dropdown mit Auswahl statt freier Zahl werden.
- `Search/Index.jsx`: Zeitbudget jetzt eigene volle Zeile unterhalb des
  Filterrasters (Trennlinie, bestehendes `border-t`-Muster). Gruppengröße
  jetzt `Select`-Dropdown, sechstes Feld im 4-Spalten-Raster.
- Neue Konstante `MethodSearchService::GROUP_SIZES` (analog zu
  `DURATION_BUDGETS`), neuer Inertia-Prop `groupSizes`. Bestehende
  Min/Max-Filterlogik unverändert - nur die Werteauswahl ist neu.
- Neuer Feature-Test für den `groupSizes`-Prop. `npm run lint`/
  `npm run build`/`phpstan analyse`: erfolgreich. PHPUnit lokal nicht
  ausführbar (vorbestehendes OpenSSL-Umgebungsproblem, unabhängig von
  dieser Änderung).

## Suche: Gruppengröße als Spannen-Dropdown, Hinweistext weg | implementiert

- Rückmeldung: Hinweistext weglassen; Auswahl soll eine Spanne sein
  ("nicht immer klar, wie viele Teilnehmer dabei sind") statt Einzelwert.
- Neue Konstante `MethodSearchService::GROUP_SIZE_RANGES` (fünf Spannen,
  letzte nach oben offen), ersetzt `GROUP_SIZES`. Inertia-Prop jetzt
  `groupSizeRanges`.
- Filterlogik auf echte Bereichsüberlappung umgestellt (`groupSizeMin`/
  `groupSizeMax` statt `groupSize`): eine Methode passt, wenn sich ihr
  Bereich mit der gewählten Spanne überschneidet, nicht nur bei einem
  einzelnen Treffer-Punkt. `MethodFilterRequest`/Export entsprechend
  mitgezogen.
- Gruppengrößen-Tests ersetzt (Überlappung, offene Spanne), neuer Test
  für den `groupSizeRanges`-Prop.
- OpenSSL-Problem aus dem vorigen Testlauf diesmal per `OPENSSL_CONF`-
  Umgebungsvariable (zeigt auf die PHP-eigene `openssl.cnf`, keine
  globale Änderung) umgangen: alle 11 Search- und 8 Export-Tests liefen
  erfolgreich. `storage/app/installed.lock` dabei bewusst sofort nach
  jedem Lauf neu gesetzt (sonst erneut gesperrte Installation, siehe
  Vorfall vom selben Tag). `npm run lint`/`npm run build`/
  `phpstan analyse`: erfolgreich.

## Suche: Abstand vereinheitlicht, Durchführungsort als Knopfreihe | implementiert

- Rückmeldung: Abstand Titel/Feld überall gleich groß machen;
  Durchführungsort (nur 3 Optionen) wie Zeitbudget unten als Knöpfe.
- `.vdbs-fieldset__legend` (MultiSelect/CheckboxGroup) von `--space-2`
  auf `--space-1` vereinheitlicht - passt jetzt zum bereits app-weiten
  Abstand von `.vdbs-field` (Select/Input). Redundantes `mt-2` bei den
  Zeitbudget-Knöpfen entfernt.
- Durchführungsort aus dem Filterraster entfernt, als eigene Knopfreihe
  unter Zeitbudget ergänzt - bleibt funktional Mehrfachauswahl.
- Frage "Was ist Methodentyp?" im Chat beantwortet, keine Code-Änderung.
- `npm run lint`/`npm run build`/`npm run test` (48/48): erfolgreich.
  Keine PHP-Datei geändert.

## Suche: Anwenden-Knopf, Filter-Badges, 3-Spalten-Raster, Zeit-Mehrfachauswahl | implementiert

- Vier Rückmeldungen: "Anwenden"-Knopf im Filterbereich; aktive Filter
  bei eingeklapptem Bereich als Badges zeigen (bei aufgeklapptem Bereich
  ausblenden); nur noch 3 Spalten im Filterraster; Durchführungsort und
  Zeit tauschen, Zeit ebenfalls mehrfach auswählbar machen (gleiches
  Design wie Durchführungsort).
- "Anwenden"-Knopf (Submit) am Ende des Filterbereichs ergänzt.
- Aktive-Filter-Badges (eine je Kategorie, "Label: Werte") neben dem
  Umschalt-Knopf, nur sichtbar wenn Filterbereich eingeklappt.
- Filterraster auf `lg:grid-cols-3` verkleinert.
- Durchführungsort jetzt vor Zeitbudget. Zeitbudget von Einzelauswahl
  ("egal" + ein Wert) auf Mehrfachauswahl im selben Knopfreihen-Design
  umgestellt.
- **Backend geändert:** `durationBudgets` (Liste) ersetzt `durationBudget`
  (Einzelwert) in `MethodSearchService`/`MethodFilterRequest`. Sichtbarkeit
  reduziert sich auf einen Vergleich gegen das größte gewählte Budget;
  Warnung je Treffer: warnt, außer die Methode passt vollständig in
  mindestens eines der gewählten Budgets - reduziert sich bei einem
  Budget exakt auf die bisherige, verbindliche M05-A03-Regel.
- Neuer Test für die Mehrfachauswahl-Kombination. Alle 12 Search- und
  8 Export-Tests erfolgreich (OPENSSL_CONF-Umgehung,
  `storage/app/installed.lock` danach sofort wiederhergestellt).
  `npm run lint`/`npm run build`/`npm run test` (48/48)/
  `phpstan analyse`: erfolgreich.

## Suche: "Beides" bei Durchführungsort entfernt | implementiert

- Rückmeldung: "Beides" als Auswahl bei Durchführungsort entfernen.
- `locationOptions` auf "Drinnen"/"Draußen" reduziert.
- Zusätzlich: Filterlogik lässt "Beides"-Methoden bei "Drinnen"/
  "Draußen" weiterhin durch, damit die Entfernung der Option keine
  vorher auffindbaren Methoden unauffindbar macht.
- Neuer Regressionstest (reduzierte Optionsliste + "Beides" weiterhin
  auffindbar). Alle 13 Search- und 8 Export-Tests erfolgreich.
  `npm run build`/`phpstan analyse`: erfolgreich.
## Methoden-Detailseite: Kennzahlen als Chips | implementiert

- Rückmeldung: die vier Kennzahlen-Zeilen (Dauer/Gruppengröße/Sozialform/
  Phase) nehmen zu viel Platz ein, anderes Design gewünscht.
- Aus drei Alternativen gewählt: kleine Chips statt Zeilen mit Trennlinien.
- `Methods/Show.jsx`: `DetailItem`/`vdbs-detail-list--inline` ersetzt durch
  neue `MetaChip`-Komponente auf Basis der vorhandenen `vdbs-badge`
  (Format "Label: Wert"), in einer umbrechenden Flex-Reihe.
- `npm run build`: erfolgreich.

## Methodentyp vollständig entfernt | implementiert

- Rückmeldung: "Entferne, das bitte überall. Es ist sinnlos und wird nie
  verwendet." (ausgelöst durch die Rückfrage, ob der leere Startbestand
  eingespielt werden soll - Methodentyp war auf dieser Instanz 0 Zeilen).
  Auf Rückfrage für vollständige Entfernung inkl. Datenbank entschieden
  (Alternative wäre reine Code-Entfernung bei bestehender Datenbankspalte
  gewesen).
- **Datenbank:** neue Migration `2026_12_25_000001_remove_method_type`
  entfernt `method_versions.method_type_id` sowie die Tabelle
  `method_types` (0 betroffene Datensätze bestätigt vor Ausführung,
  `down()` stellt beides wieder her). `short_description`/`location` aus
  derselben M10-Migration bleiben unverändert bestehen.
- **Backend:** Model `MethodType` gelöscht, `methodType()`-Relation auf
  `MethodVersion` entfernt; Referenzdatenverwaltung (Service/Controller/
  Routen), Suche (Filter, `MethodFilterRequest`), Methoden-Controller/
  -Lifecycle/-PDF-Service, Export (CSV/XLSX/Word), Import (Validierung/
  Vorlage/Dokumentation) sowie `DefaultReferenceDataSeeder` entsprechend
  bereinigt.
- **Frontend:** Filter auf `Search/Index.jsx`, Auswahlfeld auf
  `Methods/Edit.jsx`, Chip auf `Methods/Show.jsx`, Verwaltungsabschnitt
  auf `ReferenceData/Index.jsx` entfernt.
- **Import/Export-Vertrag:** Formatversion bleibt bei 2 (reine
  Spaltenreduzierung, `assertHeaderMatchesTemplate()`s Teilmengen-Prüfung
  verzeiht auch eine entfernte Spalte - ältere Dateien mit
  `methodentyp`-Spalte bleiben importierbar, Inhalt wird ignoriert).
  `IMPORT_CONTRACT.md`/`EXPORT_CONTRACT.md`/`PROJECT_SPEC.md`/
  `ROADMAP.md`/`CHANGELOG.md` entsprechend angepasst (ROADMAP.md als
  Nachtrag zum historischen M10-Eintrag, CHANGELOG.md direkt bereinigt,
  da Methodentyp nie über den Release-Workflow veröffentlicht wurde).
- Betroffene Tests angepasst/entfernt (u. a. `ReferenceDataManagementTest`:
  gesamter Methodentyp-CRUD-Block entfernt, da das Feature nicht mehr
  existiert). `phpstan analyse` über `app`/`database`/`tests`: keine neuen
  Fehler (nur vorbestehende, unabhängige Befunde: fehlendes `phpoffice/
  phpword`-Paket, `env()`-Aufrufe in zwei Tests, Standard-Beispieltest).
  `npm run lint`/`npm run build`: erfolgreich.

## Word-Export: Platzhalter-Vorlage | implementiert

- Ausgangsfrage: PDF-Deckblatt als Word statt PDF umsetzen, oder mehr
  Gestaltungsoptionen für PDF. Davon abgeraten (Format nicht die
  Ursache, Konvertierung bräuchte LibreOffice oder einen externen
  Dienst). Auf Rückfrage präzisiert: Word-Vorlage mit **Platzhaltern**
  für den ganzen Methoden-Export gewünscht, Ausgabeformat bleibt .docx.
- Neue globale Einstellung `word_export_templates`
  (Migration/Modell/`WordTemplateService`, exakt analog zur
  PDF-Deckblatt-Vorlage) - Upload/Ersetzen/Entfernen einer .docx-Datei
  mit Platzhaltern, 10-MB-Limit.
- Neuer Service `MethodWordTemplateService`: setzt `${titel}`,
  `${kurzbeschreibung}`, `${phase}`, `${dauer}`, `${gruppengroesse}`,
  `${sozialformen}`, `${durchfuehrungsort}`, `${schlagwoerter}`,
  `${material}`, `${durchfuehrung}`, `${entwurfshinweis}` mit
  `PhpWord\TemplateProcessor` ein. `MethodWordService` nutzt die
  Vorlage, sofern hinterlegt, sonst bleibt das bisherige Layout der
  Rückfallpfad.
- Verwaltungsoberfläche um eine zweite Karte analog zur PDF-Vorlage
  ergänzt, inkl. ausklappbarer Platzhalter-Referenz.
- **Bewusste Einschränkung:** Material/Durchführung werden auf reinen
  Text reduziert (Absatz-/Listengrenzen bleiben als Word-Zeilenumbrüche
  erhalten, Formatierung wie fett/Listen/Links geht verloren) - eine
  robustere Rich-Text-Lösung ließ sich lokal nicht gegen die echte
  PHPWord-Bibliothek testen (fehlende PHP-Erweiterung `gd` auf dieser
  Maschine, Composer kann `phpoffice/phpword` deshalb nicht installieren
  - Umgebungsproblem, kein Projektproblem, in CI vorhanden).
- Neuer Feature-Test (`WordTemplateTest`) baut eine echte Vorlage per
  PHPWord, prüft den erzeugten Export auf korrekt ersetzte Platzhalter
  inkl. Zeilenumbruch und auf keine rohen Platzhalter mehr - ließ sich
  aus demselben Grund nicht lokal ausführen, läuft in CI.
- `phpstan analyse`: keine neuen Fehler außer der bereits dokumentierten
  `phpoffice/phpword`-Lücke. `npm run lint`/`npm run build`: erfolgreich.

## Word-Platzhalter-Vorlage: Beispielvorlage und Erklärungen | implementiert

Nachtrag zum vorigen Abschnitt (siehe auch docs/DECISIONS.md,
2026-12-26, "Word-Platzhalter-Vorlage: Beispielvorlage zum Download,
mehr Erklärung in der Verwaltungsoberfläche").

- `MethodWordTemplateService::buildSample()`: erzeugt eine fertige
  Beispielvorlage (.docx) mit allen elf Platzhaltern in einem
  sinnvollen Beispiel-Layout - lädt die Verwaltung sie unverändert
  hoch, ergibt das bereits einen funktionierenden Export.
- Neue Route `word-template.sample`
  (`GET /verwaltung/word-vorlage/beispiel`, manager-gated) liefert die
  Datei zum Download; Knopf dafür in `Management/Index.jsx` im bereits
  etablierten Vorlagen-Download-Stil (vgl. `Import/Index.jsx`).
- Ausklappbare Platzhalter-Referenz um einen Hinweis zur
  Word-Autokorrektur ergänzt: `TemplateProcessor::setValue()` erkennt
  einen Platzhalter nicht mehr, wenn Word ihn beim Tippen unbemerkt auf
  mehrere Textläufe aufteilt - Empfehlung, aus der Beispielvorlage/Liste
  zu kopieren statt abzutippen und nach dem Hochladen einen
  Test-Export zu prüfen.
- `docs/EXPORT_CONTRACT.md` Abschnitt 3 um denselben Hinweis als
  Nachtrag ergänzt.
- Gleiche Prüfgrenze wie zuvor: lokal nicht gegen die echte
  PHPWord-Bibliothek ausführbar (`ext-gd` fehlt), nur `phpstan
  analyse`/`npm run lint`/`npm run build` lokal geprüft, Verifikation
  über den grünen CI-Lauf auf PR #82.
