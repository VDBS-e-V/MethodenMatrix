# ROADMAP.md – Entwicklungsroadmap

Geplante Vorabversionen und Abnahmegrenzen. Die Softwareversionen sind
unabhängig von der 60-Tage-Änderungshistorie einzelner Methoden.

## Ablauf und Freigabe

M01–M08 werden in Reihenfolge abgeschlossen. Innerhalb des freigegebenen
Meilensteins sind kleine Aufgaben eigenständig umsetzbar; nach jeder
Aufgabe [PROGRESS.md](PROGRESS.md) aktualisieren. Jede Abnahme benötigt die
ausdrückliche persönliche Freigabe des Projektverantwortlichen. Testpaket,
Testbericht, Commit/PR und offene Punkte vorlegen. Keine Vorwegnahme
späterer Features.

Das Vereinsportal hat eigene Arbeitspakete (VP-01–VP-06, siehe
[VEREINSPORTAL_REQUIREMENTS.md](VEREINSPORTAL_REQUIREMENTS.md)); derselbe
Agent arbeitet repoübergreifend, aber mit separaten Branches, Pull Requests
und Freigaben. Änderungen am Portal müssen andere SSO-Clients weiterhin
unterstützen.

## M01 – Technisches Grundgerüst | 0.1.0

- Privates Repository `VDBS-e-V/methodenmatrix` einrichten, `main`,
  Feature-Branches, PRs und Projektdokumentation.
- STRATO-Paket prüfen: PHP-/DB-Version, PHP-Erweiterungen,
  Speicher/Laufzeit, Uploadgrenzen, ausgehende HTTPS-Verbindungen,
  Domain-Webroot, Schreibrechte und optionale Hosting-Zeitpläne.
  Versions- und Bibliothekswahl dokumentieren.
- Laravel und React als gemeinsames Projekt; Inertia.js als vorgeschlagene
  Brücke bestätigen. Lokal kompilierte Assets und vendor. Keine Console
  auf dem Webspace.
- Grundlayout, horizontale Navigation, responsive Komponenten und
  Design-Tokens. Neutrales Übergangsdesign, keine endgültigen Farben
  erfinden.
- Browser-Installer: technische Prüfung, sichere Initialisierung,
  DB-Migrationen, APP_KEY, Portal-Konfiguration; Default-Phasen/Sozialformen
  ohne Beispieldaten. Installationsschutz und Sperre danach.
- Separate Test-/Produktivkonfiguration vorbereiten; automatisierte
  Testumgebung einrichten.

**Abnahme:** Leere Anwendung lässt sich auf separatem STRATO-Testwebspace
ohne Konsolenzugriff sicher installieren; nicht öffentliche Verzeichnisse
sind unzugänglich. Offene SSO-Konfiguration darf keine ungeschützten
Inhalte freigeben. Paket 0.1.0.

**Abhängigkeit:** keine fertige Portal-Erweiterung erforderlich; Zugang zu
Testwebspace und privatem Repository notwendig.

## M02 – SSO und Berechtigungen | 0.2.0

- Vorhandene Portal-Schnittstelle prüfen; VP-01–VP-06 **einschließlich
  VP-05 als Muss vor M02-Abnahme** in Abstimmung umsetzen bzw. verifizieren;
  Schnittstellenvertrag finalisieren.
- Öffentliche Informationsseite, Login und sicherer OIDC-Callback.
  Serverbasierte Sitzung; Rollen und Qualifikationen pro geschützter
  Backend-Anfrage aktuell prüfen, ohne anfrageübergreifenden
  Berechtigungs-Cache. Parallele OIDC-Vorgänge isolieren.
- Rollenmapping nach Vereinigungsprinzip unter zwingenden Konto-, Client-
  und Objektgrenzen; zentrale serverseitige Autorisierung, sichere
  Abmeldung über zentrale Auswahl, Portal-Ausfall fail closed.
  Katalogzugriff ausschließlich mit eigenem Scope und aktiver
  Verwaltungsrolle.
- Separate Portal-Clients für Test/Produktion; Integrations- und
  Regressionstests mit Portal und anderen Clients.

