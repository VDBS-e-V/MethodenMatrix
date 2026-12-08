# PROGRESS.md – Entwicklungsfortschritt und Freigaben

Status je Aufgabe: `offen`, `in Arbeit`, `blockiert`, `implementiert`,
`getestet`, `zur Abnahme`, `freigegeben`.

## M01 – Technisches Grundgerüst | 0.1.0

| Aufgabe | Status | Datum | Notiz |
|---|---|---|---|
| M01.1 – Repository, Dokumentation, CI | in Arbeit | 2026-12-08 | Dokumentationspaket aus Planung 0.6 übernommen und nach `docs/` strukturiert; CI-Workflow und Lockfiles folgen zusammen mit M01.3. |
| M01.2 – Hosting-Annahmen und Versionswahl | offen | | Kein realer STRATO-Zugang verfügbar; Annahmen werden dokumentiert und müssen vor Produktivbetrieb real verifiziert werden (O01/O02). |
| M01.3 – Anwendungsstruktur | implementiert | 2026-12-08 | Laravel-11/Inertia/React-Grundgerüst von Hand angelegt (composer.json/package.json ohne lokalen `composer install`, da Packagist in der Agent-Sandbox weiterhin blockiert ist – Projektverantwortlicher hat sich gegen Freischaltung entschieden, siehe Chatverlauf). Module-Platzhalter (Methods, ReferenceData, Search, Auth, Files, Import, Operations), horizontale Navigation mit mobiler Variante, öffentliche Informationsseite, zentrale Fehlerseite (403/404/419/429/500/503 über eine Inertia-Komponente), Design-Tokens (Tailwind). **Verifikationsstatus:** PHP nur mit `php -l` syntaxgeprüft (nicht mit PHPUnit/Pint/Larastan getestet). JS/React lokal mit `npm run build` und `npm run lint` erfolgreich geprüft. Vollständige PHP-seitige Verifikation (Tests, Pint, Larastan, `composer.lock`) folgt mit dem ersten CI-Lauf (`.github/workflows/ci.yml`) nach dem Push. Siehe DECISIONS.md für Versionswahl (O02). |
| M01.4 – Installer | offen | | |
| M01.5 – Paket und Bereitstellung | offen | | |

## Freigaben

| Meilenstein | Freigegeben am | Von |
|---|---|---|
| – | – | – |

Noch keine Meilenstein-Freigabe erteilt.
