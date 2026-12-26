# PROJECT_SPEC.md – Produktspezifikation MethodenMatrix

Verbindlicher Funktionsumfang des MVP und abgegrenztes langfristiges
Zielbild. Stand: Planungsrevision 0.6 (08.12.2026).

## 1. Ziel und Umfang

Zentrale digitale Methodensammlung für die Bildungsarbeit des Vereins VDBS
e. V. Schnelles Finden, Lesen, Ausdrucken und Pflegen von Methoden; eine
verbindliche strukturierte Datenquelle statt paralleler Word-Dokumente.
Ausgangsbestand: unter 100 heterogene Word-/PDF-Dateien. Zunächst internes
Werkzeug für Teamende, Koordination und Bildungsreferent\*innen; später
gezielte Öffnung für Schulen, Schüler\*innen und gegebenenfalls
Öffentlichkeit. Teil der digitalen Vereinsinfrastruktur. Qualifikationen
beeinflussen Empfehlungen, **niemals** Zugriffsrechte.

MVP kompakt halten; langfristige Felder dokumentieren, nicht vorzeitig
implementieren. **Nicht im MVP:** KI im Produkt, kostenpflichtige APIs,
eigene Benutzerverwaltung, Ablaufplanung, automatischer Word-/PDF-Import,
Dark Mode. Externe KI-Agenten dürfen außerhalb des Produkts Importdateien
vorbereiten.

**Erweiterung Import/Export (M09, siehe docs/ROADMAP.md und
docs/DECISIONS.md, 2026-12-17):** Excel-/CSV-Export war ursprünglich als
MVP-Leitplanke ausgeschlossen; auf ausdrückliche Beauftragung des
Projektverantwortlichen wird dies vorgezogen umgesetzt, siehe F-11.

## 2. F-01 Startseite und Navigation

Unangemeldet: öffentliche Informationsseite mit Login-Button, keine
Methodeninhalte. Angemeldet: horizontale Hauptnavigation (Startseite,
Suche, Workshop-Reihen, Phasen, Verwaltung nur für Berechtigte);
Vereinslogo mit Schriftzug MethodenMatrix, Benutzerkonto und Abmeldung.
Große Volltextsuche oben; Icon für erweiterte Suche führt auf eigene
Suchseite. Darunter Workshop-Reihen und Phasen als kompakte farbige
Elemente. Regelbasierte Vorschläge priorisieren Reihen mit passenden
Qualifikationen aus dem Portal.

Nutzer\*innen können Reihen und Phasen ein-/ausblenden und individuell
sortieren; Einstellungen pro Portal-UUID speichern. Andere Reihen bleiben
zugänglich. Ohne Qualifikationen normale Übersicht anbieten. Keine
KI-Empfehlungen.

## 3. F-02 Suche

Eigene Suchseite mit Volltextsuche über Titel, Material und Durchführung
(bereinigter Klartext). Aufklappbarer Filterbereich mit Dauer,
Gruppengröße, Sozialform, Phase und Workshop-Reihe. Vorgefertigte
Zeitbudgets (z. B. 10, 20, 30, 45, 60 Minuten). Tabellenansicht kompakt mit
Titel und Eckdaten; Kartenansicht mit Ausschnitt der Durchführung und
Eckdaten, besonders mobil. Umschaltbar ohne Verlust der Suche und Filter;
bevorzugte Ansicht speichern. Relevanzsortierung, Titel und Aktualität als
Vorschlag; Trefferzahl.

Nur aktuell veröffentlichte, nicht archivierte und berechtigte Inhalte.

**Verbindlicher Zeitbudgetfilter** (siehe O12, Testfall M05-A03):
Mindestdauer über Budget → ausblenden; Mindestdauer innerhalb und
Höchstdauer über Budget → anzeigen mit Warnhinweis; Höchstdauer innerhalb
Budget → ohne Warnhinweis anzeigen. Einheitlich in Tabellen- und
Kartenansicht. Beispiel Budget 20 Minuten: 10–20 ohne Warnung, 15–25 und
20–40 mit Warnung, 21–40 ausgeblendet.

