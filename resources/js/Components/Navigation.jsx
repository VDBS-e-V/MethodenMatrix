import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';

/**
 * Horizontale Hauptnavigation mit mobiler Menüvariante (M01.3, F-01, M02).
 *
 * Zeigt je nach geteiltem `auth.user`-Prop (HandleInertiaRequests, gesetzt
 * von RequiresPortalSession für Anfragen im geschützten Bereich) entweder
 * den Login-Button oder Name/Rollen samt Abmelden-Button. Seit M04 zudem
 * „Workshop-Reihen" und „Meine Phasenreihenfolge" (jede angemeldete
 * Person) sowie „Verwaltung" und „Referenzdaten verwalten" (nur
 * `auth.user.canManage` – „Verwaltung" verlinkt auf die zentrale
 * Übersicht aus app/Modules/Management, die wiederum auf alle
 * Unterseiten inkl. Referenzdaten verweist). Seit M05 zudem „Suche"
 * (jede angemeldete Person mit mindestens Lese-Inhaltsrecht; der
 * Controller selbst verweigert `ACCESS_NONE`, kein zusaetzlicher
 * Sichtbarkeits-Check hier - ein sichtbarer, aber 403-fuehrender Link
 * waere kein funktionsloser Menuepunkt). Seit M07 zudem „Import" (nur
 * `auth.user.canManage`, siehe app/Modules/Import).
 */
export default function Navigation() {
    const [mobileOpen, setMobileOpen] = useState(false);
    const { auth } = usePage().props;
    const user = auth?.user ?? null;

    return (
        <header className="border-b border-gray-200 bg-white">
            <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
                <Link href="/" className="flex items-center gap-3 font-semibold text-gray-900">
                    <img src="/images/brand/vdbs-bildmarke-breit.png" alt="VDBS e. V." className="h-8 w-auto" />
                    <span className="border-l border-gray-300 pl-3">MethodenMatrix</span>
                </Link>

                {/* Desktop: horizontale Navigation */}
                <nav className="hidden items-center gap-6 md:flex" aria-label="Hauptnavigation">
                    {user ? <AccountMenu user={user} /> : <LoginButton />}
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
                    {user ? (
                        <AccountMenu user={user} className="flex-col items-stretch text-center" />
                    ) : (
                        <LoginButton className="block w-full text-center" />
                    )}
                </nav>
            )}
        </header>
    );
}

/**
 * Startet den echten OIDC-Autorisierungscode-Fluss (M02, SSO_CONTRACT.md).
 * Normaler Linkaufruf (kein Inertia-visit), da der Browser zum Vereinsportal
 * weitergeleitet werden muss, nicht zu einer weiteren MethodenMatrix-Seite.
 */
function LoginButton({ className = '' }) {
    return (
        <a
            href="/login"
            className={`rounded bg-brand px-4 py-2 text-sm font-medium text-white hover:brightness-95 ${className}`}
        >
            Anmelden über das Vereinsportal
        </a>
    );
}

/**
 * Angemeldeter Zustand: Name (+ Rollen, falls vorhanden) und
 * Abmelden-Button. Der Abmelden-Button ruft denselben `/logout`-Fluss wie
 * bisher Dashboard.jsx auf (selektive Vereinsportal-Abmeldung über
 * `Inertia::location()`, siehe LogoutTest.php) – hier zentral statt nur
 * auf der Dashboard-Platzhalterseite, da angemeldete Personen sich jetzt
 * von jeder Seite aus abmelden können sollen.
 */
function AccountMenu({ user, className = '' }) {
    return (
        <div className={`flex items-center gap-4 ${className}`}>
            <Link href="/suche" className="text-sm text-gray-700 hover:underline">
                Suche
            </Link>
            <Link href="/workshop-reihen" className="text-sm text-gray-700 hover:underline">
                Workshop-Reihen
            </Link>
            <Link href="/meine-phasenreihenfolge" className="text-sm text-gray-700 hover:underline">
                Meine Phasenreihenfolge
            </Link>
            {user.canManage && (
                <>
                    <Link href="/verwaltung" className="text-sm text-gray-700 hover:underline">
                        Verwaltung
                    </Link>
                    <Link href="/referenzdaten" className="text-sm text-gray-700 hover:underline">
                        Referenzdaten verwalten
                    </Link>
                    <Link href="/import" className="text-sm text-gray-700 hover:underline">
                        Import
                    </Link>
                </>
            )}
            <span className="text-sm text-gray-700">
                {user.name ?? 'Angemeldet'}
                {user.roles?.length > 0 && (
                    <span className="text-gray-500"> ({user.roles.join(', ')})</span>
                )}
            </span>
            <button
                type="button"
                onClick={() => router.post('/logout')}
                className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
            >
                Abmelden
            </button>
        </div>
    );
}
