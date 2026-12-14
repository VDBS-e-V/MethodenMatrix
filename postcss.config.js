export default {
    plugins: {
        // Löst `@import` zuverlässig auf, auch wenn es (wie in
        // resources/css/app.css) zwischen den `@tailwind`-Direktiven
        // steht - ohne dieses Plugin wird ein `@import` nach anderen
        // Regeln von Vites eigenem CSS-Resolver stillschweigend verworfen
        // statt eingefügt (beobachtet beim Portieren der
        // VDBS-Vereinsportal-Tokens/Komponenten, siehe docs/DECISIONS.md).
        // Muss vor `tailwindcss` laufen, damit die eingefügten Dateien
        // noch von Tailwinds JIT-Engine verarbeitet werden.
        'postcss-import': {},
        tailwindcss: {},
        autoprefixer: {},
    },
};
