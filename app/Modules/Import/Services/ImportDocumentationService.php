<?php

namespace App\Modules\Import\Services;

use App\Modules\ReferenceData\Models\MethodType;
use App\Modules\ReferenceData\Models\Phase;
use App\Modules\ReferenceData\Models\SocialForm;
use App\Modules\ReferenceData\Models\WorkshopSeries;

/**
 * F-08 Importdokumentation (M07, IMPORT_CONTRACT.md "Dokumentations-
 * anforderungen"): erklärt jede Spalte, Wertebereiche, Mehrfachwerte,
 * HTML-Allowlist, leere Werte, Beispiele und Fehlerbehebung, inklusive
 * der *aktuellen* Phasen/Sozialformen/Workshop-Reihen aus dem System
 * (IMPORT_CONTRACT.md "Grundsätze") - deshalb hier als eigener Service
 * statt einer statischen Datei, damit Markdown- und PDF-Ausgabe aus
 * genau denselben, zur Laufzeit ermittelten Daten entstehen und nicht
 * auseinanderlaufen können.
 */
final class ImportDocumentationService
{
    /**
     * Formatversion 2 (M10, docs/DECISIONS.md 2026-12-21): vier neue,
     * optionale Spalten ergänzt (`kurzbeschreibung`, `methodentyp`,
     * `durchfuehrungsort`, `schlagwoerter`) - rückwärtskompatibel, da
     * ImportParsingService::assertHeaderMatchesTemplate() nur eine
     * Teilmenge der bekannten Spalten verlangt (ein mit Formatversion 1
     * heruntergeladenes, noch nicht aktualisiertes Vorlagendokument
     * bleibt also weiterhin importierbar, die vier neuen Felder bleiben
     * dabei einfach leer).
     *
     * Formatversion 3 (docs/DECISIONS.md 2026-12-26): zusätzliche,
     * ebenso optionale Spalte `material_nicht_erforderlich` (`ja`/`nein`)
     * - entspricht "kein Material erforderlich" im Editor. Aus demselben
     * Rückwärtskompatibilitätsgrund wie Formatversion 2 wieder am Ende
     * angehängt statt bestehende Spalten umzusortieren.
     */
    public const FORMAT_VERSION = 3;

    /** @return array{phases: list<string>, socialForms: list<string>, workshopSeries: list<string>, methodTypes: list<string>} */
    public function currentReferenceValues(): array
    {
        return [
            'phases' => Phase::query()->orderBy('sort_order')->pluck('name')->all(),
            'socialForms' => SocialForm::query()->orderBy('name')->pluck('name')->all(),
            'workshopSeries' => WorkshopSeries::query()->orderBy('name')->pluck('name')->all(),
            'methodTypes' => MethodType::query()->orderBy('name')->pluck('name')->all(),
        ];
    }

