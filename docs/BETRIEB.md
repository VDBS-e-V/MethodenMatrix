# BETRIEB.md – Betriebsanleitung (ab M08, Browser-Update-Assistent)

Diese Anleitung richtet sich an die Administration des Vereins und
beschreibt den Betrieb einer **bereits installierten** Anwendung: Updates
einspielen, Datensicherung/Wiederherstellung und technische
Systemübersicht über den Browser-Update-Assistenten
(`/update/dashboard`). Die Erstinstallation einer leeren Anwendung ist
davon getrennt und in [INSTALLATION.md](INSTALLATION.md) beschrieben.

Wie dort gilt: **kein** Konsolen-/SSH-Zugriff nötig (STRATO Shared
Webspace ohne Konsole). Alle hier beschriebenen Schritte laufen über den
Browser.

## 1. Zugang zum Update-Assistenten

1. `/update` im Browser aufrufen.
2. Per SFTP die Datei `storage/app/update-secret.txt` öffnen (liegt
   außerhalb von `public/`, daher nicht per Browser erreichbar) und den
   darin enthaltenen Code in das Formular eintragen.
3. Im Unterschied zum einmaligen Setup-Geheimnis des Installers bleibt
   das Update-Geheimnis nach Gebrauch gültig – es muss also nicht für
   jeden Vorgang neu abgelesen werden, kann aber bei Bedarf jederzeit per
   SFTP nachgeschlagen werden.

Nach erfolgreicher Eingabe erscheint das Dashboard mit technischer
Systemübersicht und allen Aktionen dieser Anleitung. Eine **Kurzhilfe**
mit denselben Kernpunkten ist dort direkt oberhalb der Übersicht
aufklappbar.

## 2. Technische Systemübersicht lesen

Das Dashboard zeigt auf einen Blick:

- **Version** und **PHP-Version** der laufenden Installation.
- **Freier Speicherplatz** auf dem Webspace.
- **Datenbankverbindung**: Ergebnis einer echten Verbindungsprüfung, nicht
  nur der hinterlegten Zugangsdaten – „nicht erreichbar" weist auf ein
  Problem mit Host/Zugangsdaten oder dem Datenbankserver selbst hin.
- **Letzte Datensicherung**: Zeitpunkt der zuletzt heruntergeladenen
  Sicherung (siehe Abschnitt 4); „noch keine Sicherung vorhanden" direkt
  nach der Installation ist normal.
- **Wartungsmodus**: aktiv/inaktiv (siehe Abschnitt 6).
- **Technische Systemprüfung**: dieselbe Prüfung wie beim ursprünglichen
  Installer (PHP-Version, benötigte Erweiterungen inkl. der für
  Paketsignaturen nötigen `sodium`-Erweiterung, Schreibrechte). Hilfreich
  z. B. nach einem Hosting-Wechsel oder wenn ein Update unerwartet
  fehlschlägt.
- **Letzte Systemprotokoll-Einträge** (die jeweils letzten 20; das volle
  Protokoll mit 90 Tagen Aufbewahrung liegt in der Datenbanktabelle
  `system_log_entries` und ist nur über direkten Datenbankzugriff
  vollständig einsehbar, siehe Abschnitt 7).

## 3. Ausstehende Migrationen ausführen

Nach dem Einspielen eines neuen Release-Pakets (Abschnitt 5) zeigt das
Dashboard ausstehende Datenbank-Migrationen an. Über den Button
„… Migration(en) jetzt ausführen" werden sie angewendet; das Ergebnis
wird im Systemprotokoll vermerkt. Ohne ausstehende Migrationen erscheint
stattdessen ein entsprechender Hinweis.

## 4. Datensicherung erstellen

Über „Datensicherung jetzt herunterladen" wird eine ZIP-Datei mit allen
Methoden, Referenzdaten und Anhängen erzeugt und heruntergeladen –
**einschließlich aller noch vorhandenen historischen Stände** (nicht nur
des aktuell veröffentlichten). Die Datei enthält keine Zugangsdaten oder
Secrets.

**Empfehlung:** regelmäßig sichern und zusätzlich **vor jedem Update**
(Abschnitt 5) und **vor jeder Wiederherstellung** (Abschnitt 6). Die
heruntergeladene Datei außerhalb des Webspace aufbewahren (lokal oder bei
einem separaten Speicherort) – ein Datenverlust auf dem Webspace selbst
würde sonst auch die dort erzeugte Sicherung mit betreffen.

## 5. Signiertes Release-Paket einspielen

1. Neues Release-Paket (`.zip`) und die zugehörige Signaturdatei
   (`.zip.sig`) aus dem GitHub-Release des Projekts herunterladen (nicht
   entpacken).
2. Vor dem Einspielen: aktuelle Datensicherung herunterladen
   (Abschnitt 4).
3. Beide Dateien im Formular „Signiertes Release-Paket einspielen"
   auswählen und „Paket einspielen" klicken.
