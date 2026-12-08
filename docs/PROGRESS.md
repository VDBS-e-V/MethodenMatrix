# PROGRESS.md – Entwicklungsfortschritt und Freigaben

Status je Aufgabe: `offen`, `in Arbeit`, `blockiert`, `implementiert`,
`getestet`, `zur Abnahme`, `freigegeben`.

## M01 – Technisches Grundgerüst | 0.1.0

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| M01.1 – Repository, Dokumentation, CI | in Arbeit | 2026-12-08 | Dokumentationspaket aus Planung 0.6 übernommen und nach `docs/` strukturiert; CI-Workflow und Lockfiles folgen zusammen mit M01.3. |
| M01.2 – Hosting-Annahmen und Versionswahl | offen | | Kein realer STRATO-Zugang verfügbar; Annahmen werden dokumentiert und müssen vor Produktivbetrieb real verifiziert werden (O01/O02). |
| M01.3 – Anwendungsstruktur | getestet | 2026-12-08 | Laravel/Inertia/React-Grundgerüst (composer.json/package.json ohne lokalen `composer install`, da Packagist in der Agent-Sandbox weiterhin blockiert ist – Projektverantwortlicher hat sich gegen Freischaltung entschieden, siehe Chatverlauf). Module-Platzhalter (Methods, ReferenceData, Search, Auth, Files, Import, Operations), horizontale Navigation mit mobiler Variante, öffentliche Informationsseite, zentrale Fehlerseite (403/404/419/429/500/503 über eine Inertia-Komponente), Design-Tokens (Tailwind). **Verifikationsstatus:** Erster CI-Lauf (`.github/workflows/ci.yml`) deckte auf, dass die ursprüngliche Versionswahl `laravel/framework ^11.0` wegen Composers neuer Security-Advisory-Policy nicht mehr installierbar war (siehe DECISIONS.md) – korrigiert auf `^12.0`. Nach drei weiteren Korrekturrunden (Pint-Codestyle in bootstrap/app.php und bootstrap/providers.php; `withoutVite()` in tests/TestCase.php wegen fehlendem Vite-Manifest im PHP-Testjob) läuft CI jetzt vollständig grün: `composer install`, Pint, Larastan und `php artisan test` (PHP-Job) sowie `npm ci`, ESLint und `npm run build` (JS-Job) – GitHub-Actions-Run [45d8bdf](https://github.com/VDBS-e-V/MethodenMatrix/actions/runs/48076168285). Damit ist M01.3 erstmals real (nicht nur syntaktisch) verifiziert. Offen bleibt weiterhin die reale Verifikation auf dem tatsächlichen STRATO-Zielsystem (O01/O02, folgt mit M01.5). |
| M01.4 – Installer | offen | | |
| M01.5 – Paket und Bereitstellung | offen | | |

## Freigaben

| Meilenstein | Freigegeben am | Von |
|---|---|---|
| – | – | – |

Noch keine Meilenstein-Freigabe erteilt.
