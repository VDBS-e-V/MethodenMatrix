# Modul: Methods

Methodenverwaltung (F-03/F-04): Lebenszyklus, Felder, Historie. Seit M03
implementiert.

- `Models\Method` / `Models\MethodVersion`: stabile Identitaet je Methode,
  Stand als draft/published/historical.
- `Services\MethodLifecycleService`: Entwurf anlegen/speichern,
  Veroeffentlichen (atomarer Austausch, 60-Tage-Historie), Verwerfen,
  Duplizieren, Archivieren/Wiederherstellen, historischen Stand als neue
  Veroeffentlichung wiederherstellen, endgueltiges Loeschen nur nach
  Archivierung.
- `Services\MethodLockService`: Bearbeitungssperre mit Timeout
  (`MethodVersion::LOCK_TIMEOUT_MINUTES`) und optimistischer
  Konflikterkennung per Token, unabhaengig von der Eigentuemerschaftspruefung.
- `Services\HtmlSanitizerService`: serverseitige Allowlist-Bereinigung
  (symfony/html-sanitizer) der Rich-Text-Felder.
- `Http\Controllers\MethodController`: alle Lifecycle-Aktionen, siehe
  `routes.php`.

Siehe `docs/DECISIONS.md`/`docs/OPEN_QUESTIONS.md` (O09/O10) fuer die
konkreten Festlegungen zu Schema, Sperr-Timeout und
Wiederherstellungsregeln.
