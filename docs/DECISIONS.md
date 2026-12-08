# DECISIONS.md – Entscheidungsregister

Beschlossene Entscheidungen und Architekturvorschläge. Kleine
Entscheidungen werden vom bearbeitenden Agenten hier dokumentiert; größere
Entscheidungen (Funktionsumfang, Sicherheitsarchitektur, externe Verträge)
benötigen vorab die Zustimmung des Projektverantwortlichen (siehe
AGENTS.md).

| Datum | Meilenstein | Entscheidung | Begründung | Entschieden von |
|---|---|---|---|---|
| 2026-12-08 | M01.1 | Dokumentationspaket (PROJECT_SPEC.md, AGENTS.md, ROADMAP.md, VEREINSPORTAL_REQUIREMENTS.md, SSO_CONTRACT.md, IMPORT_CONTRACT.md, ACCEPTANCE_TESTS.md, DECISIONS.md, OPEN_QUESTIONS.md, PROGRESS.md, CHANGELOG.md) 1:1 aus Projektplanung Revision 0.6 (Abschnitte A–D) abgeleitet, ohne inhaltliche Änderung der verbindlichen Festlegungen. | Grundlage für AGENTS.md-Pflichtlektüre; Planungsstand 0.6 ist die zuletzt freigegebene Fassung. | Agent |
| 2026-12-08 | M01.1 | Offene Frage O19 ergänzt: Rolle `school` (Beispiel im Vereinigungsprinzip, Rev. 0.6) ist im MVP keine zugelassene Rolle und darf im M02-Rollenmapping nicht versehentlich implementiert werden. | Die Planung nennt `school` nur beispielhaft für das Prinzip, nicht als MVP-Rollenkatalog-Eintrag (vgl. F-10/Rollenkennungen: nur administration/coordination/education_coordination/team). Vermeidet Scope-Creep vor der eigentlichen externen Öffnung (E03, nach 1.0.0). | Agent (kleine Entscheidung, zur Kenntnis vorgelegt) |