    public function toMarkdown(): string
    {
        $values = $this->currentReferenceValues();

        $phases = $this->bulletList($values['phases']);
        $socialForms = $this->bulletList($values['socialForms']);
        $workshopSeries = $values['workshopSeries'] === []
            ? '- (aktuell keine Workshop-Reihen im System - unbekannte Reihen werden nach Bestätigung in der Importvorschau automatisch angelegt)'
            : $this->bulletList($values['workshopSeries']);
        $methodTypes = $values['methodTypes'] === []
            ? '- (aktuell keine Methodentypen im System)'
            : $this->bulletList($values['methodTypes']);

        return <<<MD
        # Methodenimport – Dokumentation (Formatversion {$this->formatVersion()})

        Diese Dokumentation beschreibt das Importformat für den
        Excel-(.xlsx)- und CSV-Import von Methoden in MethodenMatrix. Der
        Import erzeugt **ausschließlich neue Entwürfe** – bestehende
        Methoden werden nie verändert.

        ## Grundsätze

        - Eine Zeile pro Methode, erste Zeile ist die Kopfzeile mit den
          unten genannten Spaltennamen.
        - CSV: UTF-8 mit BOM, **Komma** als Feldtrennzeichen, Felder mit
          Komma oder Zeilenumbruch in Anführungszeichen (RFC 4180).
        - Mehrfachwerte (Sozialformen, Workshop-Reihen) werden
          **innerhalb eines Felds mit Semikolon (`;`) getrennt**.
        - Leere Felder sind zulässig und ergeben einen unvollständigen,
          aber speicherbaren Entwurf. Nur ungültige Werte (falscher Typ,
          unbekannte Phase/Sozialform) gelten als Fehler.
        - Workshop-Reihen, die noch nicht existieren, werden in der
          Vorschau angezeigt und nach ausdrücklicher Bestätigung
          automatisch angelegt.
        - Bilder und Anhänge werden **nicht** importiert und müssen nach
          dem Import manuell ergänzt werden.

        ## Spalten

        | Spalte | Pflicht | Typ/Format | Beispiel |
        |---|---|---|---|
        | `titel` | nein | Text | `Blitzlichtrunde` |
        | `material` | nein | Text, eingeschränktes HTML erlaubt (siehe unten); wird ignoriert, falls `material_nicht_erforderlich` gesetzt ist | `<p>Moderationskarten, Stifte</p>` |
        | `durchfuehrung` | nein | Text, eingeschränktes HTML erlaubt (siehe unten) | `<p>Jede Person nennt ein Wort...</p>` |
        | `dauer_min` | nein | Ganzzahl (Minuten) | `10` |
        | `dauer_max` | nein | Ganzzahl (Minuten), ≥ `dauer_min` | `20` |
        | `gruppengroesse_min` | nein | Ganzzahl | `5` |
        | `gruppengroesse_max` | nein | Ganzzahl, ≥ `gruppengroesse_min` (ignoriert, falls `gruppengroesse_unbegrenzt` gesetzt) | `20` |
        | `gruppengroesse_unbegrenzt` | nein | `ja`/`nein` (leer = `nein`) | `nein` |
        | `sozialformen` | nein | Mehrfachwert, Namen aus der aktuellen Liste (siehe unten) | `Plenum;Kleingruppenarbeit` |
        | `phase` | nein | genau ein Name aus der aktuellen Liste (siehe unten) | `Warm-up` |
        | `workshop_reihen` | nein | Mehrfachwert, beliebige Namen (unbekannte werden nach Bestätigung angelegt) | `Teamtag 2026` |
        | `kurzbeschreibung` | nein | Text (ohne HTML), max. 300 Zeichen | `Kurzes Aufwärmspiel zum Ankommen.` |
        | `methodentyp` | nein | genau ein Name aus der aktuellen Liste (siehe unten) | `Energizer` |
        | `durchfuehrungsort` | nein | `drinnen`/`draußen`/`beides` (leer = keine Angabe) | `drinnen` |
        | `schlagwoerter` | nein | Mehrfachwert, beliebige Namen (unbekannte werden automatisch angelegt) | `Bewegung;Konzentration` |
        | `material_nicht_erforderlich` | nein | `ja`/`nein` (leer = `nein`); bei `ja` wird `material` ignoriert | `nein` |

        ## Eingeschränktes HTML (`material`, `durchfuehrung`)

        Es gilt dieselbe Allowlist wie im normalen Methoden-Editor
        (serverseitige Bereinigung, keine Skripte, keine Tabellenformeln
        werden ausgeführt): Absätze, Zeilenumbrüche, Fett/Kursiv,
        Aufzählungen und einfache Links. Reiner Text ohne HTML-Tags wird
        ebenfalls akzeptiert.

        ## Aktuelle Phasen (genau ein Wert je Zeile, Groß-/Kleinschreibung wird ignoriert)

        {$phases}

        ## Aktuelle Sozialformen (Mehrfachwerte möglich)

        {$socialForms}

        ## Aktuelle Workshop-Reihen

        {$workshopSeries}

        ## Aktuelle Methodentypen (genau ein Wert je Zeile, Groß-/Kleinschreibung wird ignoriert)

        {$methodTypes}

        ## Duplikaterkennung

        Titel werden gegen den gesamten Bestand (veröffentlicht, Entwurf,
        Archiv) und innerhalb derselben Importdatei fehlertolerant
        verglichen. Bei identischem oder sehr ähnlichem Titel erscheint
        eine Warnung in der Vorschau; die Entscheidung ("trotzdem
        importieren" oder "überspringen") liegt bei der Verwaltungsrolle,
        die den Import durchführt. Bestehende Methoden werden dabei nie
        überschrieben.

        ## Fehlerbehebung

        Zeilen mit nicht behebbaren Fehlern werden beim Import
        übersprungen und im Ergebnis einzeln mit Fehlergrund aufgelistet
        - sie blockieren nicht den Import der übrigen, fehlerfreien
        Zeilen. Häufige Fehlerursachen: unbekannter Phasenname (exakte
        Schreibweise aus der obigen Liste verwenden), `dauer_max` kleiner
        als `dauer_min`, nicht-numerische Werte in den Dauer-/
        Gruppengrößenspalten.

        ## Hinweis für automatisiert erzeugte Importdateien

        Diese Dokumentation beschreibt den vollständigen, zum
        Erzeugungszeitpunkt gültigen Funktionsumfang des Imports. Für
        automatisiert (z. B. durch ein Skript oder einen KI-Agenten)
        erzeugte Importdateien gilt ausdrücklich: **keine fehlenden
        Fakten erfinden** - fehlen Angaben, bleibt das jeweilige Feld
        leer, statt einen plausibel wirkenden, aber erfundenen Wert
        einzutragen.
        MD;
    }

    /**
     * HTML-Fassung derselben Inhalte wie {@see toMarkdown()} für den
     * PDF-Export (Dompdf, siehe ImportPdfService) - bewusst eine eigene
     * Methode statt eines Markdown-zu-HTML-Konverters, um keine weitere
     * Drittbibliothek für eine reine Formatumwandlung einzuführen
     * (PROJECT_SPEC.md Abschnitt 13: Lizenz-/Abhängigkeitsprüfung nur bei
     * tatsächlichem Bedarf). Beide Methoden nutzen dieselben
     * Referenzdaten aus {@see currentReferenceValues()}, können also
     * inhaltlich nicht auseinanderlaufen.
     */
    public function toHtml(): string
    {
        $values = $this->currentReferenceValues();

        $phases = $this->htmlList($values['phases']);
        $socialForms = $this->htmlList($values['socialForms']);
        $workshopSeries = $values['workshopSeries'] === []
            ? '<p>Aktuell keine Workshop-Reihen im System - unbekannte Reihen werden nach Bestätigung in der Importvorschau automatisch angelegt.</p>'
            : $this->htmlList($values['workshopSeries']);
        $methodTypes = $values['methodTypes'] === []
            ? '<p>Aktuell keine Methodentypen im System.</p>'
            : $this->htmlList($values['methodTypes']);

        return <<<HTML
        <h1>Methodenimport – Dokumentation (Formatversion {$this->formatVersion()})</h1>
        <p>Diese Dokumentation beschreibt das Importformat für den
        Excel-(.xlsx)- und CSV-Import von Methoden in MethodenMatrix. Der
        Import erzeugt <strong>ausschließlich neue Entwürfe</strong> –
        bestehende Methoden werden nie verändert.</p>

        <h2>Grundsätze</h2>
        <ul>
            <li>Eine Zeile pro Methode, erste Zeile ist die Kopfzeile mit den unten genannten Spaltennamen.</li>
            <li>CSV: UTF-8 mit BOM, <strong>Komma</strong> als Feldtrennzeichen, Felder mit Komma oder Zeilenumbruch in Anführungszeichen (RFC 4180).</li>
            <li>Mehrfachwerte (Sozialformen, Workshop-Reihen) werden innerhalb eines Felds mit Semikolon (<code>;</code>) getrennt.</li>
            <li>Leere Felder sind zulässig; nur ungültige Werte gelten als Fehler.</li>
            <li>Unbekannte Workshop-Reihen werden nach Bestätigung automatisch angelegt.</li>
            <li>Bilder und Anhänge werden <strong>nicht</strong> importiert.</li>
        </ul>

        <h2>Spalten</h2>
        <table border="1" cellpadding="4" cellspacing="0" style="width:100%; border-collapse: collapse;">
            <thead>
                <tr><th>Spalte</th><th>Pflicht</th><th>Typ/Format</th><th>Beispiel</th></tr>
            </thead>
            <tbody>
                <tr><td><code>titel</code></td><td>nein</td><td>Text</td><td>Blitzlichtrunde</td></tr>
                <tr><td><code>material</code></td><td>nein</td><td>Text, eingeschränktes HTML; wird ignoriert, falls material_nicht_erforderlich gesetzt ist</td><td>Moderationskarten, Stifte</td></tr>
                <tr><td><code>durchfuehrung</code></td><td>nein</td><td>Text, eingeschränktes HTML</td><td>Jede Person nennt ein Wort...</td></tr>
                <tr><td><code>dauer_min</code></td><td>nein</td><td>Ganzzahl (Minuten)</td><td>10</td></tr>
                <tr><td><code>dauer_max</code></td><td>nein</td><td>Ganzzahl (Minuten), ≥ dauer_min</td><td>20</td></tr>
                <tr><td><code>gruppengroesse_min</code></td><td>nein</td><td>Ganzzahl</td><td>5</td></tr>
                <tr><td><code>gruppengroesse_max</code></td><td>nein</td><td>Ganzzahl, ≥ gruppengroesse_min</td><td>20</td></tr>
                <tr><td><code>gruppengroesse_unbegrenzt</code></td><td>nein</td><td>ja/nein (leer = nein)</td><td>nein</td></tr>
                <tr><td><code>sozialformen</code></td><td>nein</td><td>Mehrfachwert aus aktueller Liste</td><td>Plenum;Kleingruppenarbeit</td></tr>
                <tr><td><code>phase</code></td><td>nein</td><td>genau ein Wert aus aktueller Liste</td><td>Warm-up</td></tr>
                <tr><td><code>workshop_reihen</code></td><td>nein</td><td>Mehrfachwert, unbekannte werden angelegt</td><td>Teamtag 2026</td></tr>
                <tr><td><code>kurzbeschreibung</code></td><td>nein</td><td>Text ohne HTML, max. 300 Zeichen</td><td>Kurzes Aufwärmspiel zum Ankommen.</td></tr>
                <tr><td><code>methodentyp</code></td><td>nein</td><td>genau ein Wert aus aktueller Liste</td><td>Energizer</td></tr>
                <tr><td><code>durchfuehrungsort</code></td><td>nein</td><td>drinnen/draußen/beides (leer = keine Angabe)</td><td>drinnen</td></tr>
                <tr><td><code>schlagwoerter</code></td><td>nein</td><td>Mehrfachwert, unbekannte werden angelegt</td><td>Bewegung;Konzentration</td></tr>
                <tr><td><code>material_nicht_erforderlich</code></td><td>nein</td><td>ja/nein (leer = nein); bei ja wird material ignoriert</td><td>nein</td></tr>
            </tbody>
        </table>

        <h2>Aktuelle Phasen</h2>
        {$phases}

        <h2>Aktuelle Sozialformen</h2>
        {$socialForms}

        <h2>Aktuelle Workshop-Reihen</h2>
        {$workshopSeries}

        <h2>Aktuelle Methodentypen</h2>
        {$methodTypes}

        <h2>Duplikaterkennung</h2>
        <p>Titel werden gegen den gesamten Bestand (veröffentlicht, Entwurf,
        Archiv) und innerhalb derselben Importdatei fehlertolerant
        verglichen. Bei identischem oder sehr ähnlichem Titel erscheint eine
        Warnung in der Vorschau; die Entscheidung liegt bei der
        Verwaltungsrolle. Bestehende Methoden werden dabei nie
        überschrieben.</p>

        <h2>Fehlerbehebung</h2>
        <p>Zeilen mit nicht behebbaren Fehlern werden beim Import
        übersprungen und im Ergebnis einzeln mit Fehlergrund aufgelistet -
        sie blockieren nicht den Import der übrigen, fehlerfreien Zeilen.</p>

        <h2>Hinweis für automatisiert erzeugte Importdateien</h2>
        <p>Für automatisiert erzeugte Importdateien gilt ausdrücklich:
        <strong>keine fehlenden Fakten erfinden</strong> - fehlen Angaben,
        bleibt das jeweilige Feld leer.</p>
        HTML;
    }

    public function formatVersion(): int
    {
        return self::FORMAT_VERSION;
    }

    /** @param  list<string>  $values */
    private function bulletList(array $values): string
    {
        if ($values === []) {
            return '- (aktuell keine Einträge im System)';
        }

        return implode("\n", array_map(static fn (string $value): string => "- {$value}", $values));
    }

    /** @param  list<string>  $values */
    private function htmlList(array $values): string
    {
        if ($values === []) {
            return '<p>(aktuell keine Einträge im System)</p>';
        }

        $items = implode('', array_map(
            static fn (string $value): string => '<li>'.e($value).'</li>',
            $values
        ));

        return "<ul>{$items}</ul>";
    }
}
