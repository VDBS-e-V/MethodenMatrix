# Testprotokoll – Realer Login-Test (M02)

Dieses Protokoll begleitet den realen End-to-End-Login-Test gegen das
echte Vereinsportal auf STRATO (Login → Zustimmung → Callback →
Dashboard → Abmeldung), den bisher **keiner** der simulierten Tests
(`Http::fake()`) ersetzen kann. Es folgt dem Testdokumentationsformat aus
`AGENTS.md` ("Zu jedem Testfall erfassen: ID, Softwareversion, Commit,
Umgebung, Browser/Gerät, Testkonto/Rolle (pseudonymisiert),
Voraussetzungen, Schritte, Soll, Ist, Nachweis, Status, Fehler-ID,
erneuter Test nach Korrektur"). Deckt die in `docs/ACCEPTANCE_TESTS.md`
genannten M02-E06-Kriterien ab (Nutzertest: parallele Login-Tabs,
rollenabhängige Sichtbarkeit) sowie die manuell beobachtbaren Teile von
M02-E01/E03.

**Bitte beim Ausfüllen beachten (AGENTS.md):**
- Keine echten Personendaten in Nachweisen/Screenshots – Testkonten
  pseudonymisieren (z. B. "Testkonto A, Rolle: team").
- Ein blockierter oder nicht ausgeführter Test gilt **nicht** als
  bestanden.
- Status je Testfall: `bestanden` / `fehlgeschlagen` / `blockiert` /
  `nicht ausgeführt`.

## Rahmendaten (einmal für alle Testfälle ausfüllen)

| Feld | Wert |
|---|---|
| Softwareversion / Release-Paket | |
| Commit (MethodenMatrix) | |
| Vereinsportal-Instanz | z. B. `vereinsportal.vdb.schule` (Produktivinstanz, siehe DECISIONS.md 2026-12-13) |
| Umgebung | STRATO (Produktiv-Hosting) |
| Browser/Gerät | |
| Datum/Uhrzeit | |

---

## Testfall 1: Erfolgreicher Login mit Rollen-/Qualifikationsanzeige

**Testkonto/Rolle:** (pseudonymisiert, z. B. "Testkonto A, Rollen: team + coordination")

**Voraussetzungen:**
- Vereinsportal-Instanz erreichbar (kein Wartungsmodus, siehe PROGRESS.md
  Punkt 6 der M02-Befunde).
- OAuth-Client für MethodenMatrix im Portal angelegt und aktiv.

**Schritte:**
1. Öffentliche Seite (`/`) ohne Anmeldung aufrufen.
2. Auf "Anmelden über das Vereinsportal" klicken.
3. Im Vereinsportal anmelden und der Zustimmung (Consent) zustimmen.
4. Rückleitung zu MethodenMatrix abwarten.

**Soll:**
- Vor der Anmeldung: nur der Login-Button sichtbar, keine
  Methodeninhalte (F-01).
- Nach erfolgreichem Callback: Weiterleitung auf `/dashboard`, dort Name
  sowie die tatsächlichen Rollen/Qualifikationen des Testkontos sichtbar.
- Navigation zeigt jetzt Name/Rollen statt des Login-Buttons, mit
  Abmelden-Button (PR #20).
- Kein `auth_error`-Hinweis sichtbar.

**Ist:** _(ausfüllen)_

**Nachweis:** _(Screenshot ohne Personendaten, z. B. Rollen unkenntlich
machen, falls diese auf echte Namen schließen lassen)_

**Status:** _(bestanden / fehlgeschlagen / blockiert / nicht ausgeführt)_

**Fehler-ID (falls fehlgeschlagen):**

**Erneuter Test nach Korrektur:**

---

## Testfall 2: Rollenabhängige Sichtbarkeit (M02-E06)

**Testkonto/Rolle:** zwei Testkonten mit unterschiedlichen Rollen (z. B.
"Testkonto A, Rolle: team" und "Testkonto B, Rolle: coordination")

**Schritte:**
1. Mit Testkonto A (nur `team`) anmelden, Dashboard/`contentAccess`
   prüfen.
2. Abmelden.
3. Mit Testkonto B (`coordination`) anmelden, Dashboard/`contentAccess`
   prüfen.

**Soll:**
- Testkonto A: `contentAccess` = `read` (laut Rollenmatrix,
  `RoleAuthorizerTest.php`), keine Verwaltungsaktionen sichtbar.
- Testkonto B: `contentAccess` = `manage`, entsprechende
  Verwaltungsaktionen sichtbar.
- Teamende dürfen den Katalog (Qualifikationskatalog, M02-E04) nicht
  nutzen.

**Ist:** _(ausfüllen)_

**Nachweis:**

**Status:**

**Fehler-ID (falls fehlgeschlagen):**

**Erneuter Test nach Korrektur:**

---

## Testfall 3: Zwei parallele Login-Tabs (M02-E06)

**Testkonto/Rolle:**

**Schritte:**
1. In Tab 1 den Login-Flow starten, aber Vereinsportal-Zustimmungsseite
   noch nicht abschließen.
2. In Tab 2 (gleicher Browser/gleiche Sitzung) den Login-Flow ebenfalls
   starten und dort abschließen.
3. Zurück zu Tab 1 wechseln und dort die Zustimmung abschließen.

**Soll:**
- Tab 2 (zuletzt gestarteter, zuerst abgeschlossener Vorgang): Login
  erfolgreich, Weiterleitung auf `/dashboard`.
- Tab 1 (verspäteter Abschluss des ersten, inzwischen überschriebenen
  Vorgangs): Login schlägt kontrolliert fehl (State-Mismatch), **kein**
  Login mit falschem/vertauschtem Nonce. `auth_error`-Hinweis auf der
  öffentlichen Seite sichtbar (PR #20) statt eines rohen Fehlers.

**Ist:** _(ausfüllen)_

**Nachweis:**

**Status:**

**Fehler-ID (falls fehlgeschlagen):**

**Erneuter Test nach Korrektur:**

---

## Testfall 4: Sitzungsablauf / `auth_error`-Anzeige (Regression PR #20)

**Testkonto/Rolle:**

**Voraussetzungen:** angemeldete Sitzung vorhanden.

**Schritte:**
1. Angemeldet auf `/dashboard`.
2. Sitzung im Vereinsportal beenden (z. B. zentrale Abmeldung in einem
   anderen Client, falls ein Testzugang dafür verfügbar ist) **oder**
   ausreichend lange warten, bis das Zugriffstoken abläuft und kein
   gültiges Refresh-Token mehr vorhanden ist.
3. Eine geschützte Seite erneut aufrufen (z. B. `/dashboard` neu laden).

**Soll:**
- Weiterleitung auf die öffentliche Seite (`/`), **nicht** auf `/login`
  (das würde sofort stumm zum Portal weiterleiten).
- Dort ist der Hinweis "Die Sitzung ist abgelaufen. Bitte erneut
  anmelden." sichtbar (vorher: gar nicht sichtbar, siehe PR #20).

**Ist:** _(ausfüllen)_

**Nachweis:**

**Status:**

**Fehler-ID (falls fehlgeschlagen):**

**Erneuter Test nach Korrektur:**

---

## Testfall 5: Abmeldung inkl. selektiver Portal-Abmeldung

**Testkonto/Rolle:**

**Schritte:**
1. Angemeldet auf `/dashboard` oder einer anderen Seite, auf "Abmelden"
   klicken (Navigation oder Dashboard, beide rufen denselben Fluss auf).
2. Im Vereinsportal prüfen, ob die Sitzung für **diesen** Client beendet
   wurde, andere Portal-Sitzungen/Clients aber unberührt bleiben
   (selektive Abmeldung, VP-03).

**Soll:**
- Weiterleitung zur selektiven Abmeldeseite des Vereinsportals
  (`/konto/anwendungen/abmelden?client_id=...`), danach zurück zur
  öffentlichen MethodenMatrix-Seite.
- Lokale Sitzung beendet (erneuter Aufruf von `/dashboard` verlangt
  erneuten Login).
- Andere Portal-Clients/Sitzungen bleiben angemeldet.

**Ist:** _(ausfüllen)_

**Nachweis:**

**Status:**

**Fehler-ID (falls fehlgeschlagen):**

**Erneuter Test nach Korrektur:**

---

## Nicht Teil dieses Protokolls

- **M02-E05** (STRATO-Lasttest, mehrere gleichzeitige Sitzungen) und
  **M02-E07** (Regression bestehender Portal-Clients) sind eigene
  Systemtests mit eigenen Voraussetzungen (Lastgenerator bzw. Zugriff auf
  weitere reale Portal-Clients) – nicht Teil eines einzelnen
  Anmeldedurchlaufs. Bei Bedarf eigenes Protokoll anlegen.
- M02-E01 bis E04 sind bereits automatisiert abgedeckt (`RoleAuthorizerTest.php`,
  `LoginTest.php`, u. a.) und müssen hier nicht erneut manuell geprüft
  werden, können aber bei Auffälligkeiten als Hinweis dienen.

## Abschluss

Erst wenn **alle** Testfälle oben `bestanden` sind, gilt der reale
Login-Test (M02-E05/E06/E07-Teilumfang) als abgeschlossen. Ergebnis bitte
in `docs/PROGRESS.md` (Abschnitt M02) nachtragen; M02 gilt erst danach und
nach persönlicher Freigabe des Projektverantwortlichen als
`freigegeben` (AGENTS.md).
