import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

function durationLabel(result) {
    if (!result.durationMinMinutes) return '–';
    if (result.durationMinMinutes === result.durationMaxMinutes) {
        return `${result.durationMinMinutes} Minuten`;
    }
    return `${result.durationMinMinutes}–${result.durationMaxMinutes} Minuten`;
}

function groupSizeLabel(result) {
    if (!result.groupSizeMin) return '–';
    if (result.groupSizeNoMax) return `ab ${result.groupSizeMin} Personen`;
    return `${result.groupSizeMin}–${result.groupSizeMax} Personen`;
}

function toggleId(list, id) {
    return list.includes(id) ? list.filter((item) => item !== id) : [...list, id];
}

/**
 * F-02 Suche (M05, PROJECT_SPEC.md Abschnitt 3). Filter werden erst beim
 * Klick auf "Anwenden" angewendet (O12, als kleine Entscheidung
 * umgesetzt statt sofortiger Aktualisierung - einfacher und
 * vorhersehbarer, siehe docs/DECISIONS.md), die Tabellen-/Kartenansicht
 * dagegen schaltet sofort um und wird serverseitig je Portal-Konto
 * gespeichert (`preferredView`).
 */
export default function SearchIndex({ filters, results, total, durationBudgets, phases, socialForms, workshopSeries, preferredView }) {
    const [form, setForm] = useState({
        q: filters.query || '',
        phaseIds: filters.phaseIds || [],
        socialFormIds: filters.socialFormIds || [],
        workshopSeriesIds: filters.workshopSeriesIds || [],
        durationBudget: filters.durationBudget || '',
        groupSize: filters.groupSize || '',
        sort: filters.sort || '',
    });
    const [view, setView] = useState(preferredView);
    const [showFilters, setShowFilters] = useState(false);

    function apply(event) {
        event?.preventDefault();

        router.get('/suche', {
            q: form.q || undefined,
            phase_ids: form.phaseIds,
            social_form_ids: form.socialFormIds,
            workshop_series_ids: form.workshopSeriesIds,
            duration_budget: form.durationBudget || undefined,
            group_size: form.groupSize || undefined,
            sort: form.sort || undefined,
        }, { preserveState: true, replace: true });
    }

    function switchView(nextView) {
        setView(nextView);
        router.put('/suche/ansicht', { view: nextView }, { preserveState: true, preserveScroll: true });
    }

    return (
        <PublicLayout>
            <Head title="Suche" />

            <form onSubmit={apply}>
                <input
                    type="text"
                    value={form.q}
                    onChange={(event) => setForm({ ...form, q: event.target.value })}
                    placeholder="Suchbegriff (Titel, Material, Durchführung)"
                    className="w-full rounded border border-gray-300 px-4 py-3 text-lg"
                />

                <div className="mt-3 flex items-center justify-between">
                    <button
                        type="button"
                        onClick={() => setShowFilters(!showFilters)}
                        className="text-sm text-gray-700 hover:underline"
                    >
                        {showFilters ? 'Filter ausblenden' : 'Erweiterte Suche / Filter'}
                    </button>
                    <button type="submit" className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                        Anwenden
                    </button>
                </div>

                {showFilters && (
                    <div className="mt-4 grid gap-6 rounded border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p className="text-sm font-medium text-gray-900">Phase</p>
                            <div className="mt-2 space-y-1">
                                {phases.map((phase) => (
                                    <label key={phase.id} className="flex items-center gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={form.phaseIds.includes(phase.id)}
                                            onChange={() => setForm({ ...form, phaseIds: toggleId(form.phaseIds, phase.id) })}
                                        />
                                        {phase.name}
                                    </label>
                                ))}
                            </div>
                        </div>

                        <div>
                            <p className="text-sm font-medium text-gray-900">Sozialform</p>
                            <div className="mt-2 space-y-1">
                                {socialForms.map((socialForm) => (
                                    <label key={socialForm.id} className="flex items-center gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={form.socialFormIds.includes(socialForm.id)}
                                            onChange={() => setForm({ ...form, socialFormIds: toggleId(form.socialFormIds, socialForm.id) })}
                                        />
                                        {socialForm.name}
                                    </label>
                                ))}
                            </div>
                        </div>

                        <div>
                            <p className="text-sm font-medium text-gray-900">Workshop-Reihe</p>
                            <div className="mt-2 space-y-1">
                                {workshopSeries.map((series) => (
                                    <label key={series.id} className="flex items-center gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={form.workshopSeriesIds.includes(series.id)}
                                            onChange={() => setForm({ ...form, workshopSeriesIds: toggleId(form.workshopSeriesIds, series.id) })}
                                        />
                                        {series.name}
                                    </label>
                                ))}
                            </div>
                        </div>

                        <div>
                            <p className="text-sm font-medium text-gray-900">Zeitbudget</p>
                            <div className="mt-2 flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    onClick={() => setForm({ ...form, durationBudget: '' })}
                                    className={`rounded px-3 py-1 text-sm ${form.durationBudget === '' ? 'bg-gray-900 text-white' : 'bg-gray-200 text-gray-800'}`}
                                >
                                    egal
                                </button>
                                {durationBudgets.map((budget) => (
                                    <button
                                        key={budget}
                                        type="button"
                                        onClick={() => setForm({ ...form, durationBudget: budget })}
                                        className={`rounded px-3 py-1 text-sm ${form.durationBudget === budget ? 'bg-gray-900 text-white' : 'bg-gray-200 text-gray-800'}`}
                                    >
                                        {budget} Min.
                                    </button>
                                ))}
                            </div>

                            <p className="mt-4 text-sm font-medium text-gray-900">Gruppengröße</p>
                            <input
                                type="number"
                                min="1"
                                value={form.groupSize}
                                onChange={(event) => setForm({ ...form, groupSize: event.target.value })}
                                placeholder="Personenzahl"
                                className="mt-2 w-full rounded border border-gray-300 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>
                )}
            </form>

            <div className="mt-6 flex items-center justify-between">
                <p className="text-sm text-gray-600">{total} {total === 1 ? 'Treffer' : 'Treffer'}</p>
                <div className="flex items-center gap-4">
                    <select
                        value={form.sort}
                        onChange={(event) => setForm({ ...form, sort: event.target.value })}
                        onBlur={apply}
                        className="rounded border border-gray-300 px-2 py-1 text-sm"
                    >
                        <option value="">Relevanz</option>
                        <option value="title">Titel</option>
                        <option value="aktualitaet">Aktualität</option>
                    </select>
                    <div className="flex gap-1 rounded border border-gray-300 p-1 text-sm">
                        <button
                            type="button"
                            onClick={() => switchView('table')}
                            className={`rounded px-3 py-1 ${view === 'table' ? 'bg-gray-900 text-white' : 'text-gray-700'}`}
                        >
                            Tabelle
                        </button>
                        <button
                            type="button"
                            onClick={() => switchView('cards')}
                            className={`rounded px-3 py-1 ${view === 'cards' ? 'bg-gray-900 text-white' : 'text-gray-700'}`}
                        >
                            Karten
                        </button>
                    </div>
                </div>
            </div>

            {results.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Keine Treffer für die aktuelle Suche/Filter.</p>
            ) : view === 'cards' ? (
                <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {results.map((result) => (
                        <Link
                            key={result.methodId}
                            href={`/methoden/${result.methodId}`}
                            className="rounded border border-gray-200 bg-white p-4 hover:border-gray-300 hover:shadow-sm"
                        >
                            <h2 className="font-semibold text-gray-900">{result.title || '(ohne Titel)'}</h2>
                            {result.durchfuehrungExcerpt && (
                                <p className="mt-1 text-sm text-gray-600">{result.durchfuehrungExcerpt}</p>
                            )}
                            <dl className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                                <div>{result.phase}</div>
                                <div>{durationLabel(result)}</div>
                                <div>{groupSizeLabel(result)}</div>
                            </dl>
                            {result.timeWarning && (
                                <p className="mt-2 text-xs font-medium text-warning-text">
                                    Höchstdauer liegt über dem gewählten Zeitbudget.
                                </p>
                            )}
                        </Link>
                    ))}
                </div>
            ) : (
                <table className="mt-6 w-full divide-y divide-gray-200 rounded border border-gray-200 bg-white text-sm">
                    <thead>
                        <tr className="text-left text-gray-500">
                            <th className="px-4 py-2 font-medium">Titel</th>
                            <th className="px-4 py-2 font-medium">Phase</th>
                            <th className="px-4 py-2 font-medium">Dauer</th>
                            <th className="px-4 py-2 font-medium">Gruppengröße</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-200">
                        {results.map((result) => (
                            <tr key={result.methodId}>
                                <td className="px-4 py-3">
                                    <Link href={`/methoden/${result.methodId}`} className="font-medium text-gray-900 hover:underline">
                                        {result.title || '(ohne Titel)'}
                                    </Link>
                                </td>
                                <td className="px-4 py-3 text-gray-700">{result.phase}</td>
                                <td className="px-4 py-3 text-gray-700">
                                    {durationLabel(result)}
                                    {result.timeWarning && (
                                        <span className="ml-2 text-xs font-medium text-warning-text">über Zeitbudget</span>
                                    )}
                                </td>
                                <td className="px-4 py-3 text-gray-700">{groupSizeLabel(result)}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </PublicLayout>
    );
}
