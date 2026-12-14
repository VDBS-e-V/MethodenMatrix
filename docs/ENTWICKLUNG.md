# ENTWICKLUNG.md – Entwicklerdokumentation

Richtet sich an Personen, die lokal an MethodenMatrix mitentwickeln
(Coding-Agenten lesen zusätzlich und vorrangig [AGENTS.md](../AGENTS.md)
im Repository-Root). Beschreibt die Einrichtung der **lokalen
Entwicklungsumgebung** – nicht die Installation auf dem STRATO-Webspace
([INSTALLATION.md](INSTALLATION.md)) oder den Betrieb einer laufenden
Instanz ([BETRIEB.md](BETRIEB.md)).

## 1. Voraussetzungen

- PHP ^8.2 mit den in `composer.json` gelisteten Erweiterungen
  (entsprechen denen aus `app/Support/Installer/EnvironmentChecker.php`,
  inklusive `sodium` für Paketsignaturen).
- Composer.
- Node.js mit npm (Version siehe `package.json`/`.nvmrc`, falls
  vorhanden).
- MySQL/MariaDB **oder** SQLite für lokale Tests (die automatisierten
  Tests laufen gegen SQLite im Speicher, siehe `phpunit.xml`).

## 2. Einrichtung

```bash
git clone git@github.com:VDBS-e-V/MethodenMatrix.git
cd MethodenMatrix
composer install
npm install
cp .env.example .env
php artisan key:generate
```

`.env` anschließend für die lokale Datenbank anpassen (`DB_*`-Variablen)
und migrieren:

```bash
php artisan migrate
```

Frontend-Assets im Entwicklungsmodus (Hot-Reload):

```bash
npm run dev
```

Für einen Produktions-ähnlichen Build (wie er auch ins Release-Paket
wandert, siehe `scripts/release/build-release.sh`):

```bash
npm run build
```

## 3. Tests und Codequalität

Vor jedem Pull Request (siehe auch `CLAUDE.md`/`AGENTS.md`):

```bash
composer quality
```

Führt nacheinander aus: Pint (Codestil, `--test` = nur prüfen, nicht
schreiben), Larastan/PHPStan (statische Analyse) und die PHPUnit-/
Pest-Tests. Einzeln aufrufbar:

```bash
vendor/bin/pint --test        # bzw. ohne --test, um automatisch zu formatieren
vendor/bin/phpstan analyse
composer test                 # entspricht "php artisan test"
```

Frontend:

```bash
npm run lint
npm run build
```

Es gibt bewusst **keine** automatisierten Browser-E2E-Tests gegen echtes
STRATO-Hosting (AGENTS.md: reale browserbasierte Systemtests finden auf
STRATO selbst statt, nicht in der Entwicklungsumgebung/CI).

## 4. CI

`.github/workflows/ci.yml` führt bei jedem Push/Pull-Request drei Jobs
aus: Frontend (Lint, Build), Abhängigkeits-/Lizenzprüfung sowie PHP
(Pint, Larastan, PHPUnit) – in dieser Reihenfolge innerhalb des
PHP-Jobs. Ein Pull Request wird erst nach grünen Prüfungen gemergt
(Squash-Merge, siehe CLAUDE.md).

## 5. Projektstruktur (Kurzüberblick)

| Pfad | Inhalt |
|---|---|
| `app/Http/Controllers/` | Controller je Modul (Installer, Update, Auth, Methods, …) |
| `app/Support/` | Fachfreie Hilfsklassen ohne Framework-Bindung an ein bestimmtes Modul (z. B. `SystemLog`, `Backup`, `Update`, `Installer`) |
| `resources/js/Pages/` | Inertia/React-Seiten, eine pro Controller-Aktion |
| `resources/js/Layouts/` | Gemeinsame Seitenrahmen (`PublicLayout`, `InstallerLayout`, `UpdateLayout`) |
| `scripts/release/` | Build- und Signierskripte für Release-Pakete (laufen in CI, nicht auf STRATO) |
| `docs/` | Projekt- und Betriebsdokumentation (siehe README.md für den vollständigen Index) |

## 6. Release-Pakete lokal nachvollziehen

Release-Pakete entstehen ausschließlich über
`.github/workflows/release.yml` (inkl. Ed25519-Signatur mit dem nur als
GitHub-Secret hinterlegten Schlüssel `UPDATE_SIGNING_PRIVATE_KEY`) –
**nicht** manuell oder lokal signiert, damit der private Schlüssel nie
auf einem Entwicklungsrechner liegen muss. Der Aufbau des Pakets selbst
lässt sich lokal mit `scripts/release/build-release.sh` nachvollziehen
(ohne gültige Signatur, daher nicht zum Einspielen über den
Update-Assistenten geeignet).

## 7. Konventionen

- Code (Variablen, Klassen, Routen, Spaltennamen) auf Englisch,
  Dokumentation und Kommentare auf Deutsch (AGENTS.md).
- Feature-Branches und Pull Requests, keine direkten Commits auf `main`
  (CLAUDE.md/AGENTS.md).
- Kleine, im Rahmen des freigegebenen Meilensteins liegende
  Entscheidungen werden in [DECISIONS.md](DECISIONS.md) dokumentiert;
  größere (Funktionsumfang, Sicherheitsarchitektur, externe Verträge)
  benötigen die Zustimmung des Projektverantwortlichen.
