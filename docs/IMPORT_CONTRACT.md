# IMPORT_CONTRACT.md – Vorgeschlagenes Importschema (F-08)

Relevant für M07. Finale Festlegung erst vor M07-Umsetzung (siehe O14).

## Grundsätze

Excel `.xlsx` und CSV, eine Zeile pro Methode, **nur neue Entwürfe, kein
Update bestehender Methoden**. Vorlage und sehr ausführliche
Importdokumentation als PDF und Markdown direkt auf der Importseite
herunterladbar; aktuelle Phasen, Sozialformen und Reihen aus dem System
berücksichtigen.

## Spaltenvorschlag

`titel`, `material`, `durchfuehrung`, `dauer_min`, `dauer_max`,
`gruppengroesse_min`, `gruppengroesse_max`, `gruppengroesse_unbegrenzt`,
`sozialformen`, `phase`, `workshop_reihen`.

Mehrfachwerte mit Semikolon innerhalb eines korrekt gequoteten Felds;
CSV-Encoding und Trennzeichen explizit dokumentieren.

## Validierung

- Unvollständige Angaben als Entwurf zulässig, ungültige Datentypen und
  unbekannte Phasen/Sozialformen als Fehler markieren.
- Unbekannte Workshop-Reihen nach Anzeige in Vorschau und Bestätigung
  automatisch anlegen.
- Fehlertoleranter Titelvergleich im Bestand (veröffentlicht, Entwurf,
  Archiv) und innerhalb der Importdatei; Warnung und bewusste
  Entscheidung, kein Überschreiben. Fremde Entwürfe dürfen durch die
  Warnung nicht offengelegt werden; generische Meldung als Vorschlag.
  **Algorithmus und Schwellenwerte noch offen (O14, Testfall M07-A05):**
  exakte, normalisierte und ähnlich geschriebene Titel sowie eindeutig
  unterschiedliche Titel vor Umsetzung anhand von Testdaten dokumentieren.
- Vorschau mit direkter Korrektur fehlerhafter Daten, erneute Validierung
  vor Bestätigung.
- Eingeschränktes HTML für Material und Durchführung, serverseitig
  bereinigen. Kein Ausführen von Tabellenformeln.

## Nicht Teil des Imports

Keine Bilder/Anhänge importieren – müssen manuell ergänzt werden.

## Dokumentationsanforderungen

Importdokumentation erklärt jede Spalte, Wertebereiche, Mehrfachwerte,
HTML-Allowlist, leere Werte, Beispiele, Fehlerbehebung, Zuordnung und
Anweisungen für externe Agenten (**keine fehlenden Fakten erfinden**).
Keine implizite Veröffentlichung.

## Offene Punkte vor M07 (siehe O14)

- Finales CSV-/XLSX-Schema, Trennzeichen, Mehrfachwerte, HTML-Allowlist
- Algorithmus und Schwellenwerte des fehlertoleranten Titelvergleichs
- Schutz fremder Entwürfe bei Duplikatwarnung
- Teilimport bei verbleibenden Fehlern vs. vollständige Blockierung
- Formatversion
