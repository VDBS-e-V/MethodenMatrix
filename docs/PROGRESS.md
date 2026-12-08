# PROGRESS.md – Entwicklungsfortschritt und Freigaben

Status je Aufgabe: `offen`, `in Arbeit`, `blockiert`, `implementiert`,
`getestet`, `zur Abnahme`, `freigegeben`.

## M01 – Technisches Grundgerüst | 0.1.0

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| M01.1 – Repository, Dokumentation, CI | in Arbeit | 2026-12-08 | Dokumentationspaket aus Planung 0.6 übernommen und nach `docs/` strukturiert; CI-Workflow und Lockfiles folgen zusammen mit M01.3. |
| M01.2 – Hosting-Annahmen und Versionswahl | offen | | Kein realer STRATO-Zugang verfügbar; Annahmen werden dokumentiert und müssen vor Produktivbetrieb real verifiziert werden (O01/O02). |
| M01.3 – Anwendungsstruktur | blockiert | 2026-12-08 | Entwicklungsumgebung des Agenten blockiert ausgehende HTTPS-Verbindungen zu `repo.packagist.org` (Policy-403); `composer create-project`/`composer install` dadurch nicht ausführbar. npm-Registry und GitHub sind erreichbar. Warten auf Freischaltung durch Projektverantwortliche/n (vermutlich Admin-Einstellungen → Capabilities bei Team-/Enterprise-Organisation). |
| M01.4 – Installer | offen | | |
| M01.5 – Paket und Bereitstellung | offen | | |

## Freigaben

| Meilenstein | Freigegeben am | Von |
|---|---|---|
| – | – | – |

Noch keine Meilenstein-Freigabe erteilt.