Gruppengröße muss im hinterlegten Bereich liegen. Mehrfachwerte innerhalb
eines Filters ODER, unterschiedliche Filter UND (Vorschlag; weitere
Suchdetails vor M05 klären, siehe O12).

## 4. F-03 Detailseite und Datenmodell

Titel oben, PDF-Download prominent daneben. Darunter Dauer, Gruppengröße,
Sozialformen, Phase; Material, Durchführung, ergänzende Dateien,
zugeordnete Workshop-Reihen. Bearbeiten und Duplizieren nur für
Berechtigte. Mobile Lesbarkeit während eines Workshops im Vordergrund.

**Sechs fachliche Pflichtfelder bei Veröffentlichung:**

| Feld | Regeln |
|---|---|
| Titel | Text |
| Material | Rich Text; explizit "kein Material erforderlich" möglich |
| Durchführung | Rich Text |
| Dauer | positive ganze Minuten min/max, min ≤ max; feste Dauer min = max |
| Gruppengröße | positive ganze Personen min/max; Checkbox "keine Obergrenze" → max = null |
| Sozialform | mindestens eine aus verwaltbarer Liste |

Genau eine Phase verpflichtend; beliebig viele Workshop-Reihen optional.
Entwürfe dürfen unvollständig sein. Technische ID, Zeitpunkte,
Bearbeiter-UUID, Veröffentlichungs- und Archivstatus ergänzen. **Keine
sichtbaren Versionsnummern.**

**Zusätzliche optionale Metadaten (M10, vorgezogen aus Abschnitt 18, siehe
docs/DECISIONS.md 2026-12-21):** Kurzbeschreibung (Klartext, max. 300
Zeichen, erscheint als Vorschau in der Suche), Durchführungsort
(optional, drinnen/draußen/beides), Schlagwörter (optional, beliebig
viele, frei vergeben, bei Bedarf automatisch angelegt). Keines dieser
Felder ist Teil der sechs fachlichen Pflichtfelder oben. Ein viertes
Feld, Methodentyp (optional, genau einer aus verwaltbarer Liste, analog
Phase), war ebenfalls Teil dieser Erweiterung, wurde aber am 2026-12-25
auf ausdrücklichen Wunsch des Projektverantwortlichen vollständig
entfernt (siehe docs/DECISIONS.md).

## 5. F-04 Erfassen und Bearbeiten

Gemeinsame Maske für neue und bestehende Methoden: Grunddaten, Inhalte,
Zuordnungen und Anhänge. Lokal betriebener Rich-Text-Editor wie TinyMCE
(Lizenz prüfen), Grundformatierung, Überschriften, Listen, Tabellen,
Bilder, Links, Undo/Redo. HTML serverseitig per Allowlist bereinigen.
Entwurf speichern, Vorschau, Veröffentlichen, Abbrechen. Duplizieren
erzeugt eigenständigen Entwurf.

**Entwürfe sind ausschließlich für ihre erstellende Person (bei weiterhin
gültigem Verwaltungsrecht) und Administration sichtbar, bearbeitbar,
veröffentlichbar und löschbar.** Keine Offenlegung über Listen, Zähler,
Vorschau, APIs oder Downloads. Beim Bearbeiten einer veröffentlichten
Methode bleibt der veröffentlichte Stand inklusive Zuordnungen und Dateien
unverändert sichtbar.

Veröffentlichung ersetzt ihn atomar und speichert **mehrere historische
veröffentlichte Stände zur Wiederherstellung für 60 Tage**; Entwürfe und
historische Stände sind für Teamende nicht sichtbar. Wiederherstellung als
kontrollierte Aktion, keine sichtbare Versionsnummer oder
Änderungsvergleiche. Bearbeitungssperre pro Methode, automatisch bei
Inaktivität auslaufend; serverseitiger Konfliktschutz auch bei abgelaufener
Sperre. Entwürfe ohne Veröffentlichung dürfen verworfen werden.

