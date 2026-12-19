# Web-Design-Paket (VDBS-weit)

Gemeinsame Übersicht des Web-Design-Pakets für **MethodenMatrix** und
**Vereinsportal**. Die verbindliche, versionierte Quelle bleibt je
Repository in `docs/` (siehe "Pflege und Quellen" unten); dieses Dokument
fasst zusammen, was in beiden Anwendungen gilt und wo sie sich bewusst
unterscheiden.

Ausführlichere, kommentierte Fassung (Claude Doc, laufend gepflegt):
<https://claude.ai/artifact/CCAiWTDsW16FinaqjQWPkg>

## Geltungsbereich

Beide Anwendungen folgen demselben Drei-Ebenen-Tokensystem (Primitiv →
Semantik → Komponente): Primitive (`--color-*`) tragen die einzigen
Farbcodes, Semantik-Tokens (`--bg-*`, `--text-*`, `--border-*`,
`--accent-*`, `--on-dark-*`) vergeben Rollen, Komponenten-CSS verweist
ausschließlich auf Semantik.

Der vom Verband vorgelegte Styleguide ("Corporate_Design.pdf", Dezember
2026) benennt Mint-Grün als "Primärfarbe" und Lila als "Sekundärfarbe" -
in beiden Anwendungen wird dies bewusst umgekehrt eingesetzt (siehe
"Markenfarben"). Diese Korrektur ist in beiden Repositories vollständig
umgesetzt: MethodenMatrix (PRs #71-#73, auf `main`, siehe
`docs/DECISIONS.md`), Vereinsportal (PR #139, gestapelt auf
`feature/corporate-design-2026`/PR #137).

## Markenfarben

Lila ist die sichtbare Markenfarbe (Standard-Button, Links, Login,
primäre Aktion, Kopfzeile). Grün ist auf drei Rollen reduziert:
Statusfarbe (Erfolg), Hintergrund von Titel-/Statement-Flächen
(`--bg-brand`) und eine eigenständig wählbare, nicht voreingestellte
Button-Tonfarbe (`tone="green"`).

| Rolle (Semantik) | Wert | Einsatz |
| --- | --- | --- |
| `--bg-action` / `--bg-action-hover` | Lila `#3c005a` / `#250038` | Primäre und tertiäre Buttons, Login, Pfeilflächen |
| `--text-link` / `--text-link-hover` | Lila `#3c005a` / `#250038` | Textlinks |
| `--text-org` | Lila (`--color-marine`) | Vereinsname, wo er hervorgehoben steht |
| `--bg-header-footer` | Lila (hell) / Graphit (dunkel, nur Vereinsportal) | Kopfzeile Zeile 1 |
| `--bg-brand` | Grün `#24f09b` | Titel-/Statement-Flächen; Schrift darauf immer Ink, nie Weiß |
| `--text-success` / `--border-success` / `--accent-success` | dunkles Grün | Erfolgsstatus, Badges, Hinweise |
| Button-Tonfarbe ohne Angabe | Lila (`.vdbs-btn`) | Standard; Grün nur explizit über `tone="green"` |

Dark Mode existiert nur im Vereinsportal (MethodenMatrix hat laut
`AGENTS.md` bewusst keinen - "Technische Leitplanken (MVP)": "kein Dark
Mode").

## Typografie

| Schrift | Einsatz |
| --- | --- |
| Lato (Regular/Bold/Black, selbst gehostet) | Hausschrift: Fließtext, alle Überschriften h1-h4, Kopfzeile, UI-Text |
| NeulandFont | Ausschließlich `--font-size-display` (Hero-/Kampagnentitel, Fehlerseiten-Titel) |

Beide Anwendungen hosten die Schriften selbst (kein Google-Fonts-CDN zur
Laufzeit).

## Logo & Markenzeichen

| Variante | Datei | Wo einsetzen |
| --- | --- | --- |
| Farbig (Lila) | `vdbs-bildmarke-breit.png` | Helle Flächen: Druckvorlagen, Zertifikate/Kostenvoranschläge, Installer-Layout |
| Weiß | `vdbs-bildmarke-breit-weiss.png` | Dunkle/lila Flächen: Kopfzeile Zeile 1 (beide Produkte) |
| Kompakt | `vdbs-bildmarke-kompakt.png` | Favicon-Basis |

Regel: Weißes Logo sitzt direkt auf der lila Kopfzeile, ohne zusätzliche
weiße Logo-Box. Auf hellen Flächen (Druck, Zertifikate) bleibt
ausschließlich die farbige Fassung zulässig. Nicht erlaubt: Logo
einfärben, verzerren, auf zu wenig Kontrast platzieren, oder die farbige
Fassung auf dunklem Grund verwenden.

## Grundelemente

Buttons: Rollen `primary`/`secondary`/`tertiary`/`text`/`danger`;
Tonfarbe `tone="lila"` (Standard) oder `tone="green"` (explizit);
Mindestgröße `--size-touch` (44px, WCAG 2.5.5). Formensprache: beide
Produkte setzen `--radius-sm/md/lg` bewusst auf 0 (eckig),
`--radius-full` bleibt für Avatare/Pills. Abstände: identisches
4px-Basisraster.

## Website-Strukturen

Kopfzeile zweizeilig in beiden Produkten: Zeile 1 lila mit weißem Logo
(in MethodenMatrix nur Logo + mobiler Menü-Knopf, da keine
Bereichs-/Systemumschaltung existiert), Zeile 2 bleibt hell mit
Produkt-/Bereichstitel und Seitenlinks. Fußbereich bleibt in beiden
Produkten bewusst hell. Wiederkehrende Bausteine: Karten
(`--bg-surface`), Status-Badges, Gruppenfarben `--group-1..6`
ausschließlich für Kategorien/Diagramme.

## Barrierefreiheit

Mindestkontrast WCAG: 4,5:1 Schrift gegen Fläche, 3:1 Rahmen/Bedienelemente
(WCAG 1.4.11). MethodenMatrix prüft neue Kontraste manuell (dokumentiert
in `docs/DECISIONS.md`); das Vereinsportal nutzt eigene Skripte
(`scripts/token_contrast.py`, `button_contrast.py`, `form_contrast.py`).

## Bewusste Unterschiede zwischen MethodenMatrix und Vereinsportal

| Punkt | MethodenMatrix | Vereinsportal |
| --- | --- | --- |
| Dark Mode | keiner (AGENTS.md-Leitplanke) | voll implementiert |
| Frontend | React/Inertia | Blade + progressive Enhancement |
| Kopfzeile Zeile 1 | nur Logo + mobiler Menü-Knopf | zusätzlich Bereichs-/Systemnavigation |
| Dokumentationskonvention | `docs/DECISIONS.md` + `docs/PROGRESS.md` | `CHANGELOG.md` + nummerierte Einzeldokumente |

## Pflege und Quellen

Die verbindliche, versionierte Quelle bleibt je Repository in `docs/`:

- **MethodenMatrix:** `docs/DECISIONS.md`, `docs/PROGRESS.md`, `resources/css/vdbs/tokens.css`.
- **Vereinsportal:** `CHANGELOG.md`, `docs/36_TOKENS.md`, `resources/css/vdbs/tokens.css`.

Bei einem Widerspruch zwischen diesem Dokument und einem Repository gilt
das Repository als aktuell (die versionierte, mit Tests/CI geprüfte
Quelle).
