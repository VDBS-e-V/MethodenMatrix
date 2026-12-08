# ACCEPTANCE_TESTS.md – Testkatalog

Es wurden noch **keine Softwaretests ausgeführt**. Die Freigabe eines
Meilensteins erfolgt erst nach realen Tests und dokumentierten Ergebnissen
(siehe AGENTS.md für das Nachweisformat je Testfall und die
Fehlerpriorität).

## Mindestumfang der Abnahme je Meilenstein

| Meilenstein | Nachweis |
|---|---|
| M01 | Installation ohne Konsole, sicherer Webroot, getrennte Umgebungen. |
| M02 | Echte SSO-Integration, Mehrfachrollen, Rollenentzug, zentrale Sitzungen, Qualifikationskatalog, selektive Abmeldung, VP-05/Nonce-Fix und Last-/Regressionstests. |
| M03/M04 | Pflichtfelder, eigentümergeschützte Entwürfe, Publikation, 60-Tage-Historie, Bearbeitungssperre, Zuordnungen und persönliche Phasenreihenfolge. |
| M05 | Volltextsuche, flexibler Dauerfilter mit Warnung, Berechtigungsgrenzen, Personalisierung, mobile Nutzung. |
| M06 | PDF mit Bildern/Tabellen/QR und Anhängen, Entwurfskennzeichnung, geschützte Downloads. |
| M07 | CSV/XLSX-Import nur als neue Entwürfe, Fehlerkorrektur, Duplikatwarnung, vollständige Dokumentation. |
| M08 | Signierte Updates, Backup/Restore, Protokolle, Praxistest und persönliche Produktivfreigabe. |

## M01 – Technisches Grundgerüst

### Automatisierte systemeigene Tests

- **M01-A01:** Clean-Build mit Lockfiles und Testdatenbank; Build
  reproduzierbar, Assets lokal verfügbar, keine CDN-Anfragen.
- **M01-A02:** Installer mit gültigen und falschen DB-Daten, fehlender
  Erweiterung, nicht beschreibbarem Verzeichnis; Erfolg nur bei erfüllten
  Voraussetzungen, verständliche Fehler ohne Passwortausgabe.
- **M01-A03:** Installer ohne gültiges Setup-Geheimnis, erneuter Aufruf
  nach Installation, parallele Initialisierung; keine unautorisierte
  Initialisierung und keine doppelten Migrationen.
- **M01-A04:** Migrationen auf leerer Datenbank, Wiederholungsversuch;
  konsistentes Schema, Standardwerte einmalig, null Beispielmethoden.
- **M01-A05:** Zugriff auf `.env`, private Verzeichnisse, `vendor`, Logs,
  Speicher und Konfiguration; 403/404, keinerlei Inhalt.
- **M01-A06:** Ungeschützte Informationsseite und geschützte Route ohne
  SSO; nur öffentliche Seite zugänglich. Kein Auth-Bypass.
- **M01-A07:** Fehlerseiten bei Produktionseinstellung; keine
  Stacktraces, Pfade, Schlüssel oder Verbindungsdaten.
- **M01-A08:** Abhängigkeitsscan und Lizenzinventar; bekannte kritische
  Probleme blockieren, Entscheidungen protokolliert.

### Reale Systemtests auf STRATO

- **M01-S01:** Leeres Verzeichnis und DB bereitstellen, Paket hochladen,
  Domain auf `public` richten, Installer im Browser vollständig
  durchlaufen. Kein SSH, kein Composer/npm auf dem Server. Erwartet:
  funktionsfähige Grundseite nach Neustart des Browsers.
- **M01-S02:** Absichtlich fehlerhafte DB-Angabe korrigieren,
  Installation erneut fortsetzen; kein Datenverlust und keine
  ungeschützte Zwischeninstallation.
- **M01-S03:** Direktzugriffe auf private Pfade und SFTP-Struktur
  prüfen; Test-/Produktivparameter bleiben getrennt.

### Nutzertests

- **M01-U01** (Administration): Paket anhand ausschließlich der Anleitung
  installieren; Erfolg ohne Konsolenzugriff und ohne Hilfe des Agenten.
- **M01-U02** (Administration): falsche DB-Daten bewusst eingeben;
  Ursache anhand Meldung finden und beheben.
- **M01-U03** (Projektverantwortliche Person): horizontale Navigation auf
  Desktop und Smartphone prüfen.

### Abnahme und Lieferumfang

