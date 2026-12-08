/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],
    // Kein Dark Mode im MVP (PROJECT_SPEC.md Abschnitt 1/12): es werden
    // bewusst keine `dark:`-Utilities verwendet, daher kein darkMode-Modus
    // konfiguriert.
    theme: {
        extend: {
            // Zentrale Design-Tokens fuer das neutrale Uebergangsdesign
            // (PROJECT_SPEC.md Abschnitt 12, O13). Werden durch das
            // endgueltige Corporate Design ersetzt, nicht erfunden.
            colors: {
                brand: {
                    DEFAULT: '#2563eb',
                    light: '#3b82f6',
                    dark: '#1e40af',
                },
            },
            fontFamily: {
                sans: ['system-ui', 'Segoe UI', 'Helvetica', 'Arial', 'sans-serif'],
            },
        },
    },
    plugins: [],
};
