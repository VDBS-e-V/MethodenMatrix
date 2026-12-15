import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

// VDBS-Gruppenfarben (Styleguide 9.2, resources/css/vdbs/tokens.css
// "--color-group-1..6") statt eines frei gewählten Tailwind-Regenbogens
// (O13-Abschluss, docs/DECISIONS.md). Text-on-group-dark für Gruppe 3
// (Petrol) und 5 (Rot), sonst text-on-group-light - wie in der
// VDBS-Komponente .vdbs-group-mark.
const CARD_COLORS = [
    'bg-group-1 text-on-group-light',
    'bg-group-2 text-on-group-light',
    'bg-group-3 text-on-group-dark',
    'bg-group-4 text-on-group-light',
    'bg-group-5 text-on-group-dark',
    'bg-group-6 text-on-group-light',
];

function colorFor(index) {
    return CARD_COLORS[index % CARD_COLORS.length];
}

/**
 * F-01 Startseite (M05, PROJECT_SPEC.md Abschnitt 2). Ursprünglich die
 * einfache authentifizierte Zwischenseite aus M02 - Props `name`,
 * `roles`, `qualifications`, `contentAccess` bleiben unverändert
 * (siehe `tests/Feature/Auth/LoginTest.php`), ergänzt um die
 * eigentlichen Startseiteninhalte: große Suche, Workshop-Reihen und
 * Phasen als kompakte farbige Elemente (`HomepagePreferenceService`).
 *
 * Die Ein-/Ausblend- und Sortiermöglichkeit war ursprünglich inline über
 * einen "Startseite anpassen"-Umschalter eingebettet; sie ist seither
 * Teil der Nutzereinstellungen (`/nutzereinstellungen`,
 * `Account/Settings.jsx`) - das Dashboard verlinkt dorthin, siehe
 * docs/DECISIONS.md.
 */
export default function Dashboard({ name, roles, qualifications, contentAccess, phases, workshopSeries }) {
    const [query, setQuery] = useState('');

    function search(event) {
        event.preventDefault();
        router.get('/suche', query ? { q: query } : {});
    }

    return (
        <PublicLayout>
            <Head title="Startseite" />
            <div className="mx-auto max-w-4xl py-8">
                <h1 className="text-2xl font-semibold text-gray-900">
                    Willkommen{name ? `, ${name}` : ''}
                </h1>

                <form onSubmit={search} className="mt-6 flex items-center gap-2">
                    <input
                        type="text"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Methoden durchsuchen…"
                        className="w-full rounded border border-gray-300 px-4 py-3 text-lg"
                    />
                    <button type="submit" className="rounded bg-gray-900 px-4 py-3 text-sm font-medium text-white hover:bg-gray-700">
                        Suchen
                    </button>
                    <Link
                        href="/suche"
                        title="Erweiterte Suche"
                        aria-label="Erweiterte Suche"
                        className="rounded border border-gray-300 px-3 py-3 text-sm text-gray-700 hover:bg-gray-100"
                    >
                        ⚙
                    </Link>
                </form>

                {contentAccess !== 'none' && (
                    <>
                        <div className="mt-10 flex items-center justify-between">
                            <h2 className="text-lg font-semibold text-gray-900">Workshop-Reihen</h2>
                            <Link href="/nutzereinstellungen" className="text-sm text-gray-700 hover:underline">
                                Startseite anpassen
                            </Link>
                        </div>

                        {workshopSeries.length === 0 ? (
                            <p className="mt-3 text-sm text-gray-500">Keine Workshop-Reihen ausgewählt.</p>
                        ) : (
                            <div className="mt-3 flex flex-wrap gap-3">
                                {workshopSeries.map((series, index) => (
                                    <Link
                                        key={series.id}
                                        href={`/workshop-reihen/${series.id}`}
                                        className={`rounded px-4 py-3 text-sm font-medium ${colorFor(index)} hover:opacity-80`}
                                    >
                                        {series.name}
                                        {series.recommended && <span className="ml-2 text-xs opacity-75">★ empfohlen</span>}
                                    </Link>
                                ))}
                            </div>
                        )}

                        <h2 className="mt-10 text-lg font-semibold text-gray-900">Phasen</h2>

                        {phases.length === 0 ? (
                            <p className="mt-3 text-sm text-gray-500">Keine Phasen ausgewählt.</p>
                        ) : (
                            <div className="mt-3 flex flex-wrap gap-3">
                                {phases.map((phase, index) => (
                                    <Link
                                        key={phase.id}
                                        href={`/suche?phase_ids[]=${phase.id}`}
                                        className={`rounded px-4 py-3 text-sm font-medium ${colorFor(index)} hover:opacity-80`}
                                    >
                                        {phase.name}
                                    </Link>
                                ))}
                            </div>
                        )}
                    </>
                )}

                <dl className="mt-12 space-y-4 text-sm text-gray-700">
                    <div>
                        <dt className="font-medium text-gray-900">Rollen</dt>
                        <dd className="mt-1">{roles.length > 0 ? roles.join(', ') : 'keine'}</dd>
                    </div>
                    <div>
                        <dt className="font-medium text-gray-900">Qualifikationen</dt>
                        <dd className="mt-1">{qualifications.length > 0 ? qualifications.join(', ') : 'keine'}</dd>
                    </div>
                    <div>
                        <dt className="font-medium text-gray-900">Inhaltsrecht</dt>
                        <dd className="mt-1">{contentAccess}</dd>
                    </div>
                </dl>

                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    className="mt-8 rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Abmelden
                </button>
            </div>
        </PublicLayout>
    );
}
