# WEB_DESIGN_PAKET.md – Repo-übergreifende Übersicht (Issue #74)

Diese Datei fasst das **gemeinsame** Web-Design-Paket zusammen, das
MethodenMatrix und das VDBS-Vereinsportal (`VDBS-e-V/Vereinsportal`)
teilen - Markenfarben, Typografie, Logos, Grundelemente,
Website-Strukturen und Barrierefreiheit. Sie ist **rein orientierend**:
die verbindliche, technisch gepflegte Quelle bleibt in jedem Repository
jeweils die eigene. Bei Widersprüchen gilt immer die je Repository
genannte Quelle, nicht diese Übersicht.

## Gemeinsame Grundlage

Beide Anwendungen setzen dieselbe, vom Verband vorgelegte
Corporate-Design-Vorgabe um ("Corporate_Design.pdf", Farbwelten Primär
`#24F09B` (Mint-Grün) / Sekundär `#3C005A` (Lila) / Hintergrund
`#FAF8F5` / Schrift `#211F2B`, Schriften Lato + NeulandFont, eigene
Logo-Bildmarken). In beiden Repositories gilt dieselbe, bewusst
umgekehrte Verwendung gegenüber den Styleguide-Namen: **Lila** ist die
im Produkt sichtbare Markenfarbe (Schrift, Flächen, Standard-Aktion,
Links), **Grün** bleibt Statusfarbe (Erfolg) sowie Hintergrund von
Titel-/Statement-Flächen und eine eigenständig wählbare Button-Tonfarbe
(siehe je Repository docs/DECISIONS.md, 2026-12-19).

Beide Repositories verwenden dieselbe **dreistufige Token-Architektur**:

| Ebene | Zweck |
|---|---|
| 1. Primitive | feste Farbwerte/Codes - nur hier stehen Hex-/RGB-Werte |
| 2. Semantik | Rollen im Code (Hintergrund, Text, Rand, Aktion, Status, Gruppenfarben …) - verweisen nur auf Primitive |
| 3. Komponente | lokale Variablen je UI-Baustein - verweisen nur auf Semantik |