**Abnahme:** vier interne Einzelrollen und Mehrfachrollen mit korrekten
Rechten; externe Einzelrollen gesperrt; Rollenentzug, Kontosperrung,
Sitzungsvorgaben und selektive Abmeldung getestet; Qualifikationen und
Katalog real abrufbar. VP-05 einschließlich Nonce-Korrektur, Lasttest und
Regressionen bestanden. Kein Test-Bypass im produktionsfähigen Paket.

**Abhängigkeit:** alle für die Integration notwendigen Portal-Arbeiten
bereit und freigegeben. M01 kann parallel zu den Portal-Arbeiten erfolgen;
M02 nicht als abgeschlossen markieren, solange reale Schnittstellen
fehlen.

## M03 – Methodenverwaltung | 0.3.0

- Datenmodell mit stabiler Methodenidentität, aktuellem Stand, Entwurf und
  mehreren historischen veröffentlichten Ständen mit 60 Tagen
  Erreichbarkeit; konsistente Beziehungen/Dateireferenzen.
- Pflichtfelder, strukturierte Dauer/Gruppengröße, Mehrfach-Sozialform und
  genau eine Phase; minimale Referenzdaten aus M01.
- Erfassungs-/Bearbeitungsmaske mit lokalem Rich-Text-Editor, Bild-Upload,
  sichere HTML-Bereinigung.
- Vorschau, Speichern, Publikation, Duplizieren, Wiederherstellen, Entwurf
  verwerfen, Archivieren und Löschen.
- Bearbeitungssperre mit Timeout und serverseitiger Konflikterkennung;
  Berechtigungen und Pflichtfeldprüfung.

**Abnahme:** vollständiger Lebenszyklus getestet; Entwurf verändert den
veröffentlichten Stand nicht; mehrere historische Stände innerhalb der 60
Tage sind wiederherstellbar; abgelaufene Stände nicht erreichbar; fremde
Entwürfe für Nicht-Admins gesperrt; Sperre funktioniert; unvollständiger
Entwurf kann gespeichert, aber nicht publiziert werden.

**Abhängigkeit:** M01–M02 und Referenzdaten; vollständige
Verwaltungsoberflächen für Phasen folgen in M04.

## M04 – Workshop-Reihen, Phasen und Verwaltung | 0.4.0

- Zentrale Verwaltung von Phasen und Sozialformen, Löschschutz bei
  Referenzen; persönliche Phasenreihenfolge und Standardreihenfolge; neue
  Phasen am Ende persönlicher Reihenfolgen ergänzen.
- Workshop-Reihen mit Name/Beschreibung, bidirektionale Methodenzuordnung,
  Kartenübersicht und nach Phasen gruppierte Detailseite, leere Phasen
  ausblenden.
- Manuelles Mapping auf stabile Portal-Qualifikations-IDs; keine
  Zugriffsbeschränkung durch Qualifikation.
- Zentrale Verwaltungsübersicht, Methoden- und Entwurfslisten,
  Schnellaktionen; direkte Editieraktionen.

**Abnahme:** Mehrfachzuordnung funktioniert ohne Dubletten; Reihenlöschung
entfernt nur Verknüpfungen; zugeordnete Phasen/Sozialformen nicht
löschbar; Entwürfe und Entwurfszähler zeigen nur eigene Entwürfe bzw. alle
für Administration.

**Abhängigkeit:** M03 und Qualifikationskatalog aus M02.

## M05 – Startseite und Suche | 0.5.0

- Qualifikationsbasierte, regelbasierte Startseite, Auswahl und
  Reihenfolge personalisierbar, persönliche Präferenzen.
- Volltextsuche über veröffentlichte Klartextinhalte, Filter und
  Sortierung; flexibler Zeitbudgetfilter mit Warnhinweis verbindlich;
  übrige Filterdetails final abstimmen.
- Aufklappbare Filter, umschaltbare Tabelle/Karten, mobile Darstellung,
  Trefferzahl, Methoden- und Phasenansichten.
- Detailseite mit Eckdaten, Durchführung, Material, Zuordnungen und
  berechtigten Aktionen; Suche innerhalb von Reihen.

