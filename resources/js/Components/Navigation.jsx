import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';

/**
 * Hauptnavigation (M01.3, F-01, M02). Seit der Übernahme des
 * Vereinsportal-Markendesigns (siehe docs/DECISIONS.md, "Corporate
 * Design (O13-Abschluss)") zweizeilig aufgebaut wie der dortige
 * Kopfbereich im angemeldeten Zustand (`resources/views/components/vdbs/
 * navigation/portal-header.blade.php` im Vereinsportal-Repository):
 * Zeile 1 nur die VDBS-Bildmarke; Zeile 2 Eyebrow „VDBS Portal" +
 * fetter Produkttitel links, Seitenlinks und Nutzermenü (Avatar mit
 * Initialen, Name, Abmelden-Eintrag in einem Dropdown) rechts - bewusst
 * ohne die dortige Bereichs-/Systemumschaltung in Zeile 1 und ohne
 * Mehrfachebenen-Untermenüs, da MethodenMatrix (anders als das
 * mehrbereichige Vereinsportal) nur eine flache Liste von Seiten kennt.
 *
 * Zeigt je nach geteiltem `auth.user`-Prop (HandleInertiaRequests, gesetzt
 * von RequiresPortalSession für Anfragen im geschützten Bereich) entweder
 * den Login-Button oder die Seitenlinks samt Nutzermenü. Seit M04 zudem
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
    const currentUrl = usePage().url;
    const user = auth?.user ?? null;

    return (
        <header className="bg-white shadow-sm">
            {/* Zeile 1: nur die Bildmarke (wie im Vereinsportal - dort zusätzlich
                die Bereichs-/Systemumschaltung, die MethodenMatrix nicht kennt). */}
            <div className="border-b border-gray-200">
                <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-2">
                    <Link href="/" aria-label="MethodenMatrix – Startseite">
                        <img src="/images/brand/vdbs-bildmarke-breit.png" alt="VDBS e. V." className="h-8 w-auto" />
                    </Link>

                    {/* Mobil: Menü-Button statt horizontaler Leiste */}
                    <button
                        type="button"
                        className="inline-flex h-10 w-10 items-center justify-center text-gray-700 md:hidden"
                        aria-expanded={mobileOpen}
                        aria-controls="mobile-menu"
                        aria-label={mobileOpen ? 'Menü schließen' : 'Menü öffnen'}
                        onClick={() => setMobileOpen((open) => !open)}
                    >
                        {mobileOpen ? <IconX /> : <IconMenu />}
                    </button>
                </div>
            </div>

            {/* Zeile 2: Produkttitel links, Seitenlinks + Nutzermenü rechts. */}
            <div className="mx-auto max-w-6xl px-4 py-4">
                <div className="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                    <Link href="/" className="block">
                        <p className="m-0 text-sm font-medium text-gray-500">VDBS Portal</p>
                        <p className="m-0 text-xl font-black leading-tight text-gray-900">MethodenMatrix</p>
                    </Link>

                    <div className={`${mobileOpen ? 'flex' : 'hidden'} w-full flex-col gap-4 md:flex md:w-auto md:flex-row md:items-center md:gap-6`} id="mobile-menu">
                        {user ? <PageLinks user={user} currentUrl={currentUrl} /> : null}
                        {user ? <AccountMenu user={user} /> : <LoginButton />}
                    </div>
                </div>
            </div>
        </header>
    );
}

/**
 * Seitenlinks (entspricht Zeile 2, `vdbs-main-nav` im Vereinsportal):
 * aktiver Link unterstrichen in Markenfarbe (`aria-current="page"`,
 * identisches Muster wie dort über `text-decoration-color`).
 */
function PageLinks({ user, currentUrl }) {
    const links = [
        { href: '/suche', label: 'Suche' },
        { href: '/workshop-reihen', label: 'Workshop-Reihen' },
        { href: '/meine-phasenreihenfolge', label: 'Meine Phasenreihenfolge' },
        ...(user.canManage
            ? [
                  { href: '/verwaltung', label: 'Verwaltung' },
                  { href: '/referenzdaten', label: 'Referenzdaten verwalten' },
                  { href: '/import', label: 'Import' },
              ]
            : []),
    ];

    return (
        <nav className="flex flex-col gap-3 text-base font-medium md:flex-row md:items-center md:gap-6" aria-label="Hauptnavigation">
            {links.map((link) => {
                const active = currentUrl === link.href || currentUrl.startsWith(`${link.href}/`);
                return (
                    <Link
                        key={link.href}
                        href={link.href}
                        aria-current={active ? 'page' : undefined}
                        className={
                            active
                                ? 'text-gray-900 underline decoration-brand decoration-[3px] underline-offset-4'
                                : 'text-gray-900 hover:underline'
                        }
                    >
                        {link.label}
                    </Link>
                );
            })}
        </nav>
    );
}

