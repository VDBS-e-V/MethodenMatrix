# IMPORT_CONTRACT.md – Importschema (F-08)

Relevant für M07. Alle zuvor unter O14 offenen Punkte sind vor
M07-Umsetzung final festgelegt (siehe docs/DECISIONS.md, 2026-12-13,
"M07 (Import, O14)").

## Grundsätze

Excel `.xlsx` und CSV, eine Zeile pro Methode, **nur neue Entwürfe, kein
Update bestehender Methoden**. Vorlage und sehr ausführliche
Importdokumentation als PDF und Markdown direkt auf der Importseite
herunterladbar; aktuelle Phasen, Sozialformen und Reihen aus dem System
berücksichtigen.

## Schema (final)

`titel`, `material`, `durchfuehrung`, `dauer_min`, `dauer_max`,
`gruppengroesse_min`, `gruppengroesse_max`, `gruppengroesse_unbegrenzt`,
`sozialformen`, `phase`, `workshop_reihen`, `kurzbeschreibung`,
`methodentyp`, `durchfuehrungsort`, `schlagwoerter`,
`material_nicht_erforderlich`. Formatversion `3` (zuletzt
docs/DECISIONS.md 2026-12-26 "Import: material_nicht_erforderlich" -
die zuletzt genannte Spalte kam mit dieser Formatversion hinzu; davor
Formatversion 2, M10, docs/DECISIONS.md 2026-12-21 "Metadaten-Erweiterung
Methoden"). Jede Formatversion ist rückwärtskompatibel zu älteren
heruntergeladenen Vorlagen - neu hinzugekommene Felder bleiben dabei
einfach leer, in XLSX als Infoblatt/Kommentarzelle, in CSV als
auskommentierte erste Zeile (`# format_version=3`, beim Einlesen
übersprungen).

Mehrfachwerte (`sozialformen`, `workshop_reihen`, `schlagwoerter`) mit
Semikolon innerhalb eines Felds. CSV: UTF-8 mit BOM, **Komma** als
Feldtrennzeichen (RFC 4180, Anführungszeichen bei Komma/Zeilenumbruch im
Feld) - bewusst nicht Semikolon, da das sonst mit dem
Mehrfachwerte-Trennzeichen kollidieren würde.

**Die vier neuen Spalten** (M10, optionale Metadaten, keine der sechs
fachlichen Pflichtfelder aus PROJECT_SPEC.md Abschnitt 4):

- `kurzbeschreibung`: Klartext ohne HTML, maximal 300 Zeichen.
- `methodentyp`: genau ein Name aus der aktuellen, verwaltbaren
  Methodentyp-Liste (analog zu `phase`) - unbekannter Wert ist ein
  Fehler, keine automatische Neuanlage (anders als bei
  `workshop_reihen`/`schlagwoerter`).
- `durchfuehrungsort`: einer von `drinnen`/`draußen`/`beides`
  (Groß-/Kleinschreibung wird ignoriert), leer = keine Angabe.
- `schlagwoerter`: Mehrfachwert, beliebige Namen - unbekannte Schlagwörter
  werden **ohne** gesonderte Bestätigung automatisch angelegt (anders als
  bei `workshop_reihen`, da Schlagwörter keine eigene
  Verwaltungsoberfläche mit Lösch-/Umbenennungsworkflow haben, siehe
  docs/DECISIONS.md).

**Die fünfzehnte Spalte** (Formatversion 3, ebenfalls optionale Metadaten):

- `material_nicht_erforderlich`: `ja`/`nein` (leer = `nein`), entspricht
  dem gleichnamigen Schalter im Methoden-Editor. Bei `ja` wird ein
  trotzdem ausgefülltes `material`-Feld beim Import ignoriert statt
  einen Fehler zu erzeugen - analog zu `gruppengroesse_max`, das bei
  gesetztem `gruppengroesse_unbegrenzt` ebenfalls ignoriert wird.

## Validierung

- Unvollständige Angaben als Entwurf zulässig, ungültige Datentypen und
  unbekannte Phasen/Sozialformen/Methodentypen als Fehler markieren.
- Unbekannte Workshop-Reihen und Schlagwörter nach Anzeige in Vorschau und
  Bestätigung automatisch anlegen (Schlagwörter sogar ohne gesonderte
  Bestätigung, siehe Schema-Abschnitt oben).
- Fehlertoleranter Titelvergleich im Bestand (veröffentlicht, Entwurf,
  Archiv) und innerhalb der Importdatei: Normalisierung (Kleinschreibung,
  Trimmen, Mehrfach-Leerzeichen zusammengefasst), danach normalisiert
  identisch → Duplikatwarnung; Levenshtein-Ähnlichkeit
  `1 - levenshtein(a,b)/max(strlen(a),strlen(b))` ≥ 0,85 → "ähnlich"
  (Warnung); darunter → eindeutig unterschiedlich, keine Warnung
  (Testfall M07-A05, Schwellenwert anhand von Testdaten in
  `tests/Feature/Import/TitleSimilarityTest.php` dokumentiert). Warnung
  nennt ausschließlich den kollidierenden Titel, nie Eigentümer/-in oder
  Status des gefundenen Entwurfs (Schutz fremder Entwürfe, identisch für
  eigene wie fremde Entwürfe). Bewusste Entscheidung je Zeile ("trotzdem
  importieren" / "überspringen"), kein Überschreiben bestehender
  Methoden.
- Vorschau mit direkter Korrektur fehlerhafter Daten, erneute Validierung
  vor Bestätigung. **Teilimport zeilenweise:** nur Zeilen ohne
  verbleibende Fehler werden importiert, fehlerhafte Zeilen werden
  übersprungen und im Ergebnis mit Fehlergrund aufgelistet - kein
  Blockieren des gesamten Imports durch einzelne fehlerhafte Zeilen.
- Eingeschränktes HTML für Material und Durchführung: dieselbe
  `HtmlSanitizerService`-Konfiguration wie im Editor (M03), keine
  separate Allowlist. Kein Ausführen von Tabellenformeln.

## Nicht Teil des Imports

Keine Bilder/Anhänge importieren – müssen manuell ergänzt werden.

## Dokumentationsanforderungen

Importdokumentation erklärt jede Spalte, Wertebereiche, Mehrfachwerte,
HTML-Allowlist, leere Werte, Beispiele, Fehlerbehebung, Zuordnung und
Anweisungen für externe Agenten (**keine fehlenden Fakten erfinden**).
Keine implizite Veröffentlichung.

## Technische Umsetzung

`phpoffice/phpspreadsheet` (MIT) für XLSX-Vorlage und -Einlesen; CSV über
PHPs eingebaute `fgetcsv()`/`fputcsv()` ohne Zusatzbibliothek.

**Operative Obergrenze (M09 Baustein 5, keine Schemaänderung):** maximal
500 Datenzeilen je hochgeladener Datei - der Vorschau-Batch lebt
ausschließlich als Cache-Eintrag (siehe `ImportBatchService`), eine
deutlich größere Datei würde die Vorschauseite unbedienbar machen. Eine
Datei ohne jede erkennbare Spalte aus der Vorlage (z. B. eine
fachfremde Tabelle) sowie eine Datei ganz ohne Datenzeilen werden vor
der zeilenweisen Validierung mit einer eigenen, klaren Fehlermeldung
abgelehnt, statt scheinbar willkürliche "Pflichtfeld fehlt"-Fehler je
Zeile zu erzeugen.
