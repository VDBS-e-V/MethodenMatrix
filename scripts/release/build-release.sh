#!/usr/bin/env bash
#
# build-release.sh – erzeugt das SFTP-Installationspaket fuer STRATO
# (M01.5, docs/ROADMAP.md M01 / docs/ACCEPTANCE_TESTS.md M01-A01).
#
# Baut Composer-Abhaengigkeiten (ohne Dev-Pakete) und Vite-Assets lokal
# bzw. in CI, kopiert ausschliesslich die fuer den Betrieb noetigen
# Dateien in ein sauberes Staging-Verzeichnis und packt dieses zu einem
# ZIP mit SHA-256-Pruefsumme. Enthaelt KEINE Tests, KEINE Dev-Tooling-
# Dateien, KEINE .env, KEIN composer.lock-Abweichen von dem im Repository
# gepinnten Stand (AGENTS.md: "Build und Composer ausserhalb des
# Webspace"; PROJECT_SPEC.md Abschnitt 13/14: "Build und Composer
# ausserhalb des Servers, fertige Assets und vendor/ im Paket").
#
# Voraussetzung: PHP 8.3 + Composer 2.9+, Node 22 + npm, zip, sha256sum.
# Dieses Skript laeuft NICHT im Agent-Sandbox (Packagist ist dort
# blockiert, siehe docs/DECISIONS.md); vorgesehen fuer CI
# (.github/workflows/release.yml) und fuer lokale Entwicklerumgebungen
# mit vollem Internetzugriff.
#
# Verwendung: scripts/release/build-release.sh [Zielverzeichnis fuer ZIP]
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

OUT_DIR="${1:-dist}"
VERSION="$(tr -d '[:space:]' < VERSION)"
PACKAGE_NAME="methodenmatrix-${VERSION}"
STAGE_DIR="$(mktemp -d)"
trap 'rm -rf "$STAGE_DIR"' EXIT

echo "==> Baue Release-Paket ${PACKAGE_NAME}"

if [ ! -f composer.lock ]; then
  echo "FEHLER: composer.lock fehlt. Reproduzierbarer Build (M01-A01)" \
       "erfordert ein gepinntes Lockfile im Repository." >&2
  exit 1
fi

echo "==> composer install (--no-dev, optimierter Autoloader)"
composer install --no-dev --prefer-dist --no-interaction --no-progress \
  --optimize-autoloader

echo "==> npm ci && npm run build"
npm ci
npm run build

echo "==> Staging-Verzeichnis befüllen"
mkdir -p "$STAGE_DIR/$PACKAGE_NAME"
STAGE_APP="$STAGE_DIR/$PACKAGE_NAME"

# Anwendungscode und Produktionsabhängigkeiten.
cp -a app "$STAGE_APP/"
cp -a bootstrap "$STAGE_APP/"
cp -a config "$STAGE_APP/"
cp -a database "$STAGE_APP/"
cp -a public "$STAGE_APP/"
cp -a resources "$STAGE_APP/"
cp -a routes "$STAGE_APP/"
cp -a vendor "$STAGE_APP/"
cp -a artisan "$STAGE_APP/"
cp -a composer.json "$STAGE_APP/"
cp -a composer.lock "$STAGE_APP/"
cp -a VERSION "$STAGE_APP/"
cp -a .env.example "$STAGE_APP/"

# Installationsanleitung mitliefern (M01-U01: "anhand ausschliesslich
# der Anleitung installieren").
mkdir -p "$STAGE_APP/docs"
cp docs/INSTALLATION.md "$STAGE_APP/docs/"

# Keine Entwicklungsartefakte im Paket: node_modules, tests, .github,
# .git, phpunit.xml, vite.config, package*.json, bootstrap/cache-Inhalte
# (werden vom Installer/Laravel beim ersten Lauf neu erzeugt), vorhandene
# .env/Secrets aus der Build-Umgebung.
#
# JS-Komponententests (Vitest, seit der VDBS-Formularbausteine-Migration)
# liegen - anders als die PHP-Tests unter tests/ - innerhalb von
# resources/js/ (für Vite-Pfadauflösung/ESLint-Globbing), werden also vom
# obigen "cp -a resources" mitkopiert. Hier gezielt wieder entfernen, da
# sie wie die PHP-Tests reine Entwicklungsartefakte sind (nie zur Laufzeit
# benötigt, siehe AGENTS.md "kein Node-Prozess ... zur Laufzeit").
find "$STAGE_APP/resources/js" -type d -name '__tests__' -prune -exec rm -rf {} +
rm -f "$STAGE_APP/resources/js/testSetup.js"

rm -rf "$STAGE_APP/bootstrap/cache"
mkdir -p "$STAGE_APP/bootstrap/cache"
touch "$STAGE_APP/bootstrap/cache/.gitignore"

# storage/-Skelett ohne Inhaltsdaten (keine Beispieldaten, AGENTS.md).
mkdir -p \
  "$STAGE_APP/storage/app/public" \
  "$STAGE_APP/storage/framework/cache/data" \
  "$STAGE_APP/storage/framework/sessions" \
  "$STAGE_APP/storage/framework/testing" \
  "$STAGE_APP/storage/framework/views" \
  "$STAGE_APP/storage/logs"
find "$STAGE_APP/storage" -type d -exec touch {}/.gitkeep \;

echo "==> ZIP erstellen"
mkdir -p "$ROOT_DIR/$OUT_DIR"
ZIP_PATH="$ROOT_DIR/$OUT_DIR/${PACKAGE_NAME}.zip"
rm -f "$ZIP_PATH"
(cd "$STAGE_DIR" && zip -rXq "$ZIP_PATH" "$PACKAGE_NAME")

echo "==> SHA-256-Prüfsumme erstellen"
(cd "$ROOT_DIR/$OUT_DIR" && sha256sum "${PACKAGE_NAME}.zip" > "${PACKAGE_NAME}.zip.sha256")

echo "==> Fertig: $OUT_DIR/${PACKAGE_NAME}.zip"
echo "    Prüfsumme: $OUT_DIR/${PACKAGE_NAME}.zip.sha256"
