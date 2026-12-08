# AGENTS.md – Verbindliche Regeln für Coding-Agenten

Diese Datei gilt für jede KI-gestützte Bearbeitung dieses Repositories
(`VDBS-e-V/methodenmatrix`). Für das Vereinsportal gilt ein eigener,
gleichlautender Arbeitsauftrag mit getrennten Freigaben, siehe
[docs/VEREINSPORTAL_REQUIREMENTS.md](docs/VEREINSPORTAL_REQUIREMENTS.md).

Alle weiteren Projektdokumente liegen im Ordner [`docs/`](docs/). Diese
Datei bleibt bewusst im Repository-Root, da Coding-Agenten `AGENTS.md`
üblicherweise dort erwarten.

## Vor jedem Auftrag lesen

1. [docs/PROJECT_SPEC.md](docs/PROJECT_SPEC.md)
2. Diese Datei (AGENTS.md)
3. [docs/ROADMAP.md](docs/ROADMAP.md)
4. [docs/DECISIONS.md](docs/DECISIONS.md)
5. [docs/PROGRESS.md](docs/PROGRESS.md)
6. die für den aktuellen Meilenstein relevanten Tests in [docs/ACCEPTANCE_TESTS.md](docs/ACCEPTANCE_TESTS.md)

## Verbindliche Arbeitsweise

- Nur den **freigegebenen Meilenstein** bearbeiten. Keine späteren Features
  vorziehen (siehe "Nach dem MVP" / "Kann-Features" in docs/PROJECT_SPEC.md).
- Innerhalb eines freigegebenen Meilensteins dürfen kleine Entscheidungen
  eigenständig getroffen werden; sie werden in docs/DECISIONS.md
  dokumentiert. Größere Entscheidungen – insbesondere Änderungen des
  Funktionsumfangs, der Sicherheitsarchitektur oder externer Verträge
  (docs/SSO_CONTRACT.md, docs/IMPORT_CONTRACT.md) – bedürfen der
  Zustimmung des Projektverantwortlichen.
- Derselbe Agent bearbeitet ggf. beide Repositories (MethodenMatrix und
  Vereinsportal), jedoch mit **getrennten Feature-Branches, Pull Requests,
  Tests und Freigaben** je Repository. Keine Kopplung über direkte Zugriffe
  auf die jeweils andere Datenbank. Portaländerungen dürfen bestehende
  Clients nicht beeinträchtigen.
- Feature-Branches und Pull Requests verwenden; **keine unaufgeforderten
  Merges oder Produktivdeployments.**
- Nach jeder abgeschlossenen Aufgabe [docs/PROGRESS.md](docs/PROGRESS.md) aktualisieren.
  Aufgabenstatus: `offen`, `in Arbeit`, `blockiert`, `implementiert`,
  `getestet`, `zur Abnahme`, `freigegeben`. Ein blockierter oder nicht
  ausgeführter Test gilt **nicht** als bestanden.
- Nach jedem Meilenstein: Testpaket, Testbericht, Commit/PR und bekannte
  Einschränkungen vorlegen. **Erst nach persönlicher Freigabe des
  Projektverantwortlichen weiterarbeiten.**
- Keine erfundenen Schnittstellen, Testergebnisse oder Bestätigungen. Wenn
  eine reale Schnittstelle (z. B. Vereinsportal) noch nicht verfügbar ist,
  das explizit so dokumentieren statt sie vorzutäuschen.
- Keine Secrets, personenbezogenen Produktionsdaten oder Backups in Git oder
  in Testberichten/Screenshots.

## Technische Leitplanken (MVP)

- Keine KI im Produkt, keine kostenpflichtigen externen Dienste, keine
  eigene lokale Benutzerverwaltung, keine Ablaufplanung, kein automatischer
  Word-/PDF-Import, kein Excel-/CSV-Export, kein Dark Mode.
- Zielsystem STRATO Shared Webspace **ohne Konsole**: Build, `composer
  install` und `npm install` laufen außerhalb des Webspace (lokal/CI); das
  Deploy-Paket enthält kompilierte Assets und `vendor/` fertig. Kein
  Node-Prozess, keine dauerhaften Worker, keine CDN-Abhängigkeit zur
  Laufzeit.
- Automatisierte Unit-, Feature-, Integrations- und Browser-E2E-Tests laufen
  in der Entwicklungsumgebung/CI, nicht auf STRATO. Auf STRATO werden reale
  browserbasierte Systemtests durchgeführt.
- Testdaten sind künstlich und ausschließlich in Testumgebungen. Keine
  Beispieldaten im ausgelieferten Installer. Test- und
  Produktivdatenbanken, Zugangsdaten, OAuth-Clients, Speicher und Sessions
  strikt trennen.

## Testdokumentation

Zu jedem Testfall erfassen: ID, Softwareversion, Commit, Umgebung,
Browser/Gerät, Testkonto/Rolle (pseudonymisiert), Voraussetzungen, Schritte,
Soll, Ist, Nachweis, Status (`bestanden`/`fehlgeschlagen`/`blockiert`/`nicht
ausgeführt`), Fehler-ID und erneuter Test nach Korrektur. Keine echten
Nutzerdaten in Nachweisen.

**Fehlerpriorität:** P0 = Datenverlust, Sicherheitsverletzung, unberechtigter
Zugriff; P1 = Kernfunktion nicht nutzbar; P2 = eingeschränkte Bedienung mit
Umweg; P3 = kosmetische Abweichung. P0/P1 und alle nicht erfüllten
verbindlichen Kriterien blockieren die Freigabe; P2/P3 nur nach
ausdrücklicher Zustimmung und nur, wenn kein verbindliches Kriterium
verletzt wird.

## Lieferumfang je Meilenstein

Quellcode, PR, aktualisierte Dokumentation, Testbericht, bekannte
Einschränkungen, Installations-/Updatepaket, Prüfsumme,
Installationsanleitung und persönliche Freigabe. Vollständiger
Regressionstest aller bis dahin freigegebenen Kernfunktionen.

## Sprache

Deutsch dokumentieren; technische Bezeichner (Variablen, Klassen, Routen,
Spaltennamen) auf Englisch.
