import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';

// Build und Assets entstehen ausschliesslich lokal/in CI; auf STRATO
// laeuft kein Node-Prozess (AGENTS.md, ROADMAP.md M01.5). `npm run build`
// erzeugt das fertige public/build/-Verzeichnis, das Teil des
// Deploy-Pakets ist.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.jsx'],
            refresh: true,
        }),
        react(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
});
