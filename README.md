# MethodenMatrix

Eine zentrale digitale Methodensammlung für die Bildungsarbeit des VDBS e. V. –
zunächst intern, später schrittweise für weitere Zielgruppen zugänglich.

**Planungsstand:** 0.6 (08.12.2026) · **Zielrelease:** 1.0.0 · **Status:** Planung
abgeschlossen, Implementierung läuft (M01).

## Projekt auf einen Blick

| Festlegung | |
|---|---|
| Zielgruppe im MVP | Teamende, Koordination, Bildungsreferent\*innen, Administration |
| Anwendung | Web-App mit zentraler Anmeldung über das Vereinsportal |
| Technologie | Laravel und React (Inertia.js) als Zielarchitektur; STRATO-Webspace ohne Konsole |
| Repository | `VDBS-e-V/methodenmatrix` (privat) |
| Entwicklungsmodell | Acht Meilensteine (M01–M08), persönliche Freigabe und Testpaket je Meilenstein |
| Lizenz | Open Source vorgesehen (MIT vorgeschlagen); konkrete Lizenz noch offen |

## Dokumentationspaket

| Datei | Inhalt |
|---|---|
| [PROJECT_SPEC.md](PROJECT_SPEC.md) | Fachliche und technische Projektspezifikation |
| [AGENTS.md](AGENTS.md) | Verbindliche Regeln für Coding-Agenten |
| [ROADMAP.md](ROADMAP.md) | Meilensteine und Abhängigkeiten |
| [VEREINSPORTAL_REQUIREMENTS.md](VEREINSPORTAL_REQUIREMENTS.md) | Separater Entwicklungsauftrag für das Vereinsportal |
| [SSO_CONTRACT.md](SSO_CONTRACT.md) | Schnittstellenvertrag, teilweise noch Entwurf |
| [IMPORT_CONTRACT.md](IMPORT_CONTRACT.md) | Vorgeschlagenes Importschema und Dokumentationsanforderungen |
| [ACCEPTANCE_TESTS.md](ACCEPTANCE_TESTS.md) | Testkatalog je Meilenstein |
| [DECISIONS.md](DECISIONS.md) | Beschlossene Entscheidungen und Architekturvorschläge |
| [OPEN_QUESTIONS.md](OPEN_QUESTIONS.md) | Offene Voraussetzungen je Meilenstein (O01–O18) |
| [PROGRESS.md](PROGRESS.md) | Entwicklungsfortschritt und Freigaben |
| [CHANGELOG.md](CHANGELOG.md) | Softwareversionierung |

Leseschlüssel: Beschlossene Anforderungen sind verbindlich. Als Vorschlag oder
offen gekennzeichnete Details müssen im zuständigen Meilenstein bestätigt werden.

## Erster Entwicklungsauftrag

Aktueller Meilenstein: **M01 – Technisches Grundgerüst (0.1.0)**. Siehe
[ROADMAP.md](ROADMAP.md#m01--technisches-grundgerüst--010) für die
Arbeitspakete und Abnahmekriterien.

## Lokale Entwicklung

Voraussetzungen: PHP 8.3+, Composer 2.x, Node.js 22.x, npm.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run build   # oder: npm run dev
php artisan test
```

Hinweis: Das Zielsystem (STRATO Shared Webspace) hat keine Konsole. Build und
`composer install`/`npm install` laufen ausschließlich lokal bzw. in CI; auf
den Webspace wird nur das fertige Paket (kompilierte Assets + `vendor/`)
hochgeladen (siehe M01.5).