**Abnahme:** Teamende finden Methoden anhand Titel/Inhalt und Filtern,
können mobil lesen; Qualifikation ändert nur Vorschläge; Entwürfe und
Archive fehlen in der regulären Suche; fremde Entwürfe sind auch per
Direktzugriff geschützt.

**Abhängigkeit:** M03–M04.

## M06 – PDF und Materialien | 0.6.0

- Lokale PDF-, QR- und PDF-Merge-Bibliotheken prüfen. A4-Vorlage mit
  Logo-Platzhalter und zentralen Design-Tokens; finales Corporate Design
  später austauschen.
- Einzeldownload, QR-Link, Entwurfs-PDF mit Kennzeichnung,
  Formatierungen/Tabellen/Bilder; keine Workshop-Reihen im PDF.
- Geschützte Anhänge, konfigurierbare Größenlimits, PDFs als zusätzliche
  Seiten anhängen, andere Formate separat herunterladen.
- Speicher-/Laufzeitgrenzen, defekte/geschützte PDFs und Rechte bei
  Downloads und Dateireferenzen mehrerer historischer Stände testen.

**Abnahme:** aktueller Stand als PDF mit allen zulässigen PDF-Anhängen;
Vorschau und Anhang-Downloads korrekt geschützt. Falls Corporate Design
noch fehlt, Übergangsvorlage ausdrücklich abnehmen; spätere Gestaltung
bleibt offen.

**Abhängigkeit:** M03–M05.

## M07 – Methodenimport | 0.7.0

- CSV/XLSX-Vertrag endgültig definieren; passende Vorlagen und
  umfangreiche Dokumentation mit aktuellen Auswahlwerten erzeugen.
- Importvorschau, Validierung, Korrektur, fehlertoleranter Titelvergleich
  mit Duplikatwarnung und bewusster Importentscheidung und bestätigte
  Anlage unbekannter Workshop-Reihen.
- Sichere Behandlung unvollständiger Datensätze, HTML, Formeln, ungültiger
  Werte, Wiederholungen und Transaktionen. Keine bestehenden Methoden
  ändern.

**Abnahme:** gültige und korrigierte Importzeilen erzeugen ausschließlich
neue Entwürfe; bestehende Methoden unverändert; Dokumentation genügt zur
eigenständigen Erstellung einer Importdatei. IMPORT_CONTRACT.md als
Planungsgrundlage.

**Abhängigkeit:** M03–M04, Editor-/Sanitizer-Regeln und Schema stabil.

## M08 – Betriebsbereitschaft | 1.0.0-rc.1

- Browser-Update-Assistent mit signierten Paketen, Versions- und
  Integritätsprüfung, Wartungsmodus, Fehler-/Wiederanlaufverfahren,
  Migrationen.
- Manuelle Backups einschließlich aller noch vorhandenen historischen
  Stände und browserbasierte Wiederherstellung, technische
  Systemübersicht, Systemprotokoll mit 90 Tagen Aufbewahrung.
- Integrierte Kurzhilfe, Installations-/Betriebs-/Entwicklerdoku,
  Datenschutzverweise.
- Abschließende automatisierte Tests, STRATO-Installation/Update/Restore
  real testen, SSO-Integrationsabnahme, kleine Praxistestgruppe, Fehler
  beheben.

**Abnahme:** alle MVP-Abnahmekriterien bestanden, Testbericht und
Release-Paket, dokumentierte Restrisiken und persönliche Freigabe. Erst
dann Version 1.0.0. Keine Beispieldaten in Produktivinstallation.

**Abhängigkeit:** M01–M07, VP-Integrationsabnahme, technische
Betriebsfragen geklärt.

## M09 – Erweitertes Import-/Export-System (vorgezogen, siehe docs/DECISIONS.md 2026-12-17)

Auf ausdrückliche Beauftragung des Projektverantwortlichen vorgezogen aus
"Nach 1.0.0" bzw. aus den MVP-Leitplanken herausgelöst (Excel-/CSV-Export
war dort als "nicht im MVP" gelistet). Läuft parallel zu M08
(Betriebsbereitschaft), da M08 auf reale STRATO-Tests durch den
Projektverantwortlichen wartet. Einzeln lieferbare Bausteine, jeweils
eigener PR:

