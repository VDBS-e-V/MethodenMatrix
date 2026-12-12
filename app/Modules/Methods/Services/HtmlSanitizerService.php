<?php

namespace App\Modules\Methods\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * F-04: "HTML serverseitig per Allowlist bereinigen" (PROJECT_SPEC.md
 * Abschnitt 5). Erlaubt genau die vom Rich-Text-Editor angebotenen
 * Funktionen (Grundformatierung, Ueberschriften, Listen, Tabellen, Bilder,
 * Links, siehe Abschnitt 5) und nichts darueber hinaus. Bilder werden ueber
 * die eigene, authentifizierte Ausliefer-Route (MethodController::
 * showImage(), ausserhalb des Webroots auf dem `protected`-Disk
 * gespeichert) als volle App-URL eingebettet - daher `allowMediaHosts()`
 * auf den eigenen Host beschraenkt statt `allowRelativeMedias()`, damit
 * keine fremden Bild-Hosts (Tracker, eingebettete Dritt-Inhalte)
 * eingeschleust werden koennen.
 */
final class HtmlSanitizerService
{
    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $appHost = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

        $config = (new HtmlSanitizerConfig())
            // Deckt Grundformatierung (p, br, strong, em, u, blockquote,
            // Listen ul/ol/li, Ueberschriften h1-h6, Links a) sicher ab;
            // Skripte/Styles/Event-Handler werden dabei stets entfernt.
            ->allowSafeElements()
            // Tabellen sind nicht Teil des "safe"-Standardsatzes.
            ->allowElement('table', ['class'])
            ->allowElement('thead')
            ->allowElement('tbody')
            ->allowElement('tr')
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            // 'http' zusaetzlich zu 'https' nur fuer lokale Entwicklung/Tests
            // (APP_URL=http://localhost); auf STRATO laeuft die Anwendung
            // ausschliesslich unter https.
            ->allowMediaSchemes(['https', 'http'])
            ->allowMediaHosts([$appHost])
            ->blockElement('h1') // Seitentitel bleibt der Methodentitel selbst (F-03).
            ->allowLinkSchemes(['https', 'mailto'])
            ->allowRelativeLinks(false);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return $this->sanitizer->sanitize($html);
    }
}
