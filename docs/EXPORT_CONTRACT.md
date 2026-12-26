# EXPORT_CONTRACT.md – Exportschema (F-11, M09)

Relevant für M09. Auf ausdrückliche Beauftragung des
Projektverantwortlichen vorgezogen (siehe docs/DECISIONS.md, 2026-12-17,
"M09 (Import-/Export-Erweiterung)"); externer Vertrag im Sinne von
AGENTS.md - Änderungen bedürfen erneuter Zustimmung des
Projektverantwortlichen.

## Grundsätze

Drei unabhängige Export-Bausteine, siehe PROJECT_SPEC.md Abschnitt 12
(F-11):

1. Excel-/CSV-Export einer Methodenliste.
2. Sammel-PDF mehrerer ausgewählter Methoden.
3. Word-Export (.docx) einer Einzelmethode.

Alle drei respektieren das bestehende Rollenmodell (F-10): exportiert
wird ausschließlich, worauf die anfragende Person ohnehin lesend Zugriff
hat (veröffentlichte Methoden für alle Rollen mit Inhaltszugriff, eigene
bzw. bei entsprechender Rolle fremde Entwürfe zusätzlich für
Verwaltungsrollen - identisch zur bestehenden Sichtbarkeitslogik von
Suche/Übersicht). Kein Export über eine Rolle hinaus, die der
Anfragenden nicht ohnehin zusteht.

## 1. Excel-/CSV-Export (Methodenliste)

Exportiert die aktuell sichtbare/gefilterte Methodenliste (gleiche
Filterlogik wie Suche bzw. Methodenübersicht) als `.xlsx` oder `.csv`,
wählbar durch die exportierende Person.

**Schema (identisch zu IMPORT_CONTRACT.md, damit rückimportierbar):**
`titel`, `material`, `durchfuehrung`, `dauer_min`, `dauer_max`,
`gruppengroesse_min`, `gruppengroesse_max`, `gruppengroesse_unbegrenzt`,
`sozialformen`, `phase`, `workshop_reihen`, `kurzbeschreibung`,
`durchfuehrungsort`, `schlagwoerter`. Formatversion `2` (M10,
docs/DECISIONS.md 2026-12-21, siehe IMPORT_CONTRACT.md für die neuen
Spalten sowie die am 2026-12-25 wieder entfernte Spalte `methodentyp`),
gleiche Konvention wie beim Import (Infoblatt/Kommentarzelle in XLSX,
auskommentierte erste Zeile in CSV).
CSV: UTF-8 mit BOM, Komma als Feldtrennzeichen, Mehrfachwerte mit
Semikolon (siehe IMPORT_CONTRACT.md).

Zusätzlich, nur im Export (nicht Teil des Importschemas, da rein
informativ und beim Reimport ignoriert): `status` (`Entwurf` /
`Veröffentlicht`), `zuletzt_geaendert` (ISO-8601).

Vier der in PROJECT_SPEC.md Abschnitt 18 ("Langfristige Erweiterungen")
genannten Felder (Kurzbeschreibung, Methodentyp, Durchführungsort,
Schlagwörter) wurden per separater, ausdrücklicher Entscheidung des
Projektverantwortlichen vorgezogen und waren seit Formatversion 2 (M10,
docs/DECISIONS.md 2026-12-21) Teil dieses Schemas; Methodentyp wurde am
2026-12-25 auf ausdrücklichen Wunsch wieder vollständig entfernt (siehe
docs/DECISIONS.md), die übrigen drei bleiben bestehen (siehe oben).
**Keine** weiteren, noch nicht eingeführten Abschnitt-18-Felder
vorwegnehmen (Autor/Quelle, Lizenz, Schwierigkeitsgrad, ...) - erst nach
eigener, separater Entscheidung zur Einführung.

HTML-Felder (`material`, `durchfuehrung`) werden als bereinigtes HTML
(gleiche Allowlist wie Editor/Import) in die Zelle geschrieben, nicht als
Klartext ohne Formatierung - symmetrisch zum Import.

## 2. Sammel-PDF

Mehrfachauswahl auf der Methodenübersicht (Checkboxen je Zeile).
Erzeugt ein PDF je ausgewählter Methode über den bestehenden
`MethodPdfService` (F-06) und fügt die Einzel-PDFs mit `setasign/fpdi`
(bereits Abhängigkeit) zu einem Gesamtdokument zusammen, in der
Reihenfolge der Auswahl. Entwürfe werden wie beim bestehenden
Einzel-PDF deutlich als Entwurf markiert; eine Mischung aus
veröffentlichten und Entwurfs-Ständen in einem Sammel-PDF ist zulässig.
Bricht eine einzelne Methode beim Rendern ab, wird das für diese Methode
im Ergebnis vermerkt statt den gesamten Sammel-PDF-Vorgang abzubrechen
(konsistent zum zeilenweisen Teilimport bei F-08).

## 3. Word-Export (.docx)

