/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],
    // Kein Dark Mode im MVP (AGENTS.md, PROJECT_SPEC.md Abschnitt 1/12):
    // es werden bewusst keine `dark:`-Utilities verwendet, daher kein
    // darkMode-Modus konfiguriert.
    theme: {
        // Eckige Formensprache wie im Vereinsportal (siehe
        // resources/css/vdbs/tokens.css dort: "--radius-sm/md/lg sind auf
        // 0 gesetzt" - bewusste Abweichung vom allgemeinen VDBS-Styleguide
        // für Portal/Produkt-Oberflächen). Komplette Ersetzung der Skala
        // (kein `extend`), damit jede vorhandene `rounded-md`/`rounded-lg`
        // o. ä. Klasse im gesamten Code automatisch eckig wird, ohne jede
        // Stelle einzeln anzupassen. `full` bleibt rund (Avatare, Pills).
        borderRadius: {
            none: '0',
            sm: '0',
            DEFAULT: '0',
            md: '0',
            lg: '0',
            xl: '0',
            '2xl': '0',
            '3xl': '0',
            full: '9999px',
        },
        extend: {
            // Markendesign des Vereinsportals übernommen (O13/
            // PROJECT_SPEC.md Abschnitt 12: "endgültiges Corporate Design
            // später" - jetzt per Nutzerentscheidung umgesetzt, seit
            // "Design exakt übernehmen" per `var(...)` direkt an die
            // VDBS-Primitive aus resources/css/vdbs/tokens.css gebunden
            // (Markenpaket v7.2 / Farbsystem v6.0), statt Hex-Werte
            // getrennt zu pflegen - einzige Quelle der Wahrheit ist
            // tokens.css, hier nur noch Namensalias für Tailwind. Nur die
            // für ein Produkt ohne Dark Mode benötigten Hell-Modus-Werte -
            // siehe docs/DECISIONS.md.
            colors: {
                // Primäre Aktion (Buttons, Links, Fokus-Akzente) - im
                // Vereinsportal "--bg-action"/"--color-gruen-dunkel*".
                // `brand` bleibt der im Code bereits etablierte Name
                // (bg-brand, text-brand, ...), damit bestehende
                // Komponenten ohne Änderung die neue Farbe erhalten.
                brand: {
                    DEFAULT: 'var(--color-gruen-dunkel)',
                    light: 'var(--color-gruen)',
                    dark: 'var(--color-gruen-dunkler)',
                    soft: 'var(--color-gruen-hell)',
                    'soft-dark': 'var(--color-gruen-hell-hover)',
                },
                // Marken-Lila (sekundärer Akzent, VDBS "--color-lila*").
                marke: {
                    DEFAULT: 'var(--color-lila)',
                    dark: 'var(--color-lila-hover)',
                    soft: 'var(--color-lila-hell)',
                },
                ink: 'var(--color-ink)',
                // Status: VDBS-Töne statt generischer Tailwind-Defaults.
                error: {
                    DEFAULT: 'var(--color-fehler)',
                    dark: 'var(--color-fehler-dunkel)',
                    soft: 'var(--color-fehler-hell)',
                },
                warning: {
                    DEFAULT: 'var(--color-warnung-rand)',
                    text: 'var(--color-warnung-text)',
                    soft: 'var(--color-warnung-hell)',
                },
                success: {
                    DEFAULT: 'var(--color-gruen-dunkel)',
                    soft: 'var(--color-gruen-hell)',
                },
                // Gruppenfarben (VDBS "--color-group-1..6", Styleguide 9.2
                // "Gruppen-Marken"): im Vereinsportal für Kategorie-/
                // Diagramm-/Gruppen-Kennzeichnung gedacht. In
                // MethodenMatrix bislang die einzige Verwendungsstelle:
                // die rotierende Kachelfarbe auf dem Dashboard
                // (Dashboard.jsx, `CARD_COLORS`) - vorher ein frei
                // gewählter Tailwind-Regenbogen (indigo/emerald/rose/sky/
                // violet/amber), jetzt die sechs VDBS-Gruppenfarben in
                // ihrer festen Reihenfolge, siehe docs/DECISIONS.md.
                group: {
                    1: 'var(--color-group-1)',
                    2: 'var(--color-group-2)',
                    3: 'var(--color-group-3)',
                    4: 'var(--color-group-4)',
                    5: 'var(--color-group-5)',
                    6: 'var(--color-group-6)',
                },
                // Lesbare Schriftfarbe auf einer Gruppenfarbe (VDBS
                // "--text-on-group-light/-dark", component/data/
                // group-mark.css): Gruppe 3 (Petrol) und 5 (Rot) brauchen
                // wegen der Kontrastwerte weiße statt dunkler Schrift.
                'on-group': {
                    light: 'var(--color-ink)',
                    dark: 'var(--color-weiss)',
                },
            },
            fontFamily: {
                // Lato als Hausschrift, selbst gehostet wie im
                // Vereinsportal (kein Google-Fonts-CDN, siehe
                // resources/css/app.css für die @font-face-Regeln).
                sans: ['Lato', 'Segoe UI', 'system-ui', '-apple-system', 'sans-serif'],
                // NeulandFont nur für Hero-/Kampagnentitel (Corporate
                // Design 2026-12), siehe --font-family-display in
                // resources/css/vdbs/tokens.css. Als Tailwind-Utility
                // (`font-display`) für Stellen, die keine vdbs-*-Klasse
                // nutzen, z. B. handgebaute Marketing-/Hero-Blöcke.
                display: ['NeulandFont', 'Lato', 'Segoe UI', 'system-ui', '-apple-system', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
