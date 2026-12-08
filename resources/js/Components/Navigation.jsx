import { useState } from 'react';
import { Link } from '@inertiajs/react';

/**
 * Horizontale Hauptnavigation mit mobiler Menüvariante (M01.3, F-01).
 *
 * Erhält im Grundgerüst nur die öffentliche Ansicht (Logo + Login-Button).
 * Die angemeldete Navigation (Startseite, Suche, Workshop-Reihen, Phasen,
 * Verwaltung) wird ab M02/M05 ergänzt, sobald es echte Rollen und Seiten
 * gibt – keine funktionslosen Menüpunkte für spätere Features.
 */
export default function Navigation() {
    const [mobileOpen, setMobileOpen] = useState(false);

    return (
        <header className="border-b border-gray-200 bg-white">
            <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
                <Link href="/" className="flex items-center gap-2 font-semibold text-gray-900">
                    <span className="inline-block h-8 w-8 rounded bg-brand" aria-hidden="true" />
                    <span>MethodenMatrix</span>
                </Link>

                {/* Desktop: horizontale Navigation */}
                <nav className="hidden items-center gap-6 md:flex" aria-label="Hauptnavigation">
                    <LoginButton />
                </nav>

                {/* Mobil: Menü-Button statt horizontaler Leiste */}
                <button
                    type="button"
                    className="inline-flex items-center justify-center rounded p-2 text-gray-700 md:hidden"
                    aria-expanded={mobileOpen}
                    aria-controls="mobile-menu"
                    aria-label={mobileOpen ? 'Menü schließen' : 'Menü öffnen'}
                    onClick={() => setMobileOpen((open) => !open)}
                >
                    <span className="sr-only">Menü</span>
                    <svg
                        className="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        strokeWidth="1.5"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        {mobileOpen ? (
                            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                        ) : (
                            <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                        )}
                    </svg>
                </button>
            </div>

            {mobileOpen && (
                <nav id="mobile-menu" className="border-t border-gray-200 px-4 py-3 md:hidden" aria-label="Mobile Navigation">
                    <LoginButton className="block w-full text-center" />
                </nav>
            )}
        </header>
    );
}

/**
 * Platzhalter für den echten OIDC-Login (M02, SSO_CONTRACT.md). Bewusst
 * kein Link ins Vereinsportal-Repository oder auf eine erfundene
 * Login-URL – der tatsächliche Authorization-Code-Flow existiert noch
 * nicht.
 */
function LoginButton({ className = '' }) {
    return (
        <button
            type="button"
            disabled
            title="Anmeldung über das Vereinsportal folgt in M02"
            className={`cursor-not-allowed rounded bg-gray-300 px-4 py-2 text-sm font-medium text-gray-600 ${className}`}
        >
            Anmelden (folgt in M02)
        </button>
    );
}
