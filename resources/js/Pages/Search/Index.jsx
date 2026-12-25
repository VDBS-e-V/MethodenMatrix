import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import SearchField from '@/Components/Forms/SearchField';
import Select from '@/Components/Forms/Select';
import MultiSelect from '@/Components/Forms/MultiSelect';
import Button from '@/Components/Forms/Button';
import Teaser from '@/Components/Teaser';
import EmptyState from '@/Components/EmptyState';
import { IconSlidersHorizontal } from '@/Components/Forms/icons';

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

/**
 * F-02 Suche (M05, PROJECT_SPEC.md Abschnitt 3). Filter werden erst beim
 * Klick auf "Anwenden" angewendet (O12, als kleine Entscheidung
 * umgesetzt statt sofortiger Aktualisierung - einfacher und
 * vorhersehbarer, siehe docs/DECISIONS.md), die Tabellen-/Kartenansicht
 * dagegen schaltet sofort um und wird serverseitig je Portal-Konto
 * gespeichert (`preferredView`).
 */
export default function SearchIndex({
    filters, results, total, durationBudgets, groupSizeRanges, phases, socialForms, workshopSeries, methodTypes, locationOptions, preferredView,
}) {
    const [form, setForm] = useState({
        q: filters.query || '',
        phaseIds: filters.phaseIds || [],
        socialFormIds: filters.socialFormIds || [],
        workshopSeriesIds: filters.workshopSeriesIds || [],
        methodTypeIds: filters.methodTypeIds || [],
        locations: filters.locations || [],
        durationBudgets: filters.durationBudgets || [],
        // Spanne wird über ihre Untergrenze referenziert (je Spanne
        // eindeutig, siehe groupSizeRanges) - die zugehörige Obergrenze
        // wird beim Absenden aus groupSizeRanges nachgeschlagen.
        groupSizeMin: filters.groupSizeMin != null ? String(filters.groupSizeMin) : '',
        sort: filters.sort || '',
    });
    const [view, setView] = useState(preferredView);
    const [showFilters, setShowFilters] = useState(false);

    const hasActiveFilters = Boolean(
        form.q
        || form.phaseIds.length > 0
        || form.socialFormIds.length > 0
        || form.workshopSeriesIds.length > 0
        || form.methodTypeIds.length > 0
        || form.locations.length > 0
        || form.durationBudgets.length > 0
        || form.groupSizeMin,
    );

    // Die Spanne selbst (Unter-/Obergrenze) wird nur über ihre
    // Untergrenze im Formularstatus gehalten (einzelner Select-Wert) und
    // hier anhand von groupSizeRanges nachgeschlagen - max ist bei der
    // letzten, nach oben offenen Spanne null ("ab X Personen").
    const selectedGroupSizeRange = groupSizeRanges.find((range) => String(range.min) === form.groupSizeMin);

    function apply(event) {
        event?.preventDefault();

        router.get('/suche', {
            q: form.q || undefined,
            phase_ids: form.phaseIds,
            social_form_ids: form.socialFormIds,
            workshop_series_ids: form.workshopSeriesIds,
            method_type_ids: form.methodTypeIds,
            locations: form.locations,
            duration_budgets: form.durationBudgets,
            group_size_min: selectedGroupSizeRange?.min,
            group_size_max: selectedGroupSizeRange?.max ?? undefined,
            sort: form.sort || undefined,
        }, { preserveState: true, replace: true });
    }

    // Excel-/CSV-Export der aktuell angewendeten Filter (F-11, M09,
    // EXPORT_CONTRACT.md Abschnitt 1) - bewusst ein normaler <a href>-Link
    // statt router.get(), da ein Dateidownload vom Browser selbst
    // behandelt werden muss (kein Inertia-Seitenwechsel).
    function exportUrl(format) {
        const params = new URLSearchParams();
        params.set('format', format);
        if (form.q) params.set('q', form.q);
        form.phaseIds.forEach((id) => params.append('phase_ids[]', id));
        form.socialFormIds.forEach((id) => params.append('social_form_ids[]', id));
        form.workshopSeriesIds.forEach((id) => params.append('workshop_series_ids[]', id));
        form.methodTypeIds.forEach((id) => params.append('method_type_ids[]', id));
        form.locations.forEach((location) => params.append('locations[]', location));
        form.durationBudgets.forEach((budget) => params.append('duration_budgets[]', budget));
        if (selectedGroupSizeRange) {
            params.set('group_size_min', selectedGroupSizeRange.min);
            if (selectedGroupSizeRange.max !== null) params.set('group_size_max', selectedGroupSizeRange.max);
        }
        if (form.sort) params.set('sort', form.sort);

        return `/export/methoden?${params.toString()}`;
    }

    // CTA im leeren Zustand (statt nur "keine Treffer"): setzt Suchbegriff
    // und alle Filter zurück und fragt die ungefilterte Liste neu ab -
    // naheliegendster nächster Schritt, wenn eine Suche/Filterkombination
    // ins Leere läuft.
    function resetFilters() {
        setForm({
            q: '', phaseIds: [], socialFormIds: [], workshopSeriesIds: [], methodTypeIds: [], locations: [],
            durationBudgets: [], groupSizeMin: '', sort: '',
        });
        router.get('/suche', {}, { preserveState: true, replace: true });
    }

    // Durchführungsort bleibt Mehrfachauswahl (unverändert whereIn auf
    // dem Server) - nur als Knopfreihe statt Dropdown dargestellt
    // (Rückmeldung 2026-12-25: "wie Zeit unten einfügen, da ja nur drei
    // zur Auswahl"), analog zum Zeitbudget-Muster direkt darunter.
    function toggleLocation(value) {
        setForm({
            ...form,
            locations: form.locations.includes(value)
                ? form.locations.filter((item) => item !== value)
                : [...form.locations, value],
        });
    }

    // Zeitbudget erlaubt jetzt ebenfalls Mehrfachauswahl (Rückmeldung
    // 2026-12-25: "hier auch die Mehrfachauswahl ermöglichen, aber im
    // gleich Design wie jetzt" - gemeint ist dasselbe Knopfreihen-Muster
    // wie bei Durchführungsort), ODER-verknüpft auf dem Server.
    function toggleDurationBudget(budget) {
        setForm({
            ...form,
            durationBudgets: form.durationBudgets.includes(budget)
                ? form.durationBudgets.filter((item) => item !== budget)
                : [...form.durationBudgets, budget],
        });
    }

    // Lesbare Kurzfassung der aktiven Filter als Badges, wenn der
    // Filterbereich eingeklappt ist (Rückmeldung 2026-12-25) - beim
    // Aufklappen wieder ausgeblendet, da die Auswahl dann direkt an den
    // Feldern selbst sichtbar ist.
    const activeFilterBadges = [
        form.phaseIds.length > 0 && {
            key: 'phase',
            label: `Phase: ${phases.filter((phase) => form.phaseIds.includes(phase.id)).map((phase) => phase.name).join(', ')}`,
        },
        form.socialFormIds.length > 0 && {
            key: 'social-form',
            label: `Sozialform: ${socialForms.filter((socialForm) => form.socialFormIds.includes(socialForm.id)).map((socialForm) => socialForm.name).join(', ')}`,
        },
        form.workshopSeriesIds.length > 0 && {
            key: 'workshop-series',
            label: `Workshop-Reihe: ${workshopSeries.filter((series) => form.workshopSeriesIds.includes(series.id)).map((series) => series.name).join(', ')}`,
        },
        form.methodTypeIds.length > 0 && {
            key: 'method-type',
            label: `Methodentyp: ${methodTypes.filter((methodType) => form.methodTypeIds.includes(methodType.id)).map((methodType) => methodType.name).join(', ')}`,
        },
        form.locations.length > 0 && {
            key: 'location',
            label: `Durchführungsort: ${locationOptions.filter((option) => form.locations.includes(option.value)).map((option) => option.label).join(', ')}`,
        },
        form.durationBudgets.length > 0 && {
            key: 'duration',
            label: `Zeitbudget: ${form.durationBudgets.slice().sort((a, b) => a - b).map((budget) => `${budget} Min.`).join(', ')}`,
        },
        selectedGroupSizeRange && { key: 'group-size', label: `Gruppengröße: ${selectedGroupSizeRange.label}` },
    ].filter(Boolean);

    function switchView(nextView) {
        setView(nextView);
        router.put('/suche/ansicht', { view: nextView }, { preserveState: true, preserveScroll: true });
    }

    return (
        <PublicLayout>
            <Head title="Suche" />

            <h1 className="text-2xl font-semibold text-gray-900">Suche</h1>

            <form onSubmit={apply} className="mt-6">
                <SearchField
                    id="field-search-query"
                    label="Suchbegriff"
                    size="l"
                    buttonLabel="Anwenden"
                    value={form.q}
                    onChange={(event) => setForm({ ...form, q: event.target.value })}
                    placeholder="Suchbegriff (Titel, Material, Durchführung)"
                />

                <div className="mt-3 flex flex-wrap items-center gap-3">
                    <Button variant="text" size="s" onClick={() => setShowFilters(!showFilters)}>
                        <span className="inline-flex items-center gap-2">
                            <IconSlidersHorizontal width={16} height={16} />
                            {showFilters ? 'Filter ausblenden' : 'Erweiterte Suche / Filter'}
                        </span>
                    </Button>

                    {!showFilters && activeFilterBadges.length > 0 && (
                        <div className="flex flex-wrap gap-2">
                            {activeFilterBadges.map((badge) => (
                                <span key={badge.key} className="vdbs-badge">{badge.label}</span>
                            ))}
                        </div>
                    )}
                </div>

                {showFilters && (
                    <div className="vdbs-card mt-4">
                        <div className="vdbs-card__body">
                            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                <MultiSelect
                                    name="filter-phase"
                                    legend="Phase"
                                    options={phases.map((phase) => ({ value: phase.id, label: phase.name }))}
                                    selected={form.phaseIds}
                                    onChange={(phaseIds) => setForm({ ...form, phaseIds })}
                                />

                                <MultiSelect
                                    name="filter-social-form"
                                    legend="Sozialform"
                                    options={socialForms.map((socialForm) => ({ value: socialForm.id, label: socialForm.name }))}
                                    selected={form.socialFormIds}
                                    onChange={(socialFormIds) => setForm({ ...form, socialFormIds })}
                                />

                                <MultiSelect
                                    name="filter-workshop-series"
                                    legend="Workshop-Reihe"
                                    options={workshopSeries.map((series) => ({ value: series.id, label: series.name }))}
                                    selected={form.workshopSeriesIds}
                                    onChange={(workshopSeriesIds) => setForm({ ...form, workshopSeriesIds })}
                                />

                                <MultiSelect
                                    name="filter-method-type"
                                    legend="Methodentyp"
                                    options={methodTypes.map((methodType) => ({ value: methodType.id, label: methodType.name }))}
                                    selected={form.methodTypeIds}
                                    onChange={(methodTypeIds) => setForm({ ...form, methodTypeIds })}
                                />

                                <Select
                                    name="group_size_min"
                                    id="field-filter-group-size"
                                    label="Gruppengröße"
                                    placeholder="Bitte wählen"
                                    options={groupSizeRanges.map((range) => ({ value: String(range.min), label: range.label }))}
                                    value={form.groupSizeMin}
                                    onChange={(event) => setForm({ ...form, groupSizeMin: event.target.value })}
                                />
                            </div>

                            <div className="mt-6 border-t border-gray-200 pt-6">
                                <p className="vdbs-fieldset__legend">Durchführungsort</p>
                                <div className="vdbs-btn-group">
                                    {locationOptions.map((option) => (
                                        <Button
                                            key={option.value}
                                            variant={form.locations.includes(option.value) ? 'primary' : 'secondary'}
                                            size="s"
                                            onClick={() => toggleLocation(option.value)}
                                        >
                                            {option.label}
                                        </Button>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-6">
                                <p className="vdbs-fieldset__legend">Zeitbudget</p>
                                <div className="vdbs-btn-group">
                                    {durationBudgets.map((budget) => (
                                        <Button
                                            key={budget}
                                            variant={form.durationBudgets.includes(budget) ? 'primary' : 'secondary'}
                                            size="s"
                                            onClick={() => toggleDurationBudget(budget)}
                                        >
                                            {budget} Min.
                                        </Button>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-6 flex justify-end border-t border-gray-200 pt-6">
                                <Button type="submit" variant="primary" size="s">Anwenden</Button>
                            </div>
                        </div>
                    </div>
                )}
            </form>

            <div className="mt-6 flex items-center justify-between">
                <p className="text-sm text-gray-600">{total} {total === 1 ? 'Treffer' : 'Treffer'}</p>
                <div className="flex items-end gap-4">
                    <div className="vdbs-btn-group">
                        <a className="vdbs-btn vdbs-btn--tertiary vdbs-btn--form-outline vdbs-btn--size-s" href={exportUrl('xlsx')}>
                            <span className="vdbs-btn__label">Als Excel exportieren</span>
                        </a>
                        <a className="vdbs-btn vdbs-btn--tertiary vdbs-btn--form-outline vdbs-btn--size-s" href={exportUrl('csv')}>
                            <span className="vdbs-btn__label">Als CSV exportieren</span>
                        </a>
                    </div>
                    <Select
                        name="sort"
                        id="field-sort"
                        label="Sortierung"
                        labelHidden
                        size="s"
                        className="mb-0"
                        options={[
                            { value: '', label: 'Relevanz' },
                            { value: 'title', label: 'Titel' },
                            { value: 'aktualitaet', label: 'Aktualität' },
                        ]}
                        value={form.sort}
                        onChange={(event) => setForm({ ...form, sort: event.target.value })}
                        onBlur={apply}
                    />
                    <div className="vdbs-btn-group">
                        <Button
                            variant={view === 'table' ? 'primary' : 'secondary'}
                            size="s"
                            aria-pressed={view === 'table'}
                            onClick={() => switchView('table')}
                        >
                            Tabelle
                        </Button>
                        <Button
                            variant={view === 'cards' ? 'primary' : 'secondary'}
                            size="s"
                            aria-pressed={view === 'cards'}
                            onClick={() => switchView('cards')}
                        >
                            Karten
                        </Button>
                    </div>
                </div>
            </div>

            {results.length === 0 ? (
                <EmptyState
                    className="mt-8"
                    message={
                        hasActiveFilters
                            ? 'Keine Treffer für diese Suche/Filter.'
                            : 'Es sind noch keine veröffentlichten Methoden vorhanden.'
                    }
                    ctaLabel={hasActiveFilters ? 'Filter zurücksetzen' : undefined}
                    onCtaClick={hasActiveFilters ? resetFilters : undefined}
                />
            ) : view === 'cards' ? (
                <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {results.map((result) => (
                        <Teaser
                            key={result.methodId}
                            href={`/methoden/${result.methodId}`}
                            title={result.title || '(ohne Titel)'}
                            meta={`${durationLabel(result)} · ${groupSizeLabel(result)}`}
                            text={result.durchfuehrungExcerpt}
                            category={result.phase}
                        >
                            {result.timeWarning && (
                                <p className="text-xs font-medium text-warning-text">
                                    Höchstdauer passt zu keinem der gewählten Zeitbudgets.
                                </p>
                            )}
                        </Teaser>
                    ))}
                </div>
            ) : (
                <div className="vdbs-table-wrap mt-6">
                    <table className="vdbs-table vdbs-table--zebra">
                        <thead>
                            <tr>
                                <th>Titel</th>
                                <th>Phase</th>
                                <th>Dauer</th>
                                <th>Gruppengröße</th>
                            </tr>
                        </thead>
                        <tbody>
                            {results.map((result) => (
                                <tr key={result.methodId} className="vdbs-table__row--link">
                                    <td>
                                        <Link href={`/methoden/${result.methodId}`} className="vdbs-table__row-link">
                                            {result.title || '(ohne Titel)'}
                                        </Link>
                                    </td>
                                    <td>{result.phase}</td>
                                    <td>
                                        {durationLabel(result)}
                                        {result.timeWarning && (
                                            <span className="ml-2 text-xs font-medium text-warning-text">über Zeitbudget</span>
                                        )}
                                    </td>
                                    <td>{groupSizeLabel(result)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </PublicLayout>
    );
}
