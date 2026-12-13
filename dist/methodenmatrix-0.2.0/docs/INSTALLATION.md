# INSTALLATION.md – Installationsanleitung (Paket 0.1.0, M01)

Diese Anleitung richtet sich an die Administration des Vereins und setzt
**keinen** Konsolen-/SSH-Zugriff voraus (STRATO Shared Webspace ohne
Konsole, siehe PROJECT_SPEC.md Abschnitt 13). Sie deckt die Installation
einer **leeren** Anwendung ab (Milestone M01, Paket 0.1.0); Updates
bestehender Installationen (signierte Update-Pakete) sind erst ab M08
vorgesehen und hier nicht beschrieben.

Für die Installation wird ausschließlich diese Anleitung benötigt
(Abnahmekriterium M01-U01). Bei Unklarheiten vorab Rücksprache mit dem
Projektverantwortlichen halten.

## 1. Voraussetzungen

- STRATO-Hosting-Paket mit PHP 8.3 (siehe `composer.json` für die exakte
  Mindestversion) und den Erweiterungen mbstring, dom, fileinfo, mysqli
  bzw. pdo_mysql, zip, gd, xml, curl, openssl. Die exakte Verfügbarkeit
  dieser Erweiterungen auf dem konkreten STRATO-Paket ist Teil der noch
  offenen Verifikation O01 (docs/OPEN_QUESTIONS.md) und wird beim ersten
  realen Testlauf (M01-S01) geprüft; der Installer weist fehlende
  Erweiterungen in Schritt 3 unten ohnehin verständlich aus.
- Eine leere MySQL-/MariaDB-Datenbank samt Zugangsdaten (Host, Port,
  Datenbankname, Benutzer, Passwort), separat von jeder späteren
  Testinstallation (AGENTS.md: strikte Trennung von Test- und
  Produktivdatenbanken).
- SFTP-Zugangsdaten für den Webspace.
- Eine für die Anwendung vorgesehene Domain bzw. Subdomain.
- Die Datei `methodenmatrix-0.1.0.zip` sowie die zugehörige
  `methodenmatrix-0.1.0.zip.sha256` (siehe Abschnitt 2).

## 2. Paket beziehen und Integrität prüfen

Das Installationspaket wird außerhalb des Webspace gebaut (lokal kein
Composer/npm auf STRATO nötig, siehe PROJECT_SPEC.md Abschnitt 13) und
als GitHub-Release-Anhang bzw. CI-Artefakt bereitgestellt
(`.github/workflows/release.yml`). Es enthält bereits kompilierte
Frontend-Assets und `vendor/` – **kein** `composer install`/`npm install`
auf dem Server nötig.

Nach dem Download die Prüfsumme kontrollieren, bevor das Paket entpackt
oder hochgeladen wird:

```bash
sha256sum -c methodenmatrix-0.1.0.zip.sha256
```

Nur bei Erfolgsmeldung (`OK`) fortfahren. Bei einer Abweichung das Paket
**nicht** verwenden und erneut beziehen.

Anschließend lokal entpacken; es entsteht ein Ordner
`methodenmatrix-0.1.0/` mit u. a. `app/`, `bootstrap/`, `config/`,
`database/`, `public/`, `resources/`, `routes/`, `storage/`, `vendor/`,
`artisan`, `composer.json`, `composer.lock`, `.env.example` und dieser
Anleitung unter `docs/`.

## 3. Hochladen per SFTP

1. Mit dem SFTP-Client (z. B. FileZilla, WinSCP) in ein **leeres**
   Zielverzeichnis auf dem Webspace verbinden (M01-S01).
2. Den gesamten Inhalt von `methodenmatrix-0.1.0/` in dieses
   Zielverzeichnis hochladen (inklusive versteckter Dateien wie
   `public/.htaccess`).
3. Schreibrechte für `storage/` und `bootstrap/cache/` sicherstellen
   (auf den meisten STRATO-Paketen sind hochgeladene Verzeichnisse
   bereits mit passenden Rechten für den eigenen Account versehen; bei
   Bedarf im SFTP-Client auf 755/775 setzen).

## 4. Domain auf `public/` richten

Nur das Verzeichnis `public/` darf als Webroot erreichbar sein; alle
anderen Verzeichnisse (`app/`, `bootstrap/`, `config/`, `database/`,
`storage/`, `vendor/`, `docs/`, `.env`) müssen außerhalb des
Domain-Zielverzeichnisses liegen (PROJECT_SPEC.md Abschnitt 13,
M01-A05).

Im STRATO-Kundenmenü das **Startverzeichnis der Domain** auf den
hochgeladenen Unterordner `public` setzen (üblicher Weg bei
STRATO-Shared-Hosting-Paketen für Anwendungen mit eigenem Public-Ordner;
der genaue Menüpfad ist paketabhängig und wird beim realen Testlauf auf
STRATO verifiziert, siehe O01 in docs/OPEN_QUESTIONS.md).

