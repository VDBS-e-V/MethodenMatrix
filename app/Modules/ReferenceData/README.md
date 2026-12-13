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

Workshop-Reihen folgen als separates Unterfeature (siehe docs/PROGRESS.md
M04-Abschnitt).
