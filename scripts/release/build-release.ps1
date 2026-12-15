<#
.SYNOPSIS
    Erzeugt das SFTP-Installationspaket fuer STRATO (M01.5) -
    PowerShell-Entsprechung von scripts/release/build-release.sh fuer
    lokale Windows-Entwicklungsumgebungen ohne Bash/WSL.

.DESCRIPTION
    Baut Composer-Abhaengigkeiten (ohne Dev-Pakete) und Vite-Assets lokal,
    kopiert ausschliesslich die fuer den Betrieb noetigen Dateien in ein
    sauberes Staging-Verzeichnis und packt dieses zu einem ZIP mit
    SHA-256-Pruefsumme. Enthaelt KEINE Tests, KEINE Dev-Tooling-Dateien,
    KEINE .env, KEIN von composer.lock abweichendes Lockfile
    (AGENTS.md: "Build und Composer ausserhalb des Webspace";
    PROJECT_SPEC.md Abschnitt 13/14: "Build und Composer ausserhalb des
    Servers, fertige Assets und vendor/ im Paket").

    Voraussetzung: PHP 8.3 + Composer 2.9+, Node 22 + npm, im PATH
    verfuegbar. Dieses Skript laeuft NICHT im Agent-Sandbox (Packagist
    ist dort blockiert, siehe docs/DECISIONS.md); vorgesehen fuer lokale
    Windows-Entwicklerumgebungen mit vollem Internetzugriff. Fuer
    Linux/macOS/WSL bitte stattdessen build-release.sh verwenden.

    Achtung: Dieses Skript wurde nicht in einer echten PowerShell-Umgebung
    ausgefuehrt (im Agent-Sandbox ist kein PowerShell verfuegbar) - bitte
    beim ersten Einsatz Schritt fuer Schritt pruefen, insbesondere das
    Ergebnis von Compress-Archive (ZIP-Innenstruktur).

.PARAMETER OutDir
    Zielverzeichnis fuer das ZIP (Default: dist).

.EXAMPLE
    .\scripts\release\build-release.ps1
#>

[CmdletBinding()]
param(
    [string]$OutDir = "dist"
)

$ErrorActionPreference = "Stop"

$RootDir = (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path
Set-Location $RootDir

$Version = (Get-Content (Join-Path $RootDir "VERSION") -Raw).Trim()
$PackageName = "methodenmatrix-$Version"
$StageRoot = New-Item -ItemType Directory -Path (Join-Path $env:TEMP ([guid]::NewGuid()))
$StageApp = Join-Path $StageRoot.FullName $PackageName

try {
    Write-Host "==> Baue Release-Paket $PackageName"

    if (-not (Test-Path (Join-Path $RootDir "composer.lock"))) {
        throw "composer.lock fehlt. Reproduzierbarer Build (M01-A01) erfordert ein gepinntes Lockfile im Repository."
    }

    New-Item -ItemType Directory -Path $StageApp | Out-Null

    Write-Host "==> composer install (--no-dev, optimierter Autoloader)"
    composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
    if ($LASTEXITCODE -ne 0) { throw "composer install fehlgeschlagen (Exit-Code $LASTEXITCODE)." }

    Write-Host "==> npm ci && npm run build"
    npm ci
    if ($LASTEXITCODE -ne 0) { throw "npm ci fehlgeschlagen (Exit-Code $LASTEXITCODE)." }
    npm run build
    if ($LASTEXITCODE -ne 0) { throw "npm run build fehlgeschlagen (Exit-Code $LASTEXITCODE)." }

    Write-Host "==> Staging-Verzeichnis befuellen"

    # Anwendungscode und Produktionsabhaengigkeiten.
    foreach ($dir in "app", "bootstrap", "config", "database", "public", "resources", "routes", "vendor") {
        Copy-Item (Join-Path $RootDir $dir) -Destination $StageApp -Recurse
    }
    foreach ($file in "artisan", "composer.json", "composer.lock", "VERSION", ".env.example") {
        Copy-Item (Join-Path $RootDir $file) -Destination $StageApp
    }

    # Installationsanleitung mitliefern (M01-U01: "anhand ausschliesslich
    # der Anleitung installieren").
    New-Item -ItemType Directory -Path (Join-Path $StageApp "docs") | Out-Null
    Copy-Item (Join-Path $RootDir "docs\INSTALLATION.md") -Destination (Join-Path $StageApp "docs\")

    # Keine Entwicklungsartefakte im Paket: node_modules, tests, .github,
    # .git, phpunit.xml, vite.config, package*.json, bootstrap/cache-Inhalte
    # (werden vom Installer/Laravel beim ersten Lauf neu erzeugt), vorhandene
    # .env/Secrets aus der Build-Umgebung.
    #
    # JS-Komponententests (Vitest) liegen innerhalb von resources/js/ (fuer
    # Vite-Pfadaufloesung/ESLint-Globbing) und werden daher vom obigen
    # Copy-Item mitkopiert - hier wie die PHP-Tests gezielt entfernen.
    Get-ChildItem -Path (Join-Path $StageApp "resources\js") -Recurse -Directory -Filter "__tests__" |
        ForEach-Object { Remove-Item $_.FullName -Recurse -Force }
    $testSetup = Join-Path $StageApp "resources\js\testSetup.js"
    if (Test-Path $testSetup) { Remove-Item $testSetup -Force }

    Remove-Item (Join-Path $StageApp "bootstrap\cache") -Recurse -Force
    New-Item -ItemType Directory -Path (Join-Path $StageApp "bootstrap\cache") | Out-Null
    New-Item -ItemType File -Path (Join-Path $StageApp "bootstrap\cache\.gitignore") | Out-Null

    # storage/-Skelett ohne Inhaltsdaten (keine Beispieldaten, AGENTS.md).
    foreach ($d in "storage\app\public", "storage\framework\cache\data", "storage\framework\sessions", "storage\framework\testing", "storage\framework\views", "storage\logs") {
        $p = Join-Path $StageApp $d
        New-Item -ItemType Directory -Path $p -Force | Out-Null
        New-Item -ItemType File -Path (Join-Path $p ".gitkeep") | Out-Null
    }

    Write-Host "==> ZIP erstellen"
    $ResolvedOutDir = Join-Path $RootDir $OutDir
    New-Item -ItemType Directory -Path $ResolvedOutDir -Force | Out-Null
    $ZipPath = Join-Path $ResolvedOutDir "$PackageName.zip"
    if (Test-Path $ZipPath) { Remove-Item $ZipPath }
    Compress-Archive -Path $StageApp -DestinationPath $ZipPath

    Write-Host "==> SHA-256-Pruefsumme erstellen"
    $Hash = (Get-FileHash $ZipPath -Algorithm SHA256).Hash.ToLower()
    "$Hash  $PackageName.zip" | Out-File (Join-Path $ResolvedOutDir "$PackageName.zip.sha256") -Encoding ascii -NoNewline

    Write-Host "==> Fertig: $ZipPath"
    Write-Host "    Pruefsumme: $ResolvedOutDir\$PackageName.zip.sha256"
    Write-Host ""
    Write-Host "Hinweis: Compress-Archive packt den Ordner '$PackageName' MIT in das ZIP."
    Write-Host "Hochgeladen wird laut docs/INSTALLATION.md der INHALT dieses Ordners, nicht der Ordner selbst."
}
finally {
    Remove-Item $StageRoot.FullName -Recurse -Force -ErrorAction SilentlyContinue
}
