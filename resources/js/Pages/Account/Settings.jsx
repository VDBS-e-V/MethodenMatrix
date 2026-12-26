import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Highlight from '@/Components/Highlight';
import Checkbox from '@/Components/Forms/Checkbox';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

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

            <h1 className="inline-block"><Highlight>Nutzereinstellungen</Highlight></h1>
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
            {errors?.[errorKey] && (
                <p className="vdbs-field__message vdbs-field__message--error mb-2">{errors[errorKey]}</p>
            )}
            <ul className="divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {order.map((item, index) => (
                    <li key={item.id} className="flex items-center justify-between gap-3 px-4 py-2">
                        <Checkbox
                            id={`${errorKey}-${item.id}`}
                            label={item.name}
                            checked={item.visible}
                            onChange={() => toggle(item.id)}
                        />
                        <div className="flex items-center gap-1">
                            <Button variant="tertiary" size="s" onClick={() => moveUp(index)} disabled={index === 0}>
                                ↑
                            </Button>
                            <Button variant="tertiary" size="s" onClick={() => moveDown(index)} disabled={index === order.length - 1}>
                                ↓
                            </Button>
                        </div>
                    </li>
                ))}
            </ul>
            <div className="vdbs-btn-group mt-3">
                <Button variant="primary" onClick={save}>
                    Speichern
                </Button>
                <Button variant="secondary" onClick={reset}>
                    Zurücksetzen
                </Button>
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
                <Alert variant="success" className="mt-4">
                    {status}
                </Alert>
            )}
            {errors?.orderedIds && <p className="vdbs-field__message vdbs-field__message--error mt-2">{errors.orderedIds}</p>}

            <ul className="mt-6 max-w-md divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {phases.map((phase, index) => (
                    <li key={phase.id} className="flex items-center justify-between gap-3 px-4 py-3">
                        <span className="font-medium text-gray-900">{phase.name}</span>
                        <div className="flex items-center gap-1">
                            <Button
                                variant="tertiary"
                                size="s"
                                aria-label="Nach oben"
                                title="Nach oben"
                                onClick={() => moveUp(index)}
                                disabled={index === 0}
                            >
                                ↑
                            </Button>
                            <Button
                                variant="tertiary"
                                size="s"
                                aria-label="Nach unten"
                                title="Nach unten"
                                onClick={() => moveDown(index)}
                                disabled={index === phases.length - 1}
                            >
                                ↓
                            </Button>
                        </div>
                    </li>
                ))}
            </ul>

            <div className="vdbs-btn-group mt-4">
                <Button variant="primary" onClick={save}>
                    Speichern
                </Button>
                <Button variant="secondary" onClick={reset}>
                    Zurücksetzen
                </Button>
            </div>
        </>
    );
}