Schriften: **Lato** (Haus-/Fließtext, selbst gehostet, kein
Google-Fonts-CDN) und **NeulandFont** (nur für große Display-/
Kampagnentitel, nicht für reguläre Überschriften - Styleguide
unterscheidet "Überschriften - Neulandfont" von "Kopfzeile Text - Lato
Regular Bold"). NeulandFont ist kein Open-Source-Font; der
Lizenztext liegt in beiden Repositories unter
`public/fonts/neuland/LICENSE.txt` zur Nachvollziehbarkeit, da beide
Repositories öffentlich sind.

Logos: eine gemeinsame Kernmenge an Bildmarken-Dateien
(`vdbs-bildmarke-breit.png`, `vdbs-bildmarke-kompakt.png`), je
Repository ergänzt um dort tatsächlich benötigte Varianten (z. B.
weiße/"edel"-Fassungen) - die genaue Dateimenge ist daher je Repository
unterschiedlich und richtet sich nach den dort tatsächlich
referenzierten Einsatzorten.

## Bewusste, dokumentierte Abweichungen je Repository

Beide Anwendungen setzen dieselbe Marke um, aber nicht identisch - jede
Abweichung ist in der jeweiligen `docs/DECISIONS.md` begründet:

- **Formensprache:** Beide verwenden eckige Formen
  (`--radius-sm/md/lg: 0`) als bewusste, gemeinsame Abweichung vom
  Styleguide; `--radius-full` bleibt für Avatare/Pills/runde
  Marken-Bausteine in beiden erhalten.
- **Semantik-Namen:** MethodenMatrix benennt die Semantik-Ebene seit der
  Angleichung vom 2026-12-20 wörtlich nach den im Styleguide genannten
  Rollen (`--color-primary`/`-secondary`/`-background` usw.).
  Vereinsportal nutzt weiterhin seine historisch gewachsenen,
  funktionalen Namen (`--bg-action`, `--bg-brand`, `--group-*` usw.,
  siehe `docs/36_TOKENS.md`) - beide verweisen auf dieselben
  Primitiv-Werte, nur die Bezeichnung in der Semantik-Ebene
  unterscheidet sich.
- **Dark Mode:** Nur das Vereinsportal hat einen Dark Mode
  (neutrales Graphit, Lila/Grün nur als Akzent, siehe
  `docs/36_TOKENS.md`/`docs/60_BUTTONS_KRITERIEN.md`). MethodenMatrix
  hat laut MVP-Leitplanken (`AGENTS.md`) **keinen** Dark Mode.
- **Gruppenfarben:** MethodenMatrix hat die frühere
  "Gruppenfarbe pro Kachel/Badge" vollständig auf den einheitlichen
  Markenakzent (Lila) umgestellt und die zugehörigen Tonvarianten
  entfernt (siehe `docs/DECISIONS.md`, 2026-12-19/21). Das Vereinsportal
  führt eigene Gruppenfarben (`--group-1..6`) für Diagramme/Kategorien
  weiter.
- **Design-Werkzeuge:** Nur das Vereinsportal hat eine eigene
  Design-Bibliothek mit Scaffolding-Kommandos
  (`php artisan design:package`/`design:component`/`design:check`, siehe
  `docs/59_DESIGN_PAKETE.md`). MethodenMatrix hat kein vergleichbares
  Werkzeug; neue Komponenten werden dort unmittelbar als CSS-Datei plus
  React-Komponente angelegt.
- **PDF-Export:** Das eigenständige DomPDF-Template für den
  Methoden-Einzelexport (`resources/views/pdf/method.blade.php`,
  MethodenMatrix) nutzt bewusst eigene, nicht an die Webseiten-Tokens
  gekoppelte Schriften/Farben - noch nicht auf das neue Corporate Design
  umgestellt (separat zu beauftragender Folgeschritt, siehe
  `docs/DECISIONS.md`, 2026-12-19).

## Barrierefreiheit (gemeinsamer Anspruch)

Beide Repositories prüfen neu abgeleitete Zwischentöne (Hover/Press/Soft)
rechnerisch gegen WCAG-AA-Kontrastverhältnisse, bevor sie übernommen
werden, und halten feste Mindestgrößen für Bedienelemente ein
(MethodenMatrix: `--size-touch`-Äquivalent über die geerbte
Komponenten-Ebene; Vereinsportal: `--size-touch` = 44 px, siehe
`docs/36_TOKENS.md`). Die genaue Prüfmethodik (automatisierte
Kontrastskripte, Testabdeckung) ist je Repository unterschiedlich
ausgebaut und in der jeweiligen Doku beschrieben.

## Je Repository verbindliche Quelle

| Thema | MethodenMatrix | Vereinsportal |
|---|---|---|
| Tokens (Primitive/Semantik/Komponente) | `resources/css/vdbs/tokens.css` | `resources/css/vdbs/tokens.css`, siehe `docs/36_TOKENS.md` |
| Entscheidungsbegründung | `docs/DECISIONS.md` (Einträge 2026-12-19 ff.) | `docs/DECISIONS.md` |
| Design-Werkzeuge/-Übersicht | – (kein eigenes Werkzeug) | `docs/59_DESIGN_PAKETE.md`, `/design-pakete` |
| MVP-/Leitplanken | `AGENTS.md` ("kein Dark Mode") | projektspezifische Vorgaben |

## Hinweis

Diese Datei ist rein dokumentarisch und ändert keinen Code (die
beschriebene Umsetzung war in beiden Repositories zum Zeitpunkt ihrer
Erstellung bereits vollständig umgesetzt, siehe die oben verlinkten
PRs/Entscheidungen). Sie wird nicht automatisch aktuell gehalten -
künftige, repository-spezifische Design-Änderungen sind zunächst in der
jeweils verbindlichen Quelle zu dokumentieren; eine Aktualisierung dieser
Übersicht ist ein eigener, gesondert zu beauftragender Schritt.
