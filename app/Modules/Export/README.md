# Modul: Export

F-11 Export (M09, PROJECT_SPEC.md Abschnitt 12, docs/EXPORT_CONTRACT.md):
Spiegelbild zu F-08 Import. Auf ausdrückliche Beauftragung des
Projektverantwortlichen vorgezogen - ursprünglich war Excel-/CSV-Export
als MVP-Leitplanke ausgeschlossen (siehe docs/DECISIONS.md, 2026-12-17).

**Erster Baustein (dieser PR):** Excel-/CSV-Export der aktuell sichtbaren/
gefilterten Methodenliste (`GET /export/methoden?format=xlsx|csv` plus
dieselben Query-Parameter wie `/suche`). Gleiche Zugriffsschwelle wie die
Suche (`RoleAuthorizer::ACCESS_READ`), **nicht** Verwaltungsrolle wie
Import - Export gibt nur preis, was über Suche/Methodenübersicht ohnehin
einsehbar ist.

Nutzt dieselbe Filter-/Sichtbarkeitslogik wie die Suche
(`MethodSearchService::filteredQuery()`) statt einer eigenen Query, damit
Export und Suchergebnis nicht auseinanderlaufen können. Spaltenschema
identisch zu `ImportTemplateService::COLUMNS` (Rückimport-fähig), siehe
`MethodExportService`.

**Noch nicht Teil dieser PR** (folgen als eigene Bausteine, siehe
docs/ROADMAP.md M09): Sammel-PDF (Mehrfachauswahl), Word-Export (.docx).
