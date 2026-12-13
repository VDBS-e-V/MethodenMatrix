# Modul: ReferenceData

Referenzdaten (F-09): Phasen, Sozialformen, Workshop-Reihen.

Seit M01.4 enthält dieses Modul die Models `Phase` und `SocialForm`:
Schema und Standardwerte (Kennenlernen, Warm-up, Erarbeitung, Vertiefung,
Reflexion, Abschluss bzw. Einzelarbeit, Partnerarbeit,
Kleingruppenarbeit, Plenum) werden vom Installer angelegt
(docs/ROADMAP.md M01: "Default-Phasen/-Sozialformen ohne Beispieldaten",
docs/ACCEPTANCE_TESTS.md M01-A04).

Seit M04 ergänzt um:

- **Zentrale Verwaltung** (`ReferenceDataController`, `ReferenceDataService`,
  `/referenzdaten`): Anlegen/Umbenennen/Löschen von Phasen und
  Sozialformen sowie zentrale Umsortierung der Phasen. Nur für
  Verwaltungsrollen (`RoleAuthorizer::ACCESS_MANAGE`). Löschschutz bei
  Referenzen (jeder Methodenstand-Status: Entwurf/veröffentlicht/
  historisch), zusätzlich DB-seitig per `restrictOnDelete()` abgesichert.
- **Persönliche Phasenreihenfolge** (`PhasePreferenceController`,
  `PhasePreferenceService`, `/meine-phasenreihenfolge`): jede
  authentifizierte Person, unabhängig vom zentralen Standard. Verhalten
  bei Änderungen exakt nach PROJECT_SPEC.md Abschnitt 10 / Testfall
  M04-A06 (neue Phase am Ende angehängt, Umbenennen ändert Position
  nicht, zulässiges Löschen entfernt die Phase aus der Präferenz,
  zentrale Umsortierung lässt die persönliche Reihenfolge unverändert,
  Zurücksetzen löscht die Präferenz vollständig statt sie einzufrieren).
  Speicherung über `phase_preferences` (`portal_sub` statt einer
  Nutzer-Fremdschlüsselbeziehung, siehe Migration) – keine
  Berechtigungscache-Verletzung (SSO_CONTRACT.md), da reine
  Anzeigepräferenz ohne Sicherheitsrelevanz.

- **Workshop-Reihen** (`WorkshopSeriesController`, `WorkshopSeriesService`,
  `/workshop-reihen`): Name Pflicht, Beschreibung optional. Übersicht
  (Karten mit Methodenanzahl) und Detailseite (nach Phasen gruppierte
  Methoden, leere Phasen ausgeblendet, zentrale Phasenreihenfolge) für
  jede authentifizierte Person lesbar; Anlegen/Ändern/Löschen,
  Methodenzuordnung und Qualifikationsmapping nur für Verwaltungsrollen.
  Zuordnung Methode <-> Reihe (`method_workshop_series`) ist eine
  Eigenschaft der Methode als Ganzes, nicht eines einzelnen
  Entwurfs-/Veröffentlichungsstands. Qualifikationsmapping
  (`workshop_series_qualifications`, docs/OPEN_QUESTIONS.md O11) rein
  manuell (Portal-Qualifikations-ID + optionale Anzeigebezeichnung),
  **ohne** Live-Abgleich gegen den Portal-Qualifikationskatalog – das
  würde den bei M02 bewusst nicht angefragten Scope
  `qualifications.catalog.read` benötigen (siehe docs/DECISIONS.md).
  Zuordnung ausschließlich von der Reihen-Detailseite aus; die
  spiegelbildliche Zuordnung direkt von der Methodenseite aus
  (PROJECT_SPEC.md: "Zuordnung von Methode oder Reihe aus möglich") ist
  als eigene, kleinere Ergänzung in docs/PROGRESS.md vorgemerkt.
