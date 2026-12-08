# PROGRESS.md – Entwicklungsfortschritt und Freigaben

Status je Aufgabe: `offen`, `in Arbeit`, `blockiert`, `implementiert`,
`getestet`, `zur Abnahme`, `freigegeben`.

## M01 – Technisches Grundgerüst | 0.1.0

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| M01.1 – Repository, Dokumentation, CI | in Arbeit | 2026-12-08 | Dokumentationspaket aus Planung 0.6 übernommen und nach `docs/` strukturiert; CI-Workflow und Lockfiles folgen zusammen mit M01.3. |
| M01.2 – Hosting-Annahmen und Versionswahl | offen | | Kein realer STRATO-Zugang verfügbar; Annahmen werden dokumentiert und müssen vor Produktivbetrieb real verifiziert werden (O01/O02). |
| M01.3 – Anwendungsstruktur | getestet | 2026-12-08 | Laravel/Inertia/React-Grundgerüst (composer.json/package.json ohne lokalen `composer install`, da Packagist in der Agent-Sandbox weiterhin blockiert ist – Projektverantwortlicher hat sich gegen Freischaltung entschieden, siehe Chatverlauf). Module-Platzhalter (Methods, ReferenceData, Search, Auth, Files, Import, Operations), horizontale Navigation mit mobiler Variante, öffentliche Informationsseite, zentrale Fehlerseite (403/404/419/429/500/503 über eine Inertia-Komponente), Design-Tokens (Tailwind). **Verifikationsstatus:** Erster CI-Lauf (`.github/workflows/ci.yml`) deckte auf, dass die ursprüngliche Versionswahl `laravel/framework ^11.0` wegen Composers neuer Security-Advisory-Policy nicht mehr installierbar war (siehe DECISIONS.md) – korrigiert auf `^12.0`. Nach drei weiteren Korrekturrunden (Pint-Codestyle in bootstrap/app.php und bootstrap/providers.php; `withoutVite()` in tests/TestCase.php wegen fehlendem Vite-Manifest im PHP-Testjob) läuft CI jetzt vollständig grün: `composer install`, Pint, Larastan und `php artisan test` (PHP-Job) sowie `npm ci`, ESLint und `npm run build` (JS-Job) – GitHub-Actions-Run [45d8bdf](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48076168285). Damit ist M01.3 erstmals real (nicht nur syntaktisch) verifiziert. Offen bleibt weiterhin die reale Verifikation auf dem tatsächlichen STRATO-Zielsystem (O01/O02, folgt mit M01.5). |
| M01.4 – Installer | implementiert | 2026-12-08 | Browser-Installer unter `/install`: Setup-Geheimnis (storage/app/install-secret.txt, außerhalb des Webroots), technische Systemprüfung (PHP-Version/Erweiterungen/Schreibrechte), Anwendungs-URL/Produktivmodus + DB-Konfiguration mit echtem PDO-Verbindungstest vor dem Speichern, Migrationen inkl. Standard-Phasen/-Sozialformen (F-09, keine Beispielmethoden), optionale Vereinsportal-Grundkonfiguration (echte OIDC-Anbindung erst M02), danach dauerhafte Sperre (`storage/app/installed.lock`, keine erneute Initialisierung). `.env`/`APP_KEY` werden bei einem frischen STRATO-Upload ohne Konsole automatisch vor dem ersten Laravel-Boot angelegt (`public/index.php` → `EnvironmentBootstrapper`). **Verifikationsstatus:** CI vollständig grün bestätigt (Commit `b8d318e`, Lauf [48081292200](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48081292200)): `php-tests` (Composer-Install inkl. Security-Advisories, Pint, Larastan, PHPUnit – inkl. `tests/Feature/InstallerTest.php` gegen einen echten MySQL-8.0-Service in CI für den Datenbank-Verbindungstest M01-A02) und `js-build` (`npm ci`/Lint/Build) jeweils erfolgreich. Zwei Nacharbeiten aus der ersten Implementierung sind darin enthalten: Entfernen eines `DB::purge()`-Aufrufs in `runMigrate()`, der in Tests die von `RefreshDatabase` verwaltete sqlite-`:memory:`-Verbindung zerstört hat (in Produktion ohnehin unnötig, da Konfigurations- und Migrationsschritt bewusst getrennte HTTP-Anfragen sind), sowie die Anpassung von `PublicPageTest` an das neue Verhalten von `InstallerGate` (unkonfigurierte Anwendung leitet jede Anfrage auf `/install` um; der Test simuliert daher eine bereits abgeschlossene Installation). Der Ablauf "Konfiguration speichern → nächste Anfrage liest neue `.env`" ist laut ACCEPTANCE_TESTS.md als realer Systemtest (M01-S01/S02) auf STRATO vorgesehen, nicht automatisiert testbar (Begründung in `tests/Feature/InstallerTest.php`). |
| M01.5 – Paket und Bereitstellung | offen | | |

## Freigaben

| Meilenstein | Freigegeben am | Von |
|---|---|---|
| – | – | – |

Noch keine Meilenstein-Freigabe erteilt.