/**
 * Startet den echten OIDC-Autorisierungscode-Fluss (M02, SSO_CONTRACT.md).
 * Normaler Linkaufruf (kein Inertia-visit), da der Browser zum Vereinsportal
 * weitergeleitet werden muss, nicht zu einer weiteren MethodenMatrix-Seite.
 */
function LoginButton() {
    return (
        <a
            href="/login"
            className="inline-flex items-center gap-2 bg-brand px-4 py-2 text-sm font-medium text-white hover:brightness-95"
        >
            <IconLogIn />
            Anmelden über das Vereinsportal
        </a>
    );
}

/**
 * Nutzermenü (entspricht dem Avatar-Dropdown im Vereinsportal-Header):
 * Avatar mit Initialen + Name als Auslöser, Dropdown mit Rollen und dem
 * Abmelden-Eintrag. Der Abmelden-Eintrag ruft denselben `/logout`-Fluss
 * wie bisher auf (selektive Vereinsportal-Abmeldung über
 * `Inertia::location()`, siehe LogoutTest.php). Keine weiteren Einträge
 * (z. B. „Mein Konto") - MethodenMatrix hat laut AGENTS.md bewusst keine
 * eigene Benutzerverwaltung, Konto/Profil werden ausschließlich im
 * Vereinsportal gepflegt.
 */
function AccountMenu({ user }) {
    const [open, setOpen] = useState(false);
    const name = user.name ?? 'Angemeldet';
    const initials = initialsFor(name);

    return (
        <div className="relative">
            <button
                type="button"
                className="flex items-center gap-2"
                aria-haspopup="true"
                aria-expanded={open}
                onClick={() => setOpen((isOpen) => !isOpen)}
            >
                <span className="flex h-8 w-8 items-center justify-center bg-brand-soft text-sm font-bold text-brand-dark" aria-hidden="true">
                    {initials}
                </span>
                <span className="max-w-[16rem] truncate text-sm font-medium text-gray-900">{name}</span>
                <IconChevronDown className={open ? 'rotate-180' : ''} />
            </button>

            {open && (
                <div className="absolute right-0 top-full z-10 mt-2 min-w-[14rem] border border-gray-200 bg-white shadow-md">
                    {user.roles?.length > 0 && (
                        <p className="m-0 border-b border-gray-200 px-4 py-3 text-xs text-gray-500">
                            {user.roles.join(', ')}
                        </p>
                    )}
                    <button
                        type="button"
                        onClick={() => router.post('/logout')}
                        className="flex w-full items-center gap-2 px-4 py-3 text-left text-sm text-gray-700 hover:bg-gray-50"
                    >
                        <IconLogOut />
                        Abmelden
                    </button>
                </div>
            )}
        </div>
    );
}

function initialsFor(name) {
    const parts = name.trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) {
        return '?';
    }
    const first = parts[0].charAt(0);
    const last = parts.length > 1 ? parts[parts.length - 1].charAt(0) : '';
    return `${first}${last}`.toUpperCase();
}

/* Icons im Lucide-Stil (identisch zu den im Vereinsportal verwendeten
 * Umrisslinien, ISC-Lizenz), lokal als Inline-SVG statt einer
 * zusätzlichen Laufzeitabhängigkeit - MethodenMatrix nutzt bislang kein
 * Icon-Paket. */
function iconProps(extra = {}) {
    return {
        width: 22,
        height: 22,
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 2,
        strokeLinecap: 'round',
        strokeLinejoin: 'round',
        'aria-hidden': 'true',
        ...extra,
    };
}

function IconMenu() {
    return (
        <svg {...iconProps()}>
            <path d="M4 5h16" />
            <path d="M4 12h16" />
            <path d="M4 19h16" />
        </svg>
    );
}

function IconX() {
    return (
        <svg {...iconProps()}>
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </svg>
    );
}

function IconLogIn() {
    return (
        <svg {...iconProps({ width: 18, height: 18 })}>
            <path d="m10 17 5-5-5-5" />
            <path d="M15 12H3" />
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
        </svg>
    );
}

function IconLogOut() {
    return (
        <svg {...iconProps({ width: 18, height: 18 })}>
            <path d="m16 17 5-5-5-5" />
            <path d="M21 12H9" />
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
        </svg>
    );
}

function IconChevronDown({ className = '' }) {
    return (
        <svg {...iconProps({ width: 16, height: 16, className: `transition-transform ${className}` })}>
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}
