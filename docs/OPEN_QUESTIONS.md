# OPEN_QUESTIONS.md – Offene Voraussetzungen je Meilenstein

Offene O-Nummern jeweils vor Umsetzung des betreffenden
Entwicklungsmeilensteins klären; keine vorzeitige Festlegung späterer
technischer Details.

| ID | Bis | Offener Punkt / erforderliche Entscheidung |
|---|---|---|
| O01 | M01 | Konkretes STRATO-Paket, PHP-/DB-Versionen, Erweiterungen, Webroot, Dateirechte, Speicher/Laufzeit, Uploadgrenzen, ausgehendes HTTPS, Zeitplaner. Hosting real testen. |
| O02 | M01 | Laravel-/React-Versionen, Inertia.js bestätigen, PDF-/Merge-/QR-/XLSX-/Editor-Bibliotheken und Lizenzen kompatibel auswählen. |
| O03 | M01 | Privates Repository `VDBS-e-V/methodenmatrix` einrichten, Zugriff und Branch-Schutz/PR-Regeln. |
| O04 | M01 | **Entschieden (2026-12-15, siehe DECISIONS.md):** MIT-Lizenz, `LICENSE`-Datei im Repository-Root, `composer.json` entsprechend aktualisiert. Lizenzen der Drittbibliotheken sind bereits über die automatisierte Abhängigkeits-/Lizenzprüfung (M01-A08) abgedeckt; eine gesonderte Prüfung der Lerninhalte (Methodentexte selbst) ist nicht Teil dieser technischen Entscheidung und bleibt bei Bedarf gesondert zu klären. |
| O05 | M01/M08 | Installer-Initialisierung sicher schützen, Notfallzugang zu Wiederherstellung bei defekter App oder ausgefallenem SSO abstimmen, ohne normale lokale Benutzerverwaltung einzuführen. |
| O06 | M02 | Portal-Version/Commit, reale Basis-URL, Test-/Produktiv-Clients, genaue Callback-URLs, Sitzungsbindung, Katalog-Paginierung und Scope-Grant technisch verifizieren. Rollenvereinigung und getrennte Scopes beschlossen; VP-01–VP-06 einschließlich VP-05 vor M02 abnehmen. |
| O07 | M02 | Selektive Abmeldung: aktuelle Sitzung oder alle Geräte je App, bestehende Clients/Back-Channel-Logout, Verhalten bei Ausfall und Abbruch, Rückleitung. |
| O08 | M02 | Userinfo aktuell pro geschützter Anfrage, kein anfrageübergreifender Rechtecache. Benannter Limiter nach verifizierter Client-/Benutzer-ID plus aggregierte Schutzgrenzen. Konkrete Limits, Lastprofil, Timeout/Refresh und zentrale Sitzungsprüfung auf STRATO testen. |
| O09 | M03 | Konkretes Datenbankschema, Größen- und Textgrenzen, Lock-Timeout und genaue Wiederherstellungs-/Aufbewahrungsregeln. Verbindlich: mehrere historische Stände, 60 Tage erreichbar; Fristbeginn und Bereinigung konkretisieren. Eigentümerrechte und Konflikte fremder Entwürfe klären. |
| O10 | M03/M04 | Bestätigungsdialoge und Löschregeln, inklusive Referenzen aus Entwürfen und Sicherungsständen; Bearbeitungsrechte bei Sperren. |
| O11 | M04 | Mapping einer Reihe zu einer oder mehreren Qualifikationen; Verhalten bei deaktivierten IDs; Startliste ggf. anpassen. |
| O12 | M05 | Zeitfilter beschlossen: Minimum ≤ Budget mit Warnung bei max > Budget. Filterkombination, Materialfilter, Relevanzgewichtung, sofortige Aktualisierung vs. Anwenden-Button und Präferenzdetails festlegen. |
| O13 | M06 | Endgültiges Corporate Design wird später bereitgestellt; Übergangsdesign genügt bis zur vereinbarten Ersetzung. Konkrete PDF-Bibliothek, Behandlung inkompatibler PDFs, Reihenfolge angehängter Seiten, Uploadformat-Allowlist und Standardlimit. |
| O14 | M07 | Entschieden (2026-12-13, siehe docs/DECISIONS.md und IMPORT_CONTRACT.md): finales CSV-/XLSX-Schema, Trennzeichen, Mehrfachwerte, HTML-Allowlist, Algorithmus und Schwellenwerte des fehlertoleranten Titelvergleichs, Schutz fremder Entwürfe, zeilenweiser Teilimport, Formatversion. |
| O15 | M08 | Vollständig entschieden (2026-12-14, siehe docs/DECISIONS.md): Backupformat (eine ZIP-Datei aus DB-Dump + Anhängen) und Restore-Weg (über den Assistenten, nicht nur Dokumentation) festgelegt. Signaturschlüssel (`UPDATE_SIGNING_PRIVATE_KEY`) liegt laut Projektverantwortlichem bereits als GitHub-Secret vor. Recovery-Verhalten bei einer abgebrochenen Update-/Restore-Ausführung ebenfalls entschieden und umgesetzt: Wartungsmodus bleibt bei jedem Fehler aktiv, kein automatischer Rollback bereits kopierter/geänderter Daten (nicht atomar nachbildbar auf STRATO Shared Hosting ohne Konsole); Administration wird auf die letzte Datensicherung verwiesen (siehe docs/BETRIEB.md Abschnitt 7). Nur noch offen: reale Praxistests auf STRATO selbst (Paket C). |
| O16 | M08 | 90-Tage-Bereinigung auf Shared Hosting: Hosting-Planer prüfen, anfragebasierte Bereinigung allein kann bei Inaktivität Frist überschreiten; tatsächlichen Mechanismus abnehmen. |
| O17 | M08 | Zentrale Impressums-/Datenschutz-URLs, anwendungsspezifische Informationen, Testgruppe und Produktivfreigabe. |
| O18 | Nach MVP | Feinberechtigungen: Vererbung/Konflikte zwischen Methode, Phase und Reihen, externe Rollen, Freigaben und Lizenzprüfung. Prüfworkflow einschließlich genauer Behandlung der eingereichten Workshop-/Methodenkonzepte und der Rechte zur fachlichen Freigabe. |
| O19 | M02 | **Neu (M01):** Ob die Rolle `school` (siehe Vereinigungsprinzip-Beispiel in SSO_CONTRACT.md) im MVP überhaupt als bekannte/zugelassene Rolle registriert wird, oder ob sie ausschließlich als zukünftiges Beispiel zu verstehen ist. Vor Implementierung des Rollenmappings in M02 klären, damit sie nicht versehentlich als MVP-Rolle berücksichtigt wird. |
| O20 | Betrieb/Entwicklung | **Neu (2026-12-16):** `composer install` schlägt bei einem Entwickler mit PHP 8.5 fehl, da `inertiajs/inertia-laravel` in der gesperrten Version `v1.3.4` PHP nur bis `~8.4.0` deklariert (geprüft: die gesamte v1.x-Reihe von `inertiajs/inertia-laravel` endet bei v1.3.4; erst `v2.0.0+` erlaubt PHP `^8.1.0`, also auch 8.5, zugleich wird dort erstmals Laravel 12/13 deklariert). Ein Upgrade auf `inertiajs/inertia-laravel` v2 ist ein Major-Versionssprung mit eigenem Testaufwand (u. a. Verhalten von Asset-Versionierung/History) und damit keine "kleine Entscheidung" nach AGENTS.md. Bis zur Entscheidung: lokal bei PHP 8.2–8.4 bleiben (CI testet gegen 8.3). Zu klären: jetzt gezielt auf `inertiajs/inertia-laravel` ^2.0 anheben (mit eigenem Testdurchlauf) oder vorerst auf PHP 8.5 verzichten. |

Diese Entscheidungen ersetzen widersprechende Altanforderungen auch in den
begleitenden Markdown-Dateien. Revision 0.6 entscheidet: Vereinigungsprinzip,
VP-05 als M02-Pflicht, anfrageaktuelle Rechte ohne Cross-Request-Cache und
getrennten Katalog-Scope. Die konkreten Lastgrenzen, Portal-Version und
Implementierungsdetails bleiben zu verifizieren.