Einzelmethode als `.docx`, inhaltlich deckungsgleich zum Einzel-PDF
(F-06): alle MVP-Felder, Phase und (seit M10) die optionalen Metadaten
Kurzbeschreibung/Durchführungsort/Schlagwörter, keine Workshop-Reihen,
Bilder/Tabellen/Formatierungen übernehmen, Entwurf deutlich markiert.
**Kein**
QR-Code (ergibt in einem bearbeitbaren Format keinen Sinn) und **kein**
automatisches Einbetten von PDF-Anhängen als Seiten (anders als beim
PDF-Export) - Anhänge bleiben separat herunterladbar.

**Word-Platzhalter-Vorlage** (2026-12-26, auf ausdrücklichen Wunsch des
Projektverantwortlichen ergänzt, siehe docs/DECISIONS.md): Alternativ zum
vorstehenden, fest aufgebauten Layout kann die Verwaltung unter
`/verwaltung` eine einzelne, global gültige .docx-Datei mit Platzhaltern
hinterlegen (ersetzt bei erneutem Upload die vorherige, kein Verlauf -
gleiches Prinzip wie die PDF-Deckblatt-Vorlage in Abschnitt 4). Ist eine
solche Vorlage hinterlegt, bestimmt **ausschließlich** sie Layout und
Positionierung des Word-Exports; ohne hinterlegte Vorlage gilt weiterhin
das oben beschriebene Layout. Verfügbare Platzhalter: `${titel}`,
`${kurzbeschreibung}`, `${phase}`, `${dauer}`, `${gruppengroesse}`,
`${sozialformen}`, `${durchfuehrungsort}`, `${schlagwoerter}`,
`${material}`, `${durchfuehrung}`, `${entwurfshinweis}` (siehe
Management/Index.jsx für die Dokumentation in der Verwaltungsoberfläche
selbst). Jeder Platzhalter darf mehrfach, einmal oder gar nicht in der
Vorlage vorkommen. **Bewusste Einschränkung:** `material`/`durchfuehrung`
werden dabei auf reinen Text reduziert (Absatz-/Listenumbrüche bleiben
als Zeilenumbrüche erhalten, Formatierung wie fett/Listen/Links geht
verloren) - anders als im oben beschriebenen Standardlayout, das über
`Html::addHtml()` echtes Rich Text überträgt.

Nachtrag (2026-12-26, auf ausdrücklichen Wunsch des
Projektverantwortlichen ergänzt): In der Verwaltungsoberfläche steht
zusätzlich eine generierte Beispielvorlage zum Download bereit
(`MethodWordTemplateService::buildSample()`, Route
`word-template.sample`) - alle Platzhalter bereits in einem sinnvollen
Beispiel-Layout, sodass sie nicht von Hand abgetippt werden müssen.
Grund: Word-Autokorrektur bzw. ein Formatwechsel mitten im Tippen kann
einen Platzhalter unbemerkt auf mehrere XML-Textläufe aufteilen - die
`TemplateProcessor`-Ersetzung arbeitet auf dem rohen XML und erkennt den
so aufgeteilten Platzhalter dann nicht mehr (er bleibt unverändert im
Export stehen, kein Fehler, aber auch keine Ersetzung). Beim Kopieren aus
der Beispielvorlage oder der Platzhalter-Liste in der
Verwaltungsoberfläche tritt das nicht auf. Die Verwaltungsoberfläche
weist auf dieses Risiko sowie auf einen empfohlenen Test-Export nach dem
Hochladen hin.

## 4. PDF-Deckblatt-Vorlage

Nachträgliche Ergänzung (2026-12-18, siehe docs/DECISIONS.md): Die
Verwaltung kann unter `/verwaltung` eine einzelne, global gültige PDF-Datei
als Deckblatt hinterlegen (ersetzt bei erneutem Upload die vorherige, kein
Verlauf). Ist eine Vorlage hinterlegt, wird sie **sowohl** dem
Einzel-PDF (F-06, inkl. Entwurfsvorschau) **als auch** dem Sammel-PDF
(Abschnitt 2) als erste Seite(n) vorangestellt - im Sammel-PDF genau
einmal für das Gesamtdokument, nicht je enthaltener Methode. Betrifft nur
PDF-Exporte, nicht den Word-Export (Abschnitt 3).

## Technische Umsetzung

- Excel/CSV: `phpoffice/phpspreadsheet` (bereits Abhängigkeit, auch für
  F-08 Import genutzt).
- Sammel-PDF: `setasign/fpdi` + `setasign/fpdi-fpdf` (bereits
  Abhängigkeit, auch für F-07 PDF-Anhang-Integration genutzt).
- Word-Export: `phpoffice/phpword` (MIT-Lizenz) - **neue** Abhängigkeit,
  wird mit dem jeweiligen PR ergänzt.

## Nicht Teil dieses Vertrags

- Export von Anhängen/Bildern als eigene Dateien (nur die drei oben
  genannten Formate).
- Export archivierter Methoden.
- Geplante/terminierte bzw. automatisierte Exporte (kein Scheduling).
