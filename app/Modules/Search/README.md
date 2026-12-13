# Modul: Search

F-02 Suche (M05, PROJECT_SPEC.md Abschnitt 3, docs/ROADMAP.md M05).

- **Volltextsuche** (`/suche`) über Titel, Material und Durchführung
  (bereinigter Klartext): `MethodVersion` erhält bei jedem Speichern
  einen vorberechneten `search_text`-Schnappschuss (siehe
  `MethodVersion::booted()`), durchsucht per einfachem `LIKE` statt
  MySQL-FULLTEXT (siehe docs/DECISIONS.md M05 - bei der laut
  PROJECT_SPEC.md Abschnitt 1 erwarteten Datenmenge performant genug,
  und portabler zwischen MySQL/SQLite für Tests).
- Nur aktuell veröffentlichte, nicht archivierte Inhalte; Zugriff ab
  Lese-Inhaltsrecht (`RoleAuthorizer::ACCESS_READ`), nicht nur für
  Verwaltungsrollen.
- Filter: Phase, Sozialform, Workshop-Reihe (Mehrfachwerte je Filter
  ODER-, unterschiedliche Filter UND-verknüpft, O12), Gruppengröße
  (muss im hinterlegten Bereich liegen), vorgefertigtes Zeitbudget
  (**verbindlich**, Testfall M05-A03: Mindestdauer über Budget
  ausgeblendet; Mindestdauer innerhalb und Höchstdauer über Budget
  angezeigt mit Warnhinweis; Höchstdauer innerhalb Budget ohne
  Warnhinweis).
- Tabellen-/Kartenansicht umschaltbar ohne Verlust von Suche/Filtern;
  bevorzugte Ansicht je Portal-Konto gespeichert (`search_preferences`,
  dasselbe `portal_sub`-Muster wie `phase_preferences` aus M04).
- Filter werden erst per "Anwenden"-Button übernommen (O12, als kleine
  Entscheidung statt sofortiger Aktualisierung umgesetzt, siehe
  docs/DECISIONS.md); die Ansicht (Tabelle/Karten) schaltet dagegen
  sofort um.

Startseite (F-01, inkl. qualifikationsbasierter Vorschläge und
persönlicher Ein-/Ausblendung von Reihen/Phasen) folgt als eigenes
M05-Unterfeature.