**Falls das genutzte STRATO-Paket kein Startverzeichnis unterhalb des
Domain-Ordners erlaubt** (Ausweichlösung, nur falls nötig): den Inhalt
von `public/` stattdessen direkt in das Domain-Hauptverzeichnis
hochladen, alle übrigen Ordner (`app/`, `bootstrap/`, …) eine Ebene
darüber, und in `index.php` die beiden `require`-Pfade
(`__DIR__.'/../vendor/autoload.php'` und
`__DIR__.'/../bootstrap/app.php'`) entsprechend auf die neue relative
Lage anpassen. Diese Variante ist weniger sicher gekapselt und sollte
nur nach Rücksprache mit dem Projektverantwortlichen verwendet werden,
falls O01 ergibt, dass die bevorzugte Variante nicht verfügbar ist.

## 5. Installer aufrufen

1. Die Domain im Browser aufrufen. Beim allerersten Aufruf legt die
   Anwendung automatisch eine `.env`-Datei samt `APP_KEY` an (kein
   manueller Schritt nötig) und leitet auf `/install` weiter.
2. **Setup-Geheimnis ablesen:** Per SFTP die Datei
   `storage/app/install-secret.txt` öffnen (liegt außerhalb von
   `public/`, daher nicht per Browser erreichbar) und den darin
   enthaltenen Code in das Installer-Formular eintragen. Dieser Schritt
   verhindert eine unautorisierte Initialisierung durch Dritte
   (M01-A03).
3. **Systemprüfung:** Der Installer zeigt PHP-Version, benötigte
   Erweiterungen und Schreibrechte an. Erst bei vollständig erfüllten
   kritischen Prüfungen lässt sich fortfahren.
4. **Anwendungs-URL und Datenbank:** Die öffentliche URL der Anwendung
   sowie die Datenbankzugangsdaten eingeben. Der Installer testet die
   Verbindung mit einer echten Datenbankabfrage, bevor etwas gespeichert
   wird, und zeigt bei falschen Angaben eine verständliche
   Fehlermeldung ohne Preisgabe des Passworts (M01-A02).
5. **Migrationen:** Der Installer legt das Datenbankschema an und befüllt
   ausschließlich die Standard-Phasen und -Sozialformen aus
   PROJECT_SPEC.md Abschnitt 10 – **keine** Beispielmethoden (M01-A04).
   Ein versehentlicher erneuter Aufruf dieses Schritts dupliziert keine
   Daten.
6. **Vereinsportal-Grundkonfiguration (optional):** Basisangaben zum
   Vereinsportal lassen sich bereits hinterlegen; die eigentliche
   OIDC-Anmeldung wird erst mit M02 funktionsfähig (SSO_CONTRACT.md).
   Dieser Schritt kann übersprungen und später nachgeholt werden, sobald
   das Vereinsportal bereitsteht.
7. **Abschluss:** Nach dem letzten Schritt sperrt die Anwendung den
   Installer dauerhaft (`storage/app/installed.lock`). Ein erneuter
   Aufruf von `/install` liefert danach 404, ein versehentlicher
   zweiter Durchlauf der Einrichtung ist damit ausgeschlossen
   (M01-A03).

## 6. Nach der Installation prüfen

- Direktaufruf von `.env`, einem Pfad unterhalb von `storage/`, `vendor/`
  oder einer Logdatei über die Domain muss 403/404 ohne Inhalt liefern
  (M01-A05, M01-S03).
- Die öffentliche Informationsseite ist ohne Anmeldung erreichbar; es
  gibt noch keine Methodeninhalte und keine funktionierende Anmeldung
  vor M02 (M01-A06).
- Bei einer absichtlich falschen Zwischen-Konfiguration (z. B. zunächst
  falsche DB-Zugangsdaten) darf keine unvollständige, ungeschützte
  Installation nutzbar bleiben (M01-S02).

## 7. Fehlerbehebung

| Symptom | Mögliche Ursache |
|---|---|
| Datenbankverbindung schlägt fehl | Host/Port/Name/Zugangsdaten prüfen; manche STRATO-Datenbanken sind nur über einen internen Hostnamen statt `localhost` erreichbar. |
| Weiße Seite / Serverfehler 500 | Schreibrechte für `storage/` und `bootstrap/cache/` prüfen; PHP-Version/Erweiterungen gegen Abschnitt 1 prüfen. |
| Installer startet nicht neu nach Abbruch | `storage/app/installed.lock` existiert nur nach vollständigem Abschluss; bis dahin kann der Installer jederzeit fortgesetzt werden. |
| Setup-Geheimnis unbekannt/verloren | Erneut per SFTP `storage/app/install-secret.txt` auslesen, solange die Installation nicht abgeschlossen ist. |

Bei weiteren Problemen den Projektverantwortlichen kontaktieren und dabei
PHP-Version, Fehlermeldung (ohne Zugangsdaten) und den betroffenen
Installationsschritt mitteilen.