1. Diese Scope-Dokumentation (PROJECT_SPEC.md F-11, EXPORT_CONTRACT.md).
2. Excel-/CSV-Export der Methodenliste.
3. Sammel-PDF (Mehrfachauswahl auf der Methodenübersicht).
4. Word-Export (.docx) einer Einzelmethode.
5. Import: bessere Fehlerbehandlung/Vorschau (ohne Vertragsänderung).
6. Import: Historie/Protokoll (neue, rein additive Tabelle(n)) -
   umgesetzt (siehe docs/DECISIONS.md, 2026-12-21).
7. Import: zusätzliche Felder/Spalten - die hier aufgeworfene Frage
   wurde als eigener Meilenstein M10 geklärt (siehe unten) und ist damit
   erledigt.
8. Import: Anhänge/Bilder - bricht die bisher bewusste Entscheidung
   "keine Bilder/Anhänge importieren" aus IMPORT_CONTRACT.md; eigener,
   größerer Entwurf (Datei-Referenzierung, ZIP-Handling, Größenlimit)
   nötig, noch nicht begonnen.

**Abnahme je Baustein:** wie gewohnt eigener Testbericht, PR, CI grün,
persönliche Freigabe vor Merge.

## M10 – Metadaten-Erweiterung Methoden (vorgezogen, siehe docs/DECISIONS.md 2026-12-21)

**Nachtrag 2026-12-25:** Methodentyp (Feld, Referenzliste `method_types`,
Verwaltungsseite, Suchfilter, Import-/Export-Spalte) wurde auf
ausdrücklichen Wunsch des Projektverantwortlichen vollständig wieder
entfernt (siehe docs/DECISIONS.md) - die übrigen drei hier beschriebenen
Felder (Kurzbeschreibung, Durchführungsort, Schlagwörter) bleiben
bestehen. Die Beschreibung unten ist der ursprüngliche, historische
Umsetzungsstand.

Auf ausdrückliche Beauftragung des Projektverantwortlichen vier der in
PROJECT_SPEC.md Abschnitt 18 ("Langfristige Erweiterungen") gelisteten
Zusatzfelder vorgezogen: Kurzbeschreibung, Methodentyp, Durchführungsort,
Schlagwörter. Alle vier bewusst **optional**, keines Teil der sechs
fachlichen Pflichtfelder (PROJECT_SPEC.md Abschnitt 4). Betrifft
Datenmodell, Formular (F-04), Detailseite (F-03), Suche (F-02),
PDF/Word-Export (F-06/F-11) und Import/Export-Schema (F-08/F-11,
IMPORT_CONTRACT.md/EXPORT_CONTRACT.md Formatversion 2).

1. Datenmodell: neue Referenzliste `method_types` (verwaltbar, analog
   Phase/Sozialform, aber optional), neue Tabelle `tags` +
   Pivot `method_version_tag` (frei vergeben, keine eigene
   Verwaltungsoberfläche), drei neue Spalten auf `method_versions`.
2. Formular/Detailseite: neue Felder in Erfassungsmaske und Detailseite,
   neue Verwaltungsseite für Methodentypen.
3. Suche: neue Filter (Methodentyp, Durchführungsort), Kurzbeschreibung
   als Vorschau-Teaser, `search_text`-Snapshot erweitert.
4. PDF-/Word-Export: beide Einzelexporte inhaltlich deckungsgleich um die
   neuen Felder ergänzt.
5. Import/Export: Formatversion 2 (vier neue, optionale Spalten,
   rückwärtskompatibel zu Formatversion 1).

**Abnahme:** wie gewohnt Testbericht, PR, CI grün, persönliche Freigabe
vor Merge.

## Nach 1.0.0

Fest geplante Erweiterungen ohne festes Releasedatum: weitere
Metadaten/Filter, Suchverbesserungen und Mehrfachaktionen; Einreichung und
fachliche Freigabe; differenzierte Inhaltsrechte und schrittweise Öffnung.
Kann-Features: Materialbibliothek, externe Ablaufplanlinks,
Fehlerberichte, Favoriten (Vorschlag). Keine dieser Funktionen ohne neue
Freigabe entwickeln.