**Umsetzungsvorschlag M03** (Historie, siehe O09): Frist ab Ablösung, keine
zahlenmäßige Obergrenze innerhalb der Frist, unveränderliche Snapshots
inklusive Bilder, Anhänge und Zuordnungen; Wiederherstellung als neue
Veröffentlichung, keine Historie jeder Entwurfsspeicherung. Aktueller Stand
und aktive Entwürfe verfallen nicht. Automatische Bereinigung ohne Löschung
weiterhin referenzierter Dateien; nach Restore ursprüngliche Fristen
beachten.

**Umsetzungsvorschlag M03** (Sperre/Eigentümerschaft, siehe O09/O10):
höchstens ein aktiver Entwurf je Methode; fremder Entwurf blockiert weitere
Bearbeitung ohne Offenlegung seiner Inhalte. Administration kann
eingreifen. Erstellende und zuletzt bearbeitende Person sowie Zeitpunkte
erfassen; Verwaltungsaktionen im 90-Tage-Systemprotokoll.

Langfristig: Einreichung und Prüfstatus für Teamende, fachliche Freigabe
durch Bildungsreferent\*innen – **nicht im MVP** (siehe Abschnitt 17).

## 6. F-05 Verwaltung

Zentraler Verwaltungsbereich plus direkte Bearbeitung auf Detailseiten.
Übersicht mit Anzahl Methoden/sichtbarer Entwürfe/Reihen/Phasen,
Schnellaktionen, zuletzt bearbeitet (Vorschlag). Unterseiten: Methoden,
Entwürfe, Workshop-Reihen, Phasen, Sozialformen, Import. Archivieren und
Wiederherstellen; archivierte Methoden nicht in regulärer Suche.
Endgültiges Löschen nach Archivierung mit Bestätigung. Phasen und
Sozialformen nur löschen, wenn keine Methode bzw. kein relevanter
Bearbeitungsstand darauf verweist. Mehrfachaktionen später (nicht im MVP).

Administration zusätzlich: Systemübersicht, Updates, Backup, Protokoll und
technische Einstellungen. Keine lokale Benutzerverwaltung.

## 7. F-06 PDF

Einzelmethoden als automatisch erzeugtes A4-PDF mit fester
Vereinsdesign-Vorlage; sämtliche MVP-Felder und Phase, **keine
Workshop-Reihen**. Bilder, Tabellen und Formatierungen übernehmen.
QR-Code in Fußzeile zur digitalen Methode (keine Umgehung von Login).
Aktuell veröffentlichter Stand als Datenquelle. PDF-Vorschau für Entwürfe
deutlich als Entwurf markieren, nur Ersteller\*in mit Verwaltungsrecht und
Administration. PDF-Anhänge als zusätzliche Seiten in das Gesamt-PDF
integrieren; andere Dateiformate separat herunterladbar, keine automatische
Konvertierung. Sammel-PDFs mehrerer Methoden (Mehrfachauswahl) und
Word-Export (.docx) einer Einzelmethode: siehe F-11 (M09, vorgezogenes
Kann-Feature auf ausdrückliche Beauftragung).

Geschützte/defekte oder nicht unterstützte PDFs mit verständlicher
Fehlermeldung behandeln; keine stillschweigende Auslassung.

## 8. F-07 Anhänge

Optionale Materialien pro Methode: PDF, Word, Excel, PowerPoint und
Bilder. Nur Download, keine allgemeine Dateivorschau; eingebettete
Editorbilder bleiben im Text sichtbar. Upload, Benennung, Entfernung in
Bearbeitungsmaske. Größenlimit durch Administration konfigurierbar,
begrenzt durch Hosting. Anhänge übernehmen Berechtigungen ihres
Methodenstands; keine individuelle Dateifreigabe. Geschützte Speicherung
und serverseitiger Download. Keine zentrale Materialbibliothek im MVP.
Dateien aller noch erreichbaren historischen Stände bis zur zulässigen
Bereinigung erhalten; keine unbeabsichtigte Änderung des veröffentlichten
Stands durch Entwurfsbearbeitung.

## 9. F-08 Import

Excel .xlsx und CSV, eine Zeile pro Methode, **nur neue Entwürfe, kein
Update bestehender Methoden**. Vorlage und ausführliche
Importdokumentation als PDF und Markdown direkt auf Importseite
herunterladen. Details siehe [IMPORT_CONTRACT.md](IMPORT_CONTRACT.md).

