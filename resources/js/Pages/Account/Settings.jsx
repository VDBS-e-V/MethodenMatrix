import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

function swap(list, i, j) {
    const copy = [...list];
    [copy[i], copy[j]] = [copy[j], copy[i]];

    return copy;
}

/**
 * Nutzereinstellungen: buendelt die persoenlichen Anzeige-Praeferenzen
 * auf einer Seite, statt sie ueber die Anwendung zu verstreuen - vormals
 * ein eigener Navigationspunkt "Meine Phasenreihenfolge" (M04) und ein
 * inline im Dashboard eingebetteter "Startseite anpassen"-Umschalter
 * (M05). Erreichbar fuer jede authentifizierte Person ueber das
 * Konto-Menue (siehe Navigation.jsx); keine Verwaltungsrolle
 * erforderlich (UserSettingsController). Die beiden Abschnitte
 * entsprechen inhaltlich unveraendert den bisherigen Seiten/Bereichen,
 * nur deren Fundstelle hat sich geaendert (siehe docs/DECISIONS.md).
 */
export default function AccountSettings({
    phaseOrder: initialPhaseOrder,
    homepagePhases,
    homepageAllPhases,
    homepageWorkshopSeries,
    homepageAllWorkshopSeries,
}) {
    return (
        <PublicLayout>
            <Head title="Nutzereinstellungen" />

            <h1 className="text-2xl font-semibold text-gray-900">Nutzereinstellungen</h1>
            <p className="mt-1 text-sm text-gray-600">
                Persönliche Anpassungen Ihrer eigenen Ansicht. Betrifft nie andere Personen und
                nie den zentralen Standard.
            </p>

            <section className="mt-10">
                <h2 className="text-lg font-semibold text-gray-900">Startseite anpassen</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Welche Workshop-Reihen und Phasen auf Ihrer Startseite erscheinen und in
                    welcher Reihenfolge.
                </p>

                <h3 className="mt-6 text-sm font-semibold text-gray-900">Workshop-Reihen</h3>
                <CustomizeList
                    allItems={homepageAllWorkshopSeries}
                    visibleItems={homepageWorkshopSeries}
                    saveUrl="/start/reihen"
                    resetUrl="/start/reihen"
                    errorKey="workshopSeries"
                />

                <h3 className="mt-8 text-sm font-semibold text-gray-900">Phasen</h3>
                <CustomizeList
                    allItems={homepageAllPhases}
                    visibleItems={homepagePhases}
                    saveUrl="/start/phasen"
                    resetUrl="/start/phasen"
                    errorKey="phases"
                />
            </section>

            <section className="mt-12">
                <h2 className="text-lg font-semibold text-gray-900">Reihenfolge der Phasen</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Legt fest, in welcher Reihenfolge Phasen bei Ihnen angezeigt werden (z. B. in
                    Workshop-Reihen und der Suche). Betrifft nur Ihre eigene Ansicht; der zentrale
                    Standard bleibt für alle anderen unverändert.
                </p>

                <PhaseOrder initialPhases={initialPhaseOrder} />
            </section>
        </PublicLayout>
    );
}

/**
 * Ein-/Ausblenden und Sortieren (ehemals Dashboard.jsx): zeigt **alle**
 * Einträge (`allItems`), nicht nur die aktuell sichtbaren - sonst könnte
 * eine ausgeblendete Reihe/Phase nie wieder eingeblendet werden.
 * Checkbox = sichtbar; "Speichern" sendet nur die sichtbare Teilmenge in
 * ihrer Reihenfolge (siehe HomepagePreferenceService).
 */
function CustomizeList({ allItems, visibleItems, saveUrl, resetUrl, errorKey }) {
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
            {errors?.[errorKey] && <p className="mb-2 text-sm text-error">{errors[errorKey]}</p>}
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

/**
 * Persönliche Phasenreihenfolge (ehemals ReferenceData/PhasePreferences.jsx,
 * unverändert übernommen). `phases` kommt vom Server bereits in der für
 * diese Person aufgelösten Reihenfolge (PhasePreferenceService::resolveOrder()).
 */
function PhaseOrder({ initialPhases }) {
    const { status, errors } = usePage().props;
    const [phases, setPhases] = useState(initialPhases);

    useEffect(() => setPhases(initialPhases), [initialPhases]);

    function moveUp(index) {
        if (index === 0) {
            return;
        }

        setPhases(swap(phases, index, index - 1));
    }

    function moveDown(index) {
        if (index === phases.length - 1) {
            return;
        }

        setPhases(swap(phases, index, index + 1));
    }

    function save() {
        router.put('/meine-phasenreihenfolge', {
            orderedIds: phases.map((phase) => phase.id),
        }, { preserveScroll: true });
    }

    function reset() {
        if (! window.confirm('Eigene Reihenfolge wirklich verwerfen und zum zentralen Standard zurückkehren?')) {
            return;
        }

        router.delete('/meine-phasenreihenfolge', { preserveScroll: true });
    }

    return (
        <>
            {status && (
                <div className="mt-4 rounded border border-success bg-success-soft px-4 py-3 text-sm text-success">
                    {status}
                </div>
            )}
            {errors?.orderedIds && <p className="mt-2 text-sm text-error">{errors.orderedIds}</p>}

            <ul className="mt-6 max-w-md divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {phases.map((phase, index) => (
                    <li key={phase.id} className="flex items-center justify-between gap-3 px-4 py-3">
                        <span className="font-medium text-gray-900">{phase.name}</span>
                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                aria-label="Nach oben"
                                title="Nach oben"
                                onClick={() => moveUp(index)}
                                disabled={index === 0}
                                className="rounded px-2 py-1 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-30"
                            >
                                ↑
                            </button>
                            <button
                                type="button"
                                aria-label="Nach unten"
                                title="Nach unten"
                                onClick={() => moveDown(index)}
                                disabled={index === phases.length - 1}
                                className="rounded px-2 py-1 text-sm text-gray-700 hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-30"
                            >
                                ↓
                            </button>
                        </div>
                    </li>
                ))}
            </ul>

            <div className="mt-4 flex gap-3">
                <button
                    type="button"
                    onClick={save}
                    className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                >
                    Speichern
                </button>
                <button
                    type="button"
                    onClick={reset}
                    className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Zurücksetzen
                </button>
            </div>
        </>
    );
}
