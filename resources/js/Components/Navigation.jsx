import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';

/**
 * Hauptnavigation (M01.3, F-01, M02). Seit der Übernahme des
 * Vereinsportal-Markendesigns (siehe docs/DECISIONS.md, "Corporate
 * Design (O13-Abschluss)" und die Erweiterung vom 2026-12-14, "Design
 * exakt übernehmen") baut dieser Header auf den echten VDBS-Klassen auf
 * (`resources/css/vdbs/components/navigation/header.css`,
 * `.../data/avatar.css`, `.../navigation/dropdown.css`) statt auf
 * hand-nachgebauten Tailwind-Äquivalenten - Vorbild bleibt
 * `resources/views/components/vdbs/navigation/portal-header.blade.php`
 * im Vereinsportal-Repository.
 *
 * Bewusst abweichend von der Vorlage, da MethodenMatrix eine
 * React/Inertia-Anwendung ist (kein serverseitiges Blade +
 * progressive-enhancement-JavaScript wie im Vereinsportal):
 *   - Das Ein-/Ausklappen des mobilen Menüs läuft über React-State
 *     (`mobileOpen`) und Tailwinds responsive Sichtbarkeitsklassen,
 *     nicht über die dortige `.vdbs-js`/`data-vdbs-menu-toggle`-Logik
 *     (eigenes, dort mitgeliefertes Vanilla-JS, das hier nicht existiert
 *     und für denselben Effekt nicht nachgebaut werden muss).
 *   - Das Nutzermenü ist ein Button+Panel mit React-State statt eines
 *     nativen `<details>`-Elements; die echten `.vdbs-dropdown*`-Klassen
 *     greifen unabhängig vom zugrundeliegenden Element.
 *
 * Weiterhin ohne die Bereichs-/Systemumschaltung in Zeile 1 und ohne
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
        <header className="vdbs-header">
            {/* Zeile 1: nur die Bildmarke (wie im Vereinsportal - dort zusätzlich
                die Bereichs-/Systemumschaltung, die MethodenMatrix nicht kennt). */}
            <div className="vdbs-header__top">
                <div className="vdbs-container vdbs-header__top-inner">
                    <Link className="vdbs-header__logo" href="/" aria-label="MethodenMatrix – Startseite">
                        <img src="/images/brand/vdbs-bildmarke-breit.png" alt="VDBS e. V." />
                    </Link>

                    {/* Mobil: Menü-Button statt horizontaler Leiste (React-State statt
                        der Vereinsportal-eigenen `.vdbs-js`-Vanilla-JS-Logik, siehe oben). */}
                    <button
                        type="button"
                        className="vdbs-header__menu-toggle md:hidden"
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
            <div className="vdbs-container vdbs-header__main">
                <Link href="/" className="vdbs-header__brand">
                    <span className="vdbs-header__eyebrow">VDBS Portal</span>
                    <span className="vdbs-header__title">MethodenMatrix</span>
                </Link>

                <div className={`${mobileOpen ? 'flex' : 'hidden'} vdbs-header__actions w-full flex-col md:flex md:w-auto md:flex-row`} id="mobile-menu">
                    {user ? <PageLinks user={user} currentUrl={currentUrl} /> : null}
                    {user ? <AccountMenu user={user} /> : <LoginButton />}
                </div>
            </div>
        </header>
    );
}

/**
 * Seitenlinks (entspricht Zeile 2, `vdbs-main-nav` im Vereinsportal):
 * aktiver Link unterstrichen in Markenfarbe über `aria-current="page"`,
 * ausschließlich per CSS (`.vdbs-header__links a[aria-current="page"]`),
 * kein eigenes Tailwind-Äquivalent mehr.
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
        <nav className="vdbs-main-nav" aria-label="Hauptnavigation">
            <ul className="vdbs-header__links vdbs-header__links--large">
                {links.map((link) => {
                    const active = currentUrl === link.href || currentUrl.startsWith(`${link.href}/`);
                    return (
                        <li key={link.href}>
                            <Link href={link.href} aria-current={active ? 'page' : undefined}>
                                {link.label}
                            </Link>
                        </li>
                    );
                })}
            </ul>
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
        <a href="/login" className="vdbs-btn vdbs-btn--primary">
            <IconLogIn />
            Anmelden über das Vereinsportal
        </a>
    );
}

/**
 * Nutzermenü (entspricht dem Avatar-Dropdown im Vereinsportal-Header,
 * `x-vdbs.navigation.dropdown` + `x-vdbs.data.avatar`): Avatar mit
 * Initialen + Name als Auslöser, Panel mit Rollen und dem
 * Abmelden-Eintrag. Der Abmelden-Eintrag ruft denselben `/logout`-Fluss
 * wie bisher auf (selektive Vereinsportal-Abmeldung über
 * `Inertia::location()`, siehe LogoutTest.php). Keine weiteren Einträge
 * (z. B. „Mein Konto") - MethodenMatrix hat laut AGENTS.md bewusst keine
 * eigene Benutzerverwaltung, Konto/Profil werden ausschließlich im
 * Vereinsportal gepflegt. Die Rollenzeile ist eine MethodenMatrix-eigene
 * Ergänzung ohne Entsprechung im Vereinsportal-Dropdown.
 */
function AccountMenu({ user }) {
    const [open, setOpen] = useState(false);
    const name = user.name ?? 'Angemeldet';
    const initials = initialsFor(name);

    return (
        <div className="vdbs-dropdown vdbs-dropdown--plain vdbs-dropdown--end" {...(open ? { open: true } : {})}>
            <button
                type="button"
                className="vdbs-dropdown__trigger"
                aria-haspopup="true"
                aria-expanded={open}
                onClick={() => setOpen((isOpen) => !isOpen)}
            >
                <span className="vdbs-avatar vdbs-avatar--s" aria-hidden="true">
                    <span className="vdbs-avatar__initials">{initials}</span>
                </span>
                <span className="vdbs-header__user-name">{name}</span>
                <IconChevronDown className="vdbs-dropdown__chevron" />
            </button>

            {open && (
                <div className="vdbs-dropdown__menu">
                    {user.roles?.length > 0 && (
                        <p className="m-0 border-b border-gray-200 px-3 py-2 text-xs text-gray-500">
                            {user.roles.join(', ')}
                        </p>
                    )}
                    <button type="button" onClick={() => router.post('/logout')} className="vdbs-dropdown__item">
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
        <svg {...iconProps({ width: 16, height: 16, className })}>
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}