## 10. F-09 Workshop-Reihen und Phasen

Phasen sind globale unabhängige Liste, in Oberfläche ausschließlich
„Phasen". Standardliste: Kennenlernen, Warm-up, Erarbeitung, Vertiefung,
Reflexion, Abschluss; zentral erweiterbar. Persönliche Anzeigereihenfolge
anpassbar; ohne persönliche Einstellung gilt der zentrale Standard.

**Verhalten bei Änderungen (Testfall M04-A06):**

- Neue Phase zentral hinzugefügt → wird am Ende der persönlichen
  Reihenfolge angehängt.
- Phase umbenannt → Position bleibt unverändert.
- Phase zulässig gelöscht (keine Referenzen) → wird aus persönlicher
  Reihenfolge entfernt.
- Zentrale Umsortierung → überschreibt persönliche Reihenfolge **nicht**.
- Zurücksetzen → übernimmt aktuellen zentralen Standard.

Sozialformen: Einzelarbeit, Partnerarbeit, Kleingruppenarbeit, Plenum;
verwaltbar. Workshop-Reihen lokal anlegen (Name Pflicht, Beschreibung
optional) und manuell mit Portalqualifikationen verknüpfen (siehe O11).
Übersicht als Karten mit Name, Beschreibung, Methodenanzahl.

Detailseite gruppiert Methoden nach ihrer Phase, leere Phasen ausblenden;
wiederverwendbare Such-/Ansichtskomponenten. Zuordnung von Methode oder
Reihe aus möglich. Löschen der Reihe entfernt Verknüpfungen, nicht
Methoden. Keine zeitliche Ablaufplanung. Link zum externen Ablaufplan nur
Kann-Feature.

## 11. F-10 SSO und Rollen

Siehe [SSO_CONTRACT.md](SSO_CONTRACT.md) für den vollständigen technischen
Vertrag. Kurzfassung:

Portal: `https://github.com/VDBS-e-V/vereinsportal`. Identität, Rollen,
Qualifikationen und Sitzungsvorgaben zentral; MethodenMatrix entscheidet
lokal über Inhalts- und Aktionsrechte. OIDC Authorization Code + PKCE
S256, vertraulicher serverseitiger Client.

**Rollenkennungen:**

- `administration` – alle Rechte plus Technik
- `coordination` und `education_coordination` – organisatorisch getrennte
  Rollen, im MVP identische Inhaltsverwaltung (einschließlich Import,
  eigener Entwürfe und deren Publikation, Archiv/Löschung,
  Phasen/Reihen/Sozialformen); später differenzierbar
- `team` – nur Lesen/Suche/Downloads und persönliche Einstellungen

Andere Rollen ohne zusätzliche berechtigte Rolle und unangemeldete
Personen: kein Inhaltszugriff. **Verbindliches Vereinigungsprinzip** für
positive Rollenrechte bei Mehrfachrollen, nach globalen
Konto-/Sitzungs-/Clientprüfungen und unter objektbezogenen Regeln (fremde
Entwürfe ausschließlich `administration`). Rollen und Qualifikationen bei
jeder geschützten Backend-Anfrage aktuell abrufen, kein
anfrageübergreifender Rechte-Cache. Ausfall Portal: geschützten Zugriff
sperren (fail closed). Abmeldung über zentrale Auswahlseite,
MethodenMatrix vorausgewählt. Kein lokaler Login oder Passwort.

## 12. F-11 Export (M09, vorgezogen auf ausdrückliche Beauftragung)

Spiegelbild zu F-08 Import, siehe [EXPORT_CONTRACT.md](EXPORT_CONTRACT.md)
für den vollständigen technischen Vertrag. Drei unabhängige Bausteine:

- **Excel-/CSV-Export:** Methodenliste (aktuell sichtbare/gefilterte
  Methoden) als `.xlsx` oder `.csv`, Spaltenschema kompatibel zu
  IMPORT_CONTRACT.md (Rückimport-fähig). Nur Felder, die auch im MVP
  existieren - keine Vorwegnahme der unter Abschnitt 18 dokumentierten,
  noch nicht implementierten Metadatenfelder.
