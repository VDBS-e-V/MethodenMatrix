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
  Einstellungen (secret-geschützter Update-Assistent unter `/update`,
  `app/Http/Controllers/Update`, erst M08) - vollständig getrennt vom
  Portal-Login, daher bewusst kein Teil der normalen Navigation.

Nur für Verwaltungsrollen (`RoleAuthorizer::ACCESS_MANAGE`) erreichbar.

**Konsolidierter Verwaltungsbereich:** „Verwaltung" ist der einzige
Navigationspunkt für Verwaltungsrollen (`Navigation.jsx`, vormals drei
getrennte Links „Verwaltung"/„Referenzdaten verwalten"/„Import"). Diese
Übersicht sowie die Methoden-/Entwürfe-/Archiv-Listen (`Methods`-Modul)
und die Referenzdaten-/Import-Seiten (`ReferenceData`-/`Import`-Modul)
teilen sich eine gemeinsame Reiterleiste (`resources/js/Components/
AdminTabs.jsx`), damit sie als ein zusammenhängender Bereich statt als
lose verlinkte Einzelseiten erscheinen (siehe docs/DECISIONS.md). Die
Übersicht bietet zusätzlich eine direkte „+ Neue Methode"-Aktion (ruft
dieselbe `methods.store`-Route wie `Methods/Index.jsx` auf), damit der
Erstellungsprozess für neue Methoden nicht erst über den Umweg der
Methoden-Liste gefunden werden muss.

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
