import { afterEach } from 'vitest';
import { cleanup } from '@testing-library/react';
import '@testing-library/jest-dom/vitest';

// @testing-library/react registriert seinen Aufräum-Hook normalerweise
// automatisch über ein globales `afterEach` (z. B. bei Jest oder bei
// Vitests `test.globals: true`). Hier bewusst ohne `globals: true`
// konfiguriert (siehe vitest.config.js), damit Testdateien `describe`/
// `it`/`expect` wie gewohnt explizit aus `vitest` importieren und keine
// zusätzliche ESLint-Globals-Konfiguration für Testdateien nötig ist -
// daher hier der Aufräumschritt explizit verdrahtet. Ohne ihn bleiben
// DOM-Knoten vorheriger Tests (inkl. doppelter IDs) über Testfälle hinweg
// bestehen und führen zu falschen/mehrdeutigen Abfragetreffern.
afterEach(() => {
    cleanup();
});