4. Die Anwendung prüft die Signatur, bevor irgendetwas verändert wird.
   Bei ungültiger Signatur bleibt die Installation unverändert, und es
   erscheint eine Fehlermeldung.
5. Bei gültiger Signatur aktiviert die Anwendung automatisch den
   Wartungsmodus, ersetzt die Programmdateien und führt ausstehende
   Migrationen durch. Nach erfolgreichem Abschluss wird der
   Wartungsmodus automatisch wieder deaktiviert.
6. Schlägt ein Schritt fehl, siehe Abschnitt 6 (Fehlerverhalten).

## 6. Wiederherstellung aus einer Datensicherung

**Ersetzt ALLE Methoden, Referenzdaten und Anhänge durch den Stand der
hochgeladenen Sicherung und kann nicht rückgängig gemacht werden.** Nur
verwenden, wenn der aktuelle Datenstand tatsächlich verworfen werden
soll (z. B. nach einem fehlgeschlagenen Update oder einem schweren
Datenfehler).

1. Falls noch nicht geschehen: aktuelle Datensicherung herunterladen
   (Abschnitt 4), falls der jetzige Stand später doch noch gebraucht
   wird.
2. Im Formular „Wiederherstellung" die zuvor heruntergeladene
   Sicherungsdatei auswählen.
3. Der Browser fragt zusätzlich eine Bestätigung ab, da dieser Schritt
   nicht rückgängig zu machen ist.
4. Nach „Wiederherstellen" aktiviert die Anwendung automatisch den
   Wartungsmodus, ersetzt sämtliche Datenbankinhalte und Anhänge durch
   den Stand der Sicherung und deaktiviert den Wartungsmodus nach
   erfolgreichem Abschluss wieder automatisch.

## 7. Wartungsmodus und Fehlerverhalten

Der Wartungsmodus lässt sich zusätzlich manuell über den Button
„Wartungsmodus aktivieren/deaktivieren" schalten (z. B. für eine geplante
Wartungspause unabhängig von einem Update). Beim Aktivieren wird dieser
Browser kurz zur Startseite weitergeleitet (Laravels dokumentierter
Geheimnis-Bypass) – anschließend einmal zurück zu `/update/dashboard`
navigieren.

**Wichtig – bewusste Entscheidung (siehe docs/DECISIONS.md, 2026-12-14):**
Schlägt das Einspielen eines Release-Pakets oder eine Wiederherstellung
an irgendeiner Stelle fehl, bleibt der Wartungsmodus **absichtlich
aktiv** und es findet **kein automatisches Zurückrollen** bereits
übertragener Dateien statt – ein atomares Rollback ist auf STRATO
Shared Hosting ohne Konsolenzugriff nicht zuverlässig umsetzbar. In
diesem Fall:

1. **Nicht** sofort einen weiteren Versuch starten.
2. Die Fehlermeldung im Dashboard sowie die zugehörigen Einträge im
   Systemprotokoll notieren.
3. Den Projektverantwortlichen informieren, bevor weitere Schritte
   unternommen werden.
4. Falls eine aktuelle Datensicherung vorliegt (Abschnitt 4), steht die
   Wiederherstellung (Abschnitt 6) als Weg zurück zu einem bekannten,
   funktionierenden Stand zur Verfügung – aber nur mit **vor** dem
   fehlgeschlagenen Vorgang erzeugten Sicherungen.

## 8. Systemprotokoll

Alle sicherheitsrelevanten und betrieblichen Ereignisse (Migrationen,
Wartungsmodus, Paket-Installationen, Datensicherung/Wiederherstellung,
fehlgeschlagene Vorgänge) werden mit Zeitstempel in der
Datenbanktabelle `system_log_entries` festgehalten und automatisch nach
90 Tagen gelöscht (ROADMAP.md M08). Das Dashboard zeigt die jeweils
letzten 20 Einträge; für eine vollständige Auswertung ist direkter
Datenbankzugriff (z. B. über das STRATO-Datenbank-Tool) nötig.

## 9. Fehlerbehebung

| Symptom | Mögliche Ursache |
|---|---|
| Update-Geheimnis unbekannt | Erneut per SFTP `storage/app/update-secret.txt` auslesen. |
| „Signatur ungültig" beim Paket-Einspielen | Paket und Signaturdatei stammen nicht aus demselben Release, oder eine der beiden Dateien wurde beim Download/Hochladen verändert – beide Dateien erneut und unverändert aus dem GitHub-Release beziehen. |
| Wartungsmodus bleibt nach einem fehlgeschlagenen Vorgang aktiv | Erwartetes Verhalten, siehe Abschnitt 6 – Projektverantwortlichen kontaktieren, nicht selbst erneut versuchen. |
| „Datenbankverbindung: nicht erreichbar" | Datenbankserver bzw. Zugangsdaten in `.env` prüfen; betrifft meist die gesamte Anwendung, nicht nur den Update-Assistenten. |

Bei weiteren Problemen den Projektverantwortlichen kontaktieren und dabei
Version, Fehlermeldung (ohne Zugangsdaten) und den betroffenen Schritt
mitteilen.
