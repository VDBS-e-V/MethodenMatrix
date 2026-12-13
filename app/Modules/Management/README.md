# Modul: Management

F-05 Verwaltung (M04, PROJECT_SPEC.md Abschnitt 6, docs/ROADMAP.md M04:
"Zentrale Verwaltungsübersicht, Methoden- und Entwurfslisten,
Schnellaktionen; direkte Editieraktionen").

Dieses Modul fasst **nur die reine Übersichts-/Navigationsschicht**
zusammen (`/verwaltung`, `/verwaltung/archiv`) und aggregiert dafür
Zahlen aus den jeweils fachlich zuständigen Modulen (`Methods`,
`ReferenceData`). Es enthält absichtlich keine eigene Geschäftslogik:
alle Aktionen (archivieren/wiederherstellen/endgültig löschen,
Entwurf verwerfen, Reihen/Phasen verwalten) rufen weiterhin die bereits
bestehenden Routen von `MethodController` bzw. `ReferenceDataController`/
`WorkshopSeriesController` auf.

Ausdrücklich **nicht** Teil dieses Moduls (siehe PROJECT_SPEC.md Abschnitt
6 "Administration zusätzlich" und docs/ROADMAP.md):

- Import-Unterseite (F-08, eigenes Modul `Import`, erst M07).
- Systemübersicht, Updates, Backup, Systemprotokoll, technische
  Einstellungen (eigenes Modul `Operations`, erst M08).

Nur für Verwaltungsrollen (`RoleAuthorizer::ACCESS_MANAGE`) erreichbar.

- **Verwaltungsübersicht** (`/verwaltung`): Anzahl veröffentlichter/
  nicht-archivierter Methoden, Anzahl sichtbarer Entwürfe (eigene bzw.
  alle für Administration, exakt dieselbe Sichtbarkeitslogik wie
  `MethodController::drafts()`), Anzahl Workshop-Reihen, Anzahl Phasen,
  Schnellzugriffe auf die Unterseiten sowie eine "zuletzt bearbeitet"-
  Liste (laut PROJECT_SPEC.md Abschnitt 6 ausdrücklich ein Vorschlag,
  keine verbindliche Anforderung).
- **Archivierte Methoden** (`/verwaltung/archiv`): Liste mit
  Wiederherstellen- und endgültig-Löschen-Aktionen (ruft
  `MethodController::unarchive()`/`destroy()`), da archivierte Methoden
  in keiner anderen bestehenden Liste auftauchen
  (`Method::scopeNotArchived()` blendet sie überall sonst aus, PROJECT_SPEC.md
  Abschnitt 6: "archivierte Methoden nicht in regulärer Suche").
