# CHANGELOG.md – Versionshistorie

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.0.0/),
Versionierung nach [SemVer](https://semver.org/lang/de/). Ausführliche
Einzelheiten, Testnachweise und Freigabedaten je Aufgabe stehen in
[docs/PROGRESS.md](docs/PROGRESS.md); Architektur-/Umsetzungsentscheidungen
in [docs/DECISIONS.md](docs/DECISIONS.md). Nur tatsächlich über den
"Release"-Workflow gebaute und getaggte Versionen (siehe
`.github/workflows/release.yml`, `VERSION`) erscheinen hier als eigener
Abschnitt; der aktuelle Stand der Datei `VERSION` ist `0.2.0`.

## [Unreleased]

Seit `v0.2.0` umgesetzt, aber noch nicht über den Release-Workflow als
eigene Version getaggt (Status laut docs/PROGRESS.md in Klammern).

### Hinzugefügt

- Methodenverwaltung (M03, *in Arbeit*): Datenmodell mit stabiler
  Methodenidentität, Entwurf/veröffentlichtem Stand und mehreren
  historischen Ständen (60 Tage erreichbar); Erfassungs-/Bearbeitungsmaske
  mit lokalem Rich-Text-Editor und Bild-Upload; Vorschau, Veröffentlichen,
  Duplizieren, Archivieren, Löschen; Bearbeitungssperre mit
  Konflikterkennung. Massenverwaltung auf Methodenübersicht ("Ausgewählte
  archivieren") und Entwürfen ("Ausgewählte verwerfen"). Neuer
  Verwaltungsreiter "Qualität" prüft nicht archivierte Methoden auf
  fehlende Pflichtangaben und Hinweise.
- Workshop-Reihen, Phasen- und Sozialform-Verwaltung sowie zentrale
  Verwaltungsübersicht (M04, *in Arbeit*).
- Qualifikationsbasierte Startseite und Volltextsuche mit Filtern,
  Tabellen-/Kartenansicht (M05, *in Arbeit*).
- PDF-Erzeugung je Methode inkl. QR-Link und geschützter Anhänge (M06,
  *getestet*).
- Vorläufiges Corporate Design (VDBS-Designsystem aus dem Vereinsportal:
  Design-Tokens, CSS-Komponentenbibliothek, React-Formularbausteine
  `Field`/`Input`/`Select`/`Checkbox`/`CheckboxGroup`/`Textarea`/
  `PasswordInput`/`FileInput`/`SearchField`/`Button`/`Alert`) – auf allen
  Formular- und Statusmeldungs-Elementen angewendet (*implementiert*).
- JS-Komponententests (Vitest + Testing Library) für die neuen
  Formular-/Alert-Bausteine; diese Datei (`CHANGELOG.md`).
- CSV-/XLSX-Methodenimport mit Vorschau, Validierung, fehlertolerantem
  Titelvergleich und Duplikatentscheidung (M07, *in Arbeit*).
- Browser-Update-Assistent mit signierten Paketen, Wartungsmodus,
  manuellen Backups/Restore und Systemprotokoll (M08, *zur Abnahme*).
- Rich-Text-Editor von Quill auf selbst gehostetes TinyMCE umgestellt
  (inkl. Tabellen-Unterstützung).
- `LICENSE` (MIT) ergänzt.
- Design-Angleichung an das Vereinsportal (2026-12-20/21, *implementiert*):
  Semantik-Tokens auf dieselben, in der Corporate-Design-Vorgabe wörtlich
  genannten Namen umbenannt (`--color-primary`/`-secondary`/`-background`
  usw. statt `--bg-action`/`--bg-brand`/`--bg-page`); Fluid-Type-Scale
  (`clamp()`) für Überschriften/Hero-Titel, neue Abstandsstufe `--space-14`
  (128px), neue Komponenten Wissensbox (`KnowledgeBox`), Reflexionsbox
  (`ReflectionBox`) und Highlight-Markierungsfläche (`Highlight`), neue
  Button-Rolle `activating`, H1 jetzt in der Markenfarbe Lila, Druckstile
  (`@media print`) nach Kap. 12 der Vorgabe, Gruppenfarben vereinheitlicht
  auf Lila.
- Vier neue, optionale Metadatenfelder zu Methoden (M10, 2026-12-21,
  *implementiert*): Kurzbeschreibung (ersetzt als Vorschau-Teaser in der
  Suche den bisherigen reinen Durchführungs-Textausriss, sofern gesetzt),
  Methodentyp (neue, zentral verwaltbare, aber optionale Referenzliste),
  Durchführungsort (drinnen/draußen/beides) und Schlagwörter (frei
  vergeben, automatisch angelegt, ohne eigene Verwaltungsoberfläche).
  Neue Filter in der Suche, Ergänzung in PDF-/Word-Einzelexport sowie im
  Import-/Export-Schema (Formatversion 2, rückwärtskompatibel).
- Import-Historie/Protokoll (M09 Baustein 6, 2026-12-21, *getestet*):
  neue, schreibgeschützte Übersicht `/import/historie` mit einer Zeile
  je bestätigtem Importlauf (importierende Person, Datei, Zeilen-/
  Importiert-/Übersprungen-Anzahl, neu angelegte Workshop-Reihen/
  Schlagwörter).
- Import/Export: neue Spalte `material_nicht_erforderlich`
  (Formatversion 3, rückwärtskompatibel) - entspricht dem "kein
  Material erforderlich"-Schalter im Editor.

### Geändert

- JS-Abhängigkeiten aktualisiert (u. a. ESLint 9, Flat Config) zur
  Behebung gemeldeter Dependabot-Funde.
- Alle Seitentitel nutzen jetzt das Corporate-Design-Markenelement
  `.vdbs-highlight` (gedrehtes Mint-Band, NeulandFont); Header-Menü-Links
  zeigen dasselbe Band zusätzlich zur bestehenden Unterstreichung bei
  Hover/Fokus.
- Fehlerseite (403/404/419/429/500/503) nutzt jetzt das
  Corporate-Design-Markenelement `.vdbs-error-page` (Hero-Titel,
  Schweregrad-Akzentfarbe, große Hintergrund-Statusnummer) statt der
  bisherigen Minimalgestaltung.

### Behoben

- Produktivfehler (`TypeError`) auf `/verwaltung` bei titellosem Entwurf.
- Fehlerseiten-Header zeigte bei ungematchten URLs (z. B. Tippfehler)
  immer den abgemeldeten Zustand, selbst bei gültiger Sitzung.

### Bekannt offen

- Reale STRATO-Praxistests (Installation/Update/Restore,
  SSO-Integrationsabnahme) stehen noch aus (siehe docs/OPEN_QUESTIONS.md
  O16/O17).
- Vite/esbuild-Migration auf Vite 8 zurückgestellt (betrifft nur den
  lokalen Dev-Server, kein Produktivrisiko).
- Nicht-Formular-VDBS-Komponenten (Karten, Tabellen) nutzen weiterhin
  Tailwind-Utility-Markup.

## [0.2.0] – 2026-12-10

### Hinzugefügt

- SSO-Anbindung an das Vereinsportal (OIDC): öffentliche
  Informationsseite, Login, sicherer Callback, serverbasierte Sitzung.
- Rollenmapping nach Vereinigungsprinzip mit zentraler serverseitiger
  Autorisierung, sicherer Abmeldung und Portal-Ausfall-fail-closed.
- Qualifikationskatalog-Zugriff mit eigenem Scope.
- Separate Portal-Clients für Test-/Produktivumgebung.

## [0.1.0] – 2026-12-08

### Hinzugefügt

- Projektgrundgerüst: privates Repository, CI (PHP: Pint/Larastan/PHPUnit;
  JS: ESLint/Build), Laravel 12 + Inertia.js + React 18.
- Grundlayout, horizontale Navigation, responsive Komponenten,
  Design-Tokens (Übergangsdesign).
- Browser-Installer: Setup-Geheimnis, technische Systemprüfung,
  Anwendungs-URL-/Datenbankkonfiguration mit Verbindungstest, Migrationen
  mit Standard-Phasen/-Sozialformen (ohne Beispieldaten), dauerhafte
  Installationssperre.
- Release-Workflow für ein SFTP-fertiges, signiertes Installationspaket
  mit SHA-256-Prüfsumme.

[Unreleased]: https://github.com/VDBS-e-V/MethodenMatrix/compare/v0.2.0...HEAD
[0.2.0]: https://github.com/VDBS-e-V/MethodenMatrix/compare/aab3cc3e2b6b55d89a3170dec3b655defdd0805e...v0.2.0
[0.1.0]: https://github.com/VDBS-e-V/MethodenMatrix/commit/aab3cc3e2b6b55d89a3170dec3b655defdd0805e

Hinweis: Nur `v0.2.0` ist aktuell als Git-Tag vorhanden. Die Version
`0.1.0` wurde als Paket (`methodenmatrix-0.1.0.zip`, siehe
docs/PROGRESS.md M01) aus dem Commit oben gebaut, aber nicht zusätzlich
getaggt; der Link verweist daher auf den Commit statt auf einen Tag.
