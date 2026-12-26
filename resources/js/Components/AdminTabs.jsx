import { Link, usePage } from '@inertiajs/react';

/**
 * Gemeinsame Reiterleiste für den konsolidierten Verwaltungsbereich: alle
 * reinen Verwaltungsseiten (Übersicht, Methoden, Entwürfe, Archiv,
 * Referenzdaten, Import) sind seit der Konsolidierung nur noch über den
 * einen Navigationspunkt „Verwaltung" erreichbar (siehe Navigation.jsx)
 * und teilen sich hier eine sichtbare Unternavigation, statt als
 * getrennte Hauptnavigationspunkte nebeneinanderzustehen.
 *
 * Bewusst **nicht** Teil davon: „Workshop-Reihen" - diese Seite ist für
 * jede authentifizierte Person lesbar (Verwaltungsaktionen sind dort nur
 * eingebettet), bleibt also ein eigener Hauptnavigationspunkt. Ebenso
 * nicht Teil davon: der secret-geschützte Update-Assistent
 * (app/Http/Controllers/Update), ein vollständig getrennter Bereich ohne
 * Portal-Anmeldung.
 */
const TABS = [
    { href: '/verwaltung', label: 'Übersicht' },
    { href: '/methoden', label: 'Methoden' },
    { href: '/methoden/entwuerfe', label: 'Entwürfe' },
    { href: '/qualitaet', label: 'Qualität' },
    { href: '/verwaltung/archiv', label: 'Archiv' },
    { href: '/referenzdaten', label: 'Referenzdaten' },
    { href: '/import', label: 'Import' },
];

export default function AdminTabs() {
    const currentUrl = usePage().url;

    return (
        <nav className="-mt-2 mb-8 border-b border-gray-200" aria-label="Verwaltungsbereich">
            <ul className="flex flex-wrap gap-x-6 gap-y-2">
                {TABS.map((tab) => {
                    const active = currentUrl === tab.href || currentUrl.startsWith(`${tab.href}/`);

                    return (
                        <li key={tab.href}>
                            <Link
                                href={tab.href}
                                aria-current={active ? 'page' : undefined}
                                className={`inline-block border-b-2 px-1 pb-2 text-sm font-medium ${
                                    active
                                        ? 'border-gray-900 text-gray-900'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                }`}
                            >
                                {tab.label}
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
