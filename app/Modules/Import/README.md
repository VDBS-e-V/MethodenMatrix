# Modul: Import

F-08 Methodenimport (M07, PROJECT_SPEC.md Abschnitt 9, docs/IMPORT_CONTRACT.md):
Excel-(.xlsx)- und CSV-Import, der ausschließlich **neue Entwürfe**
erzeugt - bestehende Methoden werden nie verändert. Nur für
Verwaltungsrollen (`RoleAuthorizer::ACCESS_MANAGE`) erreichbar.

**Erste Unterfeature-PR (siehe docs/PROGRESS.md M07):** Grundgerüst,
Vorlage- und Dokumentations-Downloads (`/import`, `/import/vorlage.xlsx`,
`/import/vorlage.csv`, `/import/dokumentation.pdf`,
`/import/dokumentation.md`). Schema, Trennzeichen, HTML-Allowlist,
Titelvergleichsalgorithmus, Teilimport-Verhalten und Formatversion final
entschieden (siehe docs/DECISIONS.md, 2026-12-13, "M07 (Import, O14)").

Vorlage (`ImportTemplateService`) und Dokumentation
(`ImportDocumentationService`/`ImportDocumentationPdfService`) nutzen
dieselben, zur Laufzeit aus dem System gelesenen Referenzdaten (Phasen,
Sozialformen, Workshop-Reihen), damit sie nicht veralten.

Noch **nicht** Teil dieser PR (folgt als eigene, kleinere Ergänzung):
Datei-Upload, Vorschau/Validierung/Korrektur, Duplikaterkennung
(Titelvergleich), automatische Anlage unbekannter Workshop-Reihen und die
eigentliche, transaktionale Importausführung.
