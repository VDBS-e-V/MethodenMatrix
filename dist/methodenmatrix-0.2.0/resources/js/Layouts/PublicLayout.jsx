import Navigation from '@/Components/Navigation';

/**
 * Grundlayout für öffentliche Seiten (F-01, M01.3). Enthält horizontale
 * Navigation samt mobiler Variante; angemeldete Bereiche erhalten ab M02
 * ein eigenes Layout mit erweiterter Navigation (Suche, Workshop-Reihen,
 * Phasen, Verwaltung).
 */
export default function PublicLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col bg-gray-50">
            <Navigation />
            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-8">{children}</main>
        </div>
    );
}