Installationspaket 0.1.0, Hosting-Prüfbericht,
Versions-/Lizenzentscheidung, Installationsanleitung, PR und Tests.
T01–T04 nachweisen. Keine Produktivfreigabe. M02 erst nach persönlicher
Freigabe.

## M02 – SSO und Berechtigungen (ergänzende Testfälle Rev. 0.6)

- **M02-E01** (automatisiert): Einzel- und Mehrfachrollen gemäß
  Rollenmatrix prüfen; unbekannte Rolle gewährt nichts; gesperrtes Konto
  und fehlende Clientfreigabe übersteuern jede Kombination. Fremde
  Entwürfe trotz `team + coordination` verweigern (erneut in M03 prüfen).
- **M02-E02** (automatisiert): Zwei parallele Autorisierungsvorgänge für
  denselben Client und Benutzer in wechselnder Abschlussreihenfolge;
  korrekte Nonce je Code; falsche/fehlende Nonce, Replay, falscher
  `state`, abgelaufene Vorgänge ablehnen. Refresh darf keine fremde Nonce
  verwenden; `auth_time` unverändert.
- **M02-E03** (automatisiert): Userinfo innerhalb einer Anfrage nur
  einmal; nächste Anfrage nach Rollenentzug, Sperre oder
  Qualifikationsentzug erhält aktuelle Daten. 429, Timeout, 5xx
  verhindern geschützte Antworten; kein stale Fallback. Gleichzeitige
  Refreshes koordinieren.
- **M02-E04** (automatisiert): Katalog mit gültigem Token, Scope und
  Verwaltungsrolle 200; ohne Token 401; ohne Scope oder aktuelle
  Verwaltungsrolle 403; Client-Sperre verhindert Zugriff. Team-Token mit
  künstlich angefordertem Scope darf keinen Katalog abrufen. Inaktive IDs
  sichtbar, keine Personendaten.
- **M02-E05** (Systemtest): STRATO-Lasttest mit gemeinsamem Ausgangsnetz,
  mehreren Konten und Clients; zunächst vorgeschlagene Mindestlast 20
  gleichzeitige Sitzungen, dann realistisch erwartete Spitzenlast plus
  Reserve (vor Test bestätigen).
- **M02-E06** (Nutzertest): Zwei parallele Login-Tabs; Person mit
  mehreren Rollen prüft sichtbare Aktionen; Teamende dürfen den Katalog
  nicht nutzen.
- **M02-E07** (Systemtest): Regression vorhandener Portal-Clients, soweit
  Testzugänge verfügbar.

## M03/M04 – Methodenverwaltung, Workshop-Reihen, Phasen

Mit zwei Verwaltungsberechtigten und Administration eigene/fremde
Entwürfe über Listen, Zähler, direkte URLs, API, Vorschau und Downloads
prüfen; nur eigene bzw. Admin-Zugriffe zulassen. Eigentümerrecht nach
Rollenentzug sperren. Mehrere Veröffentlichungen mit unterschiedlichen
Dateien und Zuordnungen anlegen, innerhalb der Frist wiederherstellen und
nach Ablauf Zugriff verhindern.

- **M04-A06:** Persönliche Reihenfolge anpassen, neue Phase zentral
  hinzufügen (am Ende), Phase umbenennen (Position unverändert), zulässig
  löschen (entfernt), zentrale Reihenfolge ändern (persönlich
  unverändert), zurücksetzen (zentraler Standard). Zwei Konten unabhängig
  testen.

## M05 – Suche

- **M05-A03:** Zeitbudget 20 Minuten; 10–20 ohne Warnung, 15–25 und
  20–40 mit Warnung, 21–40 ausgeblendet. In Tabelle, Karten und weiteren
  Suchansichten prüfen; Teamende beurteilen Verständlichkeit der Warnung.

## M06/M08 – PDF, Backup/Restore

Historische Bilder und Anhänge mehrerer Stände nach Änderung und
Wiederherstellung prüfen; abgelaufene Stände nicht mehr abrufbar, keine
weiterhin benötigten Dateien löschen. Backup/Restore mit mehreren
Ständen und Fristen auf Test-Webspace prüfen.

## M07 – Import

- **M07-A05:** exakte, normalisierte und ähnlich geschriebene Titel sowie
  eindeutig unterschiedliche Titel im Bestand und in Importdatei prüfen;
  Schwellenwerte vor Umsetzung anhand Testdaten dokumentieren. Warnung
  bestätigen oder überspringen, keine Änderung bestehender Methoden.
  Prüfung gegen fremde Entwürfe ohne Offenlegung; Import erzeugt eigene
  Entwürfe.
