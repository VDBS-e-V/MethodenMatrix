import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-09 persönliche Phasenreihenfolge (M04, PROJECT_SPEC.md Abschnitt 10,
 * Testfall M04-A06). Jede authentifizierte Person erreicht diese Seite
 * (PhasePreferenceController, keine Verwaltungsrolle erforderlich).
 *
 * `phases` kommt vom Server bereits in der für diese Person aufgelösten
 * Reihenfolge (PhasePreferenceService::resolveOrder()) – persönliche
 * Einstellung, falls vorhanden, sonst zentraler Standard mit neu
 * hinzugefügten Phasen am Ende.
 */
export default function PhasePreferences({ phases: initialPhases }) {
    const { status, errors } = usePage().props;
    const [phases, setPhases] = useState(initialPhases);

    // Nach einem Server-Roundtrip (Speichern/Zurücksetzen) die ggf. neu
    // aufgelöste Reihenfolge übernehmen.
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
        <PublicLayout>
            <Head title="Meine Phasenreihenfolge" />

            <h1 className="text-2xl font-semibold text-gray-900">Meine Phasenreihenfolge</h1>
            <p className="mt-1 text-sm text-gray-600">
                Legt fest, in welcher Reihenfolge Phasen bei Ihnen angezeigt werden (z. B. in
                Workshop-Reihen und der Suche). Betrifft nur Ihre eigene Ansicht; der zentrale
                Standard bleibt für alle anderen unverändert.
            </p>

            {status && (
                <div className="mt-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {status}
                </div>
            )}
            {errors?.orderedIds && <p className="mt-2 text-sm text-red-600">{errors.orderedIds}</p>}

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
        </PublicLayout>
    );
}

function swap(list, i, j) {
    const copy = [...list];
    [copy[i], copy[j]] = [copy[j], copy[i]];

    return copy;
}
