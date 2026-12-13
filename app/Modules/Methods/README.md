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

## F-07 Anhänge und F-06 PDF (M06)

- `Models\MethodVersionAttachment`: ein Anhang (PDF/Word/Excel/
  PowerPoint/Bild) je Methodenstand, physisch auf dem `protected`-Disk
  (wie Editor-Bilder). An einen Stand gebunden, nicht an die Methode -
  beim Kopieren eines Standes (neuer Entwurf, Duplikat,
  Historien-Wiederherstellung) werden Anhänge physisch mitkopiert
  (`Services\AttachmentService::copyAllTo()`, aufgerufen aus
  `MethodLifecycleService`), damit das spätere Löschen eines Standes
  nie die Datei eines anderen, noch aktiven Standes mitreißt.
- `Models\AttachmentSetting`/`Services\AttachmentSettingsService`: das
  einzige administrierbare Größenlimit aus F-07 (Vorgabe 10 MiB, durch
  Administration auf 0,1–50 MiB änderbar über die Verwaltungsübersicht,
  `/verwaltung/anhang-groessenlimit`). Bewusst keine vollständige
  Einstellungs-/Systemübersichtsseite (die ist laut ROADMAP.md M08).
- `Http\Controllers\MethodAttachmentController`: Upload/Umbenennen/
  Entfernen nur auf dem aktiven Entwurf (Eigentümerschaft wie beim
  übrigen Entwurf, `Support\InteractsWithDraftOwnership`); Download je
  nach Standsichtbarkeit (Entwurf: Eigentümer/-in bzw. Administration;
  veröffentlicht/historisch: Inhaltsrecht erforderlich).
- `Services\MethodPdfService`/`Http\Controllers\MethodPdfController`:
  automatisch erzeugtes A4-PDF (Dompdf, Blade-Vorlage
  `resources/views/pdf/method.blade.php`) des veröffentlichten Standes
  bzw. einer deutlich markierten Entwurfsvorschau. PDF-Anhänge werden
  per FPDI als zusätzliche Seiten in das Gesamtdokument importiert;
  andere Anhangformate bleiben separate Downloads (PROJECT_SPEC.md
  Abschnitt 7, "keine automatische Konvertierung"). QR-Code
  (bacon/bacon-qr-code, als SVG-Data-URI eingebettet) verlinkt auf die
  normale, weiterhin durch RequiresPortalSession geschützte
  Detailseite. Eingebettete Editor-Bilder werden vor dem Rendern durch
  Base64-Data-URIs ersetzt, da ein serverseitiger PDF-Renderer keine
  Portal-Sitzung hat und die sonst dafür zuständige, geschützte
  Bild-Route nicht aufrufen könnte. **Keine Workshop-Reihen im PDF**
  (PROJECT_SPEC.md Abschnitt 7 explizit ausgeschlossen).
