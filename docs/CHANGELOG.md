# CHANGELOG.md

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
Versionierung nach [Semantic Versioning](https://semver.org/lang/de/).
Softwareversionen sind unabhängig von der 60-Tage-Änderungshistorie
einzelner Methoden (siehe PROJECT_SPEC.md).

## [Unreleased] – M01 in Arbeit

### Hinzugefügt

- Projektdokumentation (PROJECT_SPEC.md, AGENTS.md, ROADMAP.md,
  VEREINSPORTAL_REQUIREMENTS.md, SSO_CONTRACT.md, IMPORT_CONTRACT.md,
  ACCEPTANCE_TESTS.md, DECISIONS.md, OPEN_QUESTIONS.md, PROGRESS.md) aus
  Projektplanung Revision 0.6 übernommen.
- Technisches Grundgerüst (M01.3): Laravel/Inertia/React, Modul-Platzhalter,
  öffentliche Informationsseite, zentrale Fehlerseite, Design-Tokens.
- Browser-Installer (M01.4): Setup-Geheimnis, Systemprüfung,
  Anwendungs-/Datenbankkonfiguration mit Verbindungstest, Migrationen
  inkl. Standard-Phasen/-Sozialformen, optionale
  Vereinsportal-Grundkonfiguration, Sperre nach Abschluss.
- Release-Paketierung (M01.5): `scripts/release/build-release.sh` und
  `.github/workflows/release.yml` erzeugen ein SFTP-fertiges ZIP
  (kompilierte Assets, `vendor/`, ohne Tests/Dev-Tooling/`.env`) samt
  SHA-256-Prüfsumme; `docs/INSTALLATION.md` als eigenständige
  Installationsanleitung.
