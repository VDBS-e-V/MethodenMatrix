import js from '@eslint/js';
import react from 'eslint-plugin-react';
import reactHooks from 'eslint-plugin-react-hooks';
import globals from 'globals';

/**
 * Flat-Config (seit ESLint 9 der Standard, `.eslintrc.json` wird von
 * ESLint 9+ nicht mehr automatisch erkannt) - Migration im Rahmen der
 * Dependabot-Bereinigung (ESLint 8 -> 9, siehe docs/DECISIONS.md,
 * 2026-12-15). Inhaltlich unverändert gegenüber der vorherigen
 * `.eslintrc.json`: react-in-jsx-scope/prop-types weiterhin aus (keine
 * klassische JSX-Runtime-Pflicht, keine PropTypes-Pflicht in diesem
 * Projekt), Browser-Globals, ES2022, JSX aktiviert.
 */
export default [
    {
        files: ['**/*.{js,jsx}'],
    },
    js.configs.recommended,
    react.configs.flat.recommended,
    react.configs.flat['jsx-runtime'],
    reactHooks.configs.flat.recommended,
    {
        files: ['**/*.{js,jsx}'],
        languageOptions: {
            globals: {
                ...globals.browser,
            },
        },
        settings: {
            react: { version: 'detect' },
        },
        rules: {
            'react/prop-types': 'off',
            // eslint-plugin-react-hooks v6+ (Dependabot-Bereinigung,
            // siehe docs/DECISIONS.md, 2026-12-15) führt in "recommended"
            // zwei neue, sehr strenge Regeln als Fehler ein, die bereits
            // bestehende, bewusste und funktionierende Muster in diesem
            // Projekt treffen würden: "refs" (ein Ref während des Renders
            // aktuell halten, z. B. `onChangeRef.current = onChange;` in
            // RichTextEditor.jsx/Methods/Edit.jsx, um einen Effekt nicht
            // bei jeder Prop-Änderung neu laufen zu lassen) und
            // "set-state-in-effect" (Props-zu-State-Synchronisation nach
            // Server-Roundtrip, z. B. Account/Settings.jsx). Beide Muster
            // sind etabliert, getestet und laut React-Dokumentation
            // zulässige Fälle, keine echten Fehler - daher hier bewusst
            // deaktiviert statt mehrerer unzusammenhängender Refactorings
            // als Nebeneffekt einer reinen Abhängigkeitsaktualisierung.
            'react-hooks/refs': 'off',
            'react-hooks/set-state-in-effect': 'off',
        },
    },
];
