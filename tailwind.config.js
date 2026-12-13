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
            // später" - jetzt per Nutzerentscheidung umgesetzt). Werte aus
            // VDBS-Vereinsportal, resources/css/vdbs/tokens.css
            // (Markenpaket v7.2 / Farbsystem v6.0), nur die für ein
            // Produkt ohne Dark Mode benötigten Hell-Modus-Werte - siehe
            // docs/DECISIONS.md.
            colors: {
                // Primäre Aktion (Buttons, Links, Fokus-Akzente) - im
                // Vereinsportal "--bg-action"/"--color-gruen-dunkel*".
                // `brand` bleibt der im Code bereits etablierte Name
                // (bg-brand, text-brand, ...), damit bestehende
                // Komponenten ohne Änderung die neue Farbe erhalten.
                brand: {
                    DEFAULT: '#057f5b',
                    light: '#2dc08e',
                    dark: '#046a4d',
                    soft: '#dcf8ea',
                    'soft-dark': '#c3ecd6',
                },
                // Marken-Lila (sekundärer Akzent, VDBS "--color-lila*").
                marke: {
                    DEFAULT: '#58275a',
                    dark: '#301531',
                    soft: '#efe6f0',
                },
                ink: '#0f172a',
                // Status: VDBS-Töne statt generischer Tailwind-Defaults.
                error: {
                    DEFAULT: '#b42318',
                    dark: '#8f1a10',
                    soft: '#fde8e6',
                },
                warning: {
                    DEFAULT: '#8a5a00',
                    text: '#6b4500',
                    soft: '#fff4d6',
                },
                success: {
                    DEFAULT: '#057f5b',
                    soft: '#dcf8ea',
                },
            },
            fontFamily: {
                // Lato als Hausschrift, selbst gehostet wie im
                // Vereinsportal (kein Google-Fonts-CDN, siehe
                // resources/css/app.css für die @font-face-Regeln).
                sans: ['Lato', 'Segoe UI', 'system-ui', '-apple-system', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