- **Sammel-PDF:** Mehrfachauswahl auf der Methodenübersicht, ein PDF je
  ausgewählter Methode zu einem Gesamtdokument zusammengeführt (gleiche
  Vereinsdesign-Vorlage wie F-06 Einzel-PDF).
- **Word-Export:** Einzelmethode als `.docx`, inhaltlich deckungsgleich
  zum Einzel-PDF (F-06), ohne QR-Code.

Nur Methoden, auf die die anfragende Person laut Rollenmodell (F-10)
ohnehin Lesezugriff hat; keine Umgehung von Freigaben über den Export.

## 13. Design

Horizontale Navigation oben, farbenfroh und pädagogisch, responsiv,
Vereinslogo mit Schriftzug MethodenMatrix. Kein Dark Mode. Farben/
Typografie/Abstände als zentrale Design-Tokens (Tailwind-Konfiguration);
Corporate Design des Vereinsportals übernommen (Markenpaket v7.2 /
Farbsystem v6.0: VDBS-Bildmarke, Hausschrift Lato selbst gehostet,
Markengrün als Primärfarbe, eckige Formensprache) – O13 damit
abgeschlossen, siehe docs/DECISIONS.md.
Barrierearme Kontraste, Tastaturbedienung, verständliche Labels, mobile
Karten, Bearbeitung primär am Desktop. Kurze integrierte Hilfe.

## 14. Architektur und Hosting

STRATO Shared Webspace ohne Konsole. Laravel + React, Inertia.js als
Architekturvorschlag; modularer Monolith. MySQL/MariaDB, PDO über
Framework. Build und Composer außerhalb des Servers, fertige Assets und
`vendor/` im Paket; kein Node-Prozess, keine dauerhaften Worker, keine
CDNs. PHP-/DB-Versionen, Erweiterungen, ZIP, DOM/XML, GD, cURL, OpenSSL,
Speicher, Laufzeiten, Dateirechte und Domain-Zielverzeichnis konkret
prüfen (siehe O01). Nur `public` als Webroot, private Dateien und Secrets
nicht direkt erreichbar.

Lokale Bibliotheken für Editor, PDF, PDF-Zusammenführung, QR, XLSX; Lizenz
und Hostingkompatibilität prüfen (siehe O02). Datenbankbasierte
Volltextsuche, keine Embeddings.

**Entwurf des Schemas:** `methods` (Identität/Status), `method_drafts`,
`method_history`, `phases`, `social_forms`, `method_social_forms`,
`workshop_series`, `method_workshop_series`, `qualification_mappings`,
`attachments`, `user_preferences`, `edit_locks`, `settings`, `audit_log`,
`migrations`. Beziehungen und Dateien müssen je Bearbeitungsstand
konsistent sein; konkrete Migrationen erst nach Review. Kein lokales
Kontenregister.

## 15. Installation und Betrieb

Fertiges ZIP entpacken und per SFTP hochladen, Browser-Installer prüft
Umgebung, Datenbankverbindung, SSO-Konfiguration, URL und Grunddaten;
keine Beispieldaten, Installer vor unbefugter Einrichtung schützen und
nach Abschluss sperren. Separate Test-/Produktivinstallation, Datenbanken,
SSO-Clients und Secrets. Admin lädt signierte Update-Pakete manuell hoch;
Integrität, Version und Pfade vor Verarbeitung prüfen.

Optionales manuelles Backup mit deutlicher Warnung, automatischer
Wartungsmodus während Update, Migrationen, Prüfungen,
Wiederanlauf/Fehlerbehandlung; keine Inhaltsdaten überschreiben. Manuelle
vollständige Datensicherung (DB, Bilder/Anhänge, aktuelle, Entwurfs- und
sämtliche noch vorhandenen historischen Stände, Einstellungen;
ursprüngliche Historienfristen bei Restore nicht neu starten – Vorschlag;
vertrauliche Konfiguration schützen), geschützter Download und
Browser-Wiederherstellung. Notfallverfahren auch bei defekter App oder
Portal-Ausfall vorsehen und abstimmen. Admin-Systemübersicht mit
PHP-Version, Datenbank, Speicher und SSO-Status. Semantische
Softwareversionierung.

