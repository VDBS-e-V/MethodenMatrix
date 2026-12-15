import { defineConfig } from 'vitest/config';
import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';

// Eigene, von vite.config.js getrennte Konfiguration: vite.config.js bindet
// das laravel-vite-plugin ein, das ein echtes Laravel-Manifest erwartet und
// für reine JS-Komponententests weder nötig noch hilfreich ist (gleiches
// Muster wie tests/TestCase.php::withoutVite() auf der PHP-Seite). Läuft
// ausschließlich lokal/in CI (npm run test), nie auf STRATO (AGENTS.md:
// kein Node-Prozess zur Laufzeit).
export default defineConfig({
    plugins: [react()],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    test: {
        environment: 'jsdom',
        setupFiles: ['./resources/js/testSetup.js'],
    },
});
