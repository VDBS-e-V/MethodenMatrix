import { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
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

function swap(list, i, j) {
    const copy = [...list];
    [copy[i], copy[j]] = [copy[j], copy[i]];

    return copy;
}

/**
 * F-01 Startseite (M05, PROJECT_SPEC.md Abschnitt 2). Ursprünglich die
 * einfache authentifizierte Zwischenseite aus M02 - Props `name`,
 * `roles`, `qualifications`, `contentAccess` bleiben unverändert
 * (siehe `tests/Feature/Auth/LoginTest.php`), ergänzt um die
 * eigentlichen Startseiteninhalte: große Suche, Workshop-Reihen und
 * Phasen als kompakte farbige Elemente mit persönlicher Ein-/
 * Ausblend- und Sortiermöglichkeit (`HomepagePreferenceService`).
 */
export default function Dashboard({ name, roles, qualifications, contentAccess, phases, workshopSeries, allPhases, allWorkshopSeries }) {
    const [query, setQuery] = useState('');
    const [customizing, setCustomizing] = useState(false);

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
                            <button type="button" onClick={() => setCustomizing(!customizing)} className="text-sm text-gray-700 hover:underline">
                                {customizing ? 'Fertig' : 'Startseite anpassen'}
                            </button>
                        </div>

                        {customizing ? (
                            <CustomizeList
                                title="Workshop-Reihen"
                                allItems={allWorkshopSeries}
                                visibleItems={workshopSeries}
                                saveUrl="/start/reihen"
                                resetUrl="/start/reihen"
                            />
                        ) : workshopSeries.length === 0 ? (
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

                        {customizing ? (
                            <CustomizeList
                                title="Phasen"
                                allItems={allPhases}
                                visibleItems={phases}
                                saveUrl="/start/phasen"
                                resetUrl="/start/phasen"
                            />
                        ) : phases.length === 0 ? (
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

/**
 * Ein-/Ausblenden und Sortieren (PROJECT_SPEC.md Abschnitt 2): zeigt
 * **alle** Einträge (`allItems`), nicht nur die aktuell sichtbaren -
 * sonst könnte eine ausgeblendete Reihe/Phase nie wieder eingeblendet
 * werden. Checkbox = sichtbar; Reihenfolge wird über die volle Liste
 * verwaltet, beim Speichern aber auf die angehakten Einträge gefiltert
 * ("Speichern" sendet nur die sichtbare Teilmenge in ihrer Reihenfolge,
 * siehe HomepagePreferenceService).
 */
function CustomizeList({ allItems, visibleItems, saveUrl, resetUrl }) {
    const [order, setOrder] = useState(() => initialOrder(allItems, visibleItems));
    const { errors } = usePage().props;

    useEffect(() => setOrder(initialOrder(allItems, visibleItems)), [allItems, visibleItems]);

    function toggle(id) {
        setOrder(order.map((item) => (item.id === id ? { ...item, visible: ! item.visible } : item)));
    }

    function moveUp(index) {
        if (index === 0) return;
        setOrder(swap(order, index, index - 1));
    }

    function moveDown(index) {
        if (index === order.length - 1) return;
        setOrder(swap(order, index, index + 1));
    }

    function save() {
        router.put(saveUrl, {
            ordered_ids: order.filter((item) => item.visible).map((item) => item.id),
        }, { preserveScroll: true });
    }

    function reset() {
        router.delete(resetUrl, { preserveScroll: true });
    }

    return (
        <div className="mt-3 max-w-md">
            {(errors?.phases || errors?.workshopSeries) && (
                <p className="mb-2 text-sm text-error">{errors.phases || errors.workshopSeries}</p>
            )}
            <ul className="divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {order.map((item, index) => (
                    <li key={item.id} className="flex items-center justify-between gap-3 px-4 py-2">
                        <label className="flex items-center gap-2 text-sm text-gray-800">
                            <input type="checkbox" checked={item.visible} onChange={() => toggle(item.id)} />
                            {item.name}
                        </label>
                        <div className="flex items-center gap-1">
                            <button type="button" onClick={() => moveUp(index)} disabled={index === 0} className="rounded px-2 py-1 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-30">
                                ↑
                            </button>
                            <button type="button" onClick={() => moveDown(index)} disabled={index === order.length - 1} className="rounded px-2 py-1 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-30">
                                ↓
                            </button>
                        </div>
                    </li>
                ))}
            </ul>
            <div className="mt-3 flex gap-3">
                <button type="button" onClick={save} className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                    Speichern
                </button>
                <button type="button" onClick={reset} className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300">
                    Zurücksetzen
                </button>
            </div>
        </div>
    );
}

function initialOrder(allItems, visibleItems) {
    const visibleIds = visibleItems.map((item) => item.id);
    const visible = visibleItems.map((item) => ({ id: item.id, name: item.name, visible: true }));
    const hidden = allItems
        .filter((item) => ! visibleIds.includes(item.id))
        .map((item) => ({ id: item.id, name: item.name, visible: false }));

    return [...visible, ...hidden];
}