**Keine automatischen Updates oder Backups.**

## 16. Sicherheit und Datenschutz

HTTPS; serverseitige Autorisierung, CSRF, XSS/HTML-Sanitizing,
parametrisierte DB-Abfragen, sichere Cookies/Sitzungen, keine Secrets in
Logs/Git/Frontend, sichere Upload-Allowlist und MIME-/Größenprüfung, keine
ausführbaren Uploads, geschützte Backups, signierte Updates, Schutz gegen
ZIP-Pfadtraversal. Systemprotokoll für Verwaltungsaktionen und technische
Fehler, nur Administration, Aufbewahrung 90 Tage; Löschmechanismus ohne
dauerhafte Worker (Hosting-Zeitplan prüfen, siehe O16).

Keine Suchhistorie, Tracking oder Werbung. Nur Portal-UUID, Präferenzen,
notwendige Bearbeitungsreferenzen lokal; Rollen/Qualifikationen aktuell
abrufen. Zentrale Sitzungsvorgaben statt eigener Inaktivitätsdauer.
Impressum und Datenschutz auf zentrale Vereinsseiten verlinken,
anwendungsspezifische Informationen ergänzen. Vor externer Öffnung
Nutzungsrechte und Datenschutz prüfen.

## 17. Qualität und Entwicklung

Automatisierte Tests aller zentralen Funktionen, separate
STRATO-Testumgebung, kleiner Praxistest; alle MVP-Funktionen erfolgreich
getestet vor Produktivfreigabe. Keine Beispieldaten ausliefern,
Testfixtures erlaubt. Aktuelle Browser Chrome, Firefox, Safari, Edge;
Suchzeit möglichst unter einer Sekunde bei normaler Last als Ziel, nicht
Garantie. Git, privates Repository `VDBS-e-V/methodenmatrix`, main und
Feature-Branches, Pull Requests, gleicher KI-Agent für beide Projekte,
getrennte Freigaben. Deutsch dokumentieren, technische Bezeichner
Englisch.

Open Source vorgesehen, konkrete Lizenz offen (MIT vorgeschlagen, siehe
O04). Details zur Arbeitsweise in [AGENTS.md](../AGENTS.md), zu
Meilensteinen in [ROADMAP.md](ROADMAP.md).

## 18. Langfristige Erweiterungen (nicht im MVP)

Zusätzliche Metadaten: Kurzbeschreibung, Durchführungsort und
Schlagwörter wurden per M10 vorgezogen und sind in Abschnitt 4
beschrieben (siehe docs/DECISIONS.md 2026-12-21). Methodentyp war
ebenfalls Teil dieser Vorziehung, wurde aber am 2026-12-25 wieder
vollständig entfernt (siehe docs/DECISIONS.md) - weiterhin offen:
ausführliche
Beschreibung soweit ergänzend zur Durchführung, Lernziele, Altersgruppe,
Vorbereitung, Reflexionsfragen, Varianten, besondere Hinweise,
Autor/Quelle, Lizenz/Nutzungsrechte, Schwierigkeitsgrad, Barrierefreiheit,
Raumanforderungen, Sprachniveau, Materialaufwand, Personalbedarf. Phasen
ersetzen Seminarphasen/Themen/Bereiche als eigenständige Struktur. Weitere
Filter, fehlertolerante Suche, Synonyme, ähnliche Methoden,
Mehrfachaktionen. Teamende reichen Methoden bzw. Änderungen/
Methodenkonzepte ein, Bildungsreferent\*innen prüfen und geben frei (siehe
O18).

Zielgruppenbezogene Freigaben von Methoden, Phasen und Reihen,
Schulen/Schüler\*innen, später öffentliche Inhalte. Keine feste
Terminierung.

**Kann-Features** (nur nach expliziter Beauftragung): zentrale
Materialbibliothek, Link zu externem Ablaufplan, Fehlerberichte,
Favoriten. Word-Export: beauftragt, siehe Abschnitt 12 (F-11) und M09
(docs/ROADMAP.md).
