import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-05 Entwuerfe (M03): "Entwuerfe sind ausschliesslich fuer ihre
 * erstellende Person ... und Administration sichtbar" (PROJECT_SPEC.md
 * Abschnitt 5) - der Controller filtert das bereits serverseitig; `ownDraft`
 * kennzeichnet hier nur zusaetzlich fremde Entwuerfe fuer Administration.
 * Seit M04 zusaetzlich ein "Verwerfen"-Schnellaktion direkt aus der Liste
 * (ROADMAP.md M04: "Entwurfslisten, Schnellaktionen"), ohne den
 * Bearbeiten-Umweg ueber die Editor-Seite.
 *
 * Seit 2026-12-26 zusaetzlich eine Mehrfachauswahl fuer die
 * Massenverwaltung ("Ausgewählte verwerfen") analog zur bereits
 * bestehenden Mehrfachauswahl auf Methods/Index.jsx - keine
 * Berechtigungsunterscheidung je Auswahl noetig, da diese Seite
 * ohnehin schon serverseitig nur Entwuerfe zeigt, die die anfragende
 * Person bereits verwerfen darf (eigene, oder bei entsprechender Rolle
 * alle).
 */
export default function MethodsDrafts({ drafts }) {
    const [selected, setSelected] = useState([]);

    function discard(draft) {
        if (! window.confirm(`Entwurf "${draft.title}" verwerfen? Das kann nicht rueckgaengig gemacht werden.`)) {
            return;
        }

        router.delete(`/methoden/${draft.methodId}/entwurf`);
    }

    function toggleSelected(methodId) {
        setSelected((current) => (
            current.includes(methodId) ? current.filter((id) => id !== methodId) : [...current, methodId]
        ));
    }

    const allSelected = drafts.length > 0 && selected.length === drafts.length;
    const someSelected = selected.length > 0 && ! allSelected;

    function toggleAll() {
        setSelected(allSelected ? [] : drafts.map((draft) => draft.methodId));
    }

    function bulkPublish() {
        if (selected.length === 0) {
            return;
        }

        router.post('/methoden/massenaktionen/veroeffentlichen', { ids: selected }, {
            preserveScroll: true,
            onSuccess: () => setSelected([]),
        });
    }

    function bulkDiscard() {
        if (selected.length === 0) {
            return;
        }

        if (! window.confirm(`${selected.length} ausgewählte(n) Entwurf/Entwürfe verwerfen? Das kann nicht rückgängig gemacht werden.`)) {
            return;
        }

        router.delete('/methoden/massenaktionen/entwuerfe', {
            data: { ids: selected },
            preserveScroll: true,
            onSuccess: () => setSelected([]),
        });
    }

    return (
        <PublicLayout>
            <Head title="Entwuerfe" />
            <AdminTabs />
            <h1 className="inline-block"><Highlight>Entwuerfe</Highlight></h1>

            {drafts.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Keine Entwuerfe.</p>
            ) : (
                <>
                    <div className="mt-6 flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={allSelected}
                                    ref={(el) => { if (el) el.indeterminate = someSelected; }}
                                    onChange={toggleAll}
                                    className="h-4 w-4 rounded border-gray-300"
                                />
                                Alle auswählen
                            </label>
                            <p className="text-sm text-gray-600">
                                {selected.length > 0 ? `${selected.length} ausgewählt` : 'Entwürfe für Massenverwaltung auswählen'}
                            </p>
                        </div>
                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                disabled={selected.length === 0}
                                onClick={bulkPublish}
                                className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Ausgewählte veröffentlichen
                            </button>
                            <button
                                type="button"
                                disabled={selected.length === 0}
                                onClick={bulkDiscard}
                                className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                Ausgewählte verwerfen
                            </button>
                        </div>
                    </div>
                    <ul className="mt-3 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                        {drafts.map((draft) => (
                            <li key={draft.methodId} className="flex items-center justify-between gap-3 px-4 py-3">
                                <div className="flex items-center gap-3">
                                    <input
                                        type="checkbox"
                                        aria-label={`Entwurf "${draft.title}" auswählen`}
                                        checked={selected.includes(draft.methodId)}
                                        onChange={() => toggleSelected(draft.methodId)}
                                        className="h-4 w-4 rounded border-gray-300"
                                    />
                                    <div>
                                        <Link href={`/methoden/${draft.methodId}/bearbeiten`} className="font-medium text-gray-900 hover:underline">
                                            {draft.title}
                                        </Link>
                                        {!draft.ownDraft && <span className="ml-3 text-xs text-gray-500">fremder Entwurf</span>}
                                    </div>
                                </div>
                                <button type="button" onClick={() => discard(draft)} className="shrink-0 text-sm text-gray-500 hover:text-error">
                                    Verwerfen
                                </button>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </PublicLayout>
    );
}
