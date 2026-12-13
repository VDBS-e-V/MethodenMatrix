import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-09 Workshop-Reihen-Detailseite (M04, PROJECT_SPEC.md Abschnitt 10):
 * "Detailseite gruppiert Methoden nach ihrer Phase, leere Phasen
 * ausblenden." `methodsByPhase` kommt vom Server bereits so vorbereitet
 * (nur nicht-leere Phasen, in zentraler Phasenreihenfolge).
 */
export default function WorkshopSeriesShow({ series, methodsByPhase, candidateMethods, canManage }) {
    const { status, errors } = usePage().props;

    return (
        <PublicLayout>
            <Head title={series.name} />

            <div className="flex items-start justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold text-gray-900">{series.name}</h1>
                    {series.description && <p className="mt-1 text-sm text-gray-600">{series.description}</p>}
                </div>
                {canManage && <ManageSeriesActions series={series} />}
            </div>

            {status && (
                <div className="mt-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {status}
                </div>
            )}

            <div className="mt-8">
                <h2 className="text-lg font-semibold text-gray-900">Methoden nach Phase</h2>

                {methodsByPhase.length === 0 ? (
                    <p className="mt-2 text-sm text-gray-500">Noch keine Methoden zugeordnet.</p>
                ) : (
                    <div className="mt-4 space-y-6">
                        {methodsByPhase.map((group) => (
                            <div key={group.phaseName}>
                                <h3 className="text-sm font-semibold uppercase tracking-wide text-gray-500">
                                    {group.phaseName}
                                </h3>
                                <ul className="mt-2 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                                    {group.methods.map((method) => (
                                        <li key={method.id} className="flex items-center justify-between gap-3 px-4 py-3">
                                            <Link
                                                href={`/methoden/${method.id}`}
                                                className="font-medium text-gray-900 hover:underline"
                                            >
                                                {method.title || '(ohne Titel)'}
                                            </Link>
                                            {canManage && (
                                                <button
                                                    type="button"
                                                    onClick={() => router.delete(`/workshop-reihen/${series.id}/methoden/${method.id}`, { preserveScroll: true })}
                                                    className="text-sm text-gray-500 hover:text-red-600"
                                                >
                                                    Entfernen
                                                </button>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                )}
            </div>

            {canManage && (
                <>
                    <AddMethodForm seriesId={series.id} candidateMethods={candidateMethods} errors={errors} />
                    <QualificationsSection series={series} errors={errors} />
                </>
            )}
        </PublicLayout>
    );
}

function ManageSeriesActions({ series }) {
    function rename() {
        const name = window.prompt('Neuer Name der Workshop-Reihe:', series.name);

        if (name === null || name.trim() === '' || name === series.name) {
            return;
        }

        router.patch(`/workshop-reihen/${series.id}`, { name, description: series.description }, { preserveScroll: true });
    }

    function remove() {
        if (! window.confirm(`Workshop-Reihe "${series.name}" wirklich löschen? Methoden bleiben erhalten, nur die Zuordnung wird entfernt.`)) {
            return;
        }

        router.delete(`/workshop-reihen/${series.id}`);
    }

    return (
        <div className="flex shrink-0 gap-2">
            <button
                type="button"
                onClick={rename}
                className="rounded bg-gray-200 px-3 py-1.5 text-sm font-medium text-gray-800 hover:bg-gray-300"
            >
                Umbenennen
            </button>
            <button
                type="button"
                onClick={remove}
                className="rounded bg-gray-200 px-3 py-1.5 text-sm font-medium text-gray-800 hover:bg-gray-300"
            >
                Löschen
            </button>
        </div>
    );
}

function AddMethodForm({ seriesId, candidateMethods, errors }) {
    const [methodId, setMethodId] = useState('');

    function submit(event) {
        event.preventDefault();

        if (methodId === '') {
            return;
        }

        router.post(`/workshop-reihen/${seriesId}/methoden`, { method_id: methodId }, {
            preserveScroll: true,
            onSuccess: () => setMethodId(''),
        });
    }

    return (
        <div className="mt-8 max-w-lg rounded border border-gray-200 bg-white p-4">
            <h2 className="font-semibold text-gray-900">Methode zuordnen</h2>
            {candidateMethods.length === 0 ? (
                <p className="mt-2 text-sm text-gray-500">
                    Keine weiteren veröffentlichten Methoden verfügbar.
                </p>
            ) : (
                <form onSubmit={submit} className="mt-3 flex gap-2">
                    <select
                        value={methodId}
                        onChange={(event) => setMethodId(event.target.value)}
                        className="flex-1 rounded border border-gray-300 px-3 py-2 text-sm"
                    >
                        <option value="">Methode wählen…</option>
                        {candidateMethods.map((method) => (
                            <option key={method.id} value={method.id}>
                                {method.title}
                            </option>
                        ))}
                    </select>
                    <button
                        type="submit"
                        className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                    >
                        Zuordnen
                    </button>
                </form>
            )}
            {errors?.method_id && <p className="mt-1 text-sm text-red-600">{errors.method_id}</p>}
        </div>
    );
}

function QualificationsSection({ series, errors }) {
    const [qualificationId, setQualificationId] = useState('');
    const [label, setLabel] = useState('');

    function submit(event) {
        event.preventDefault();

        if (qualificationId.trim() === '') {
            return;
        }

        router.post(`/workshop-reihen/${series.id}/qualifikationen`, {
            qualification_id: qualificationId,
            label,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                setQualificationId('');
                setLabel('');
            },
        });
    }

    function remove(qualification) {
        router.delete(`/workshop-reihen/${series.id}/qualifikationen/${qualification.id}`, { preserveScroll: true });
    }

    return (
        <div className="mt-8 max-w-lg rounded border border-gray-200 bg-white p-4">
            <h2 className="font-semibold text-gray-900">Qualifikationen (manuelles Mapping)</h2>
            <p className="mt-1 text-sm text-gray-500">
                Rein informativ, keine Zugriffsbeschränkung. Portal-Qualifikations-ID bitte im
                Vereinsportal nachschlagen.
            </p>

            {series.qualifications.length > 0 && (
                <ul className="mt-3 divide-y divide-gray-200 rounded border border-gray-200">
                    {series.qualifications.map((qualification) => (
                        <li key={qualification.id} className="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                            <span>
                                {qualification.label || qualification.qualificationId}
                                {qualification.label && (
                                    <span className="ml-2 text-xs text-gray-500">{qualification.qualificationId}</span>
                                )}
                            </span>
                            <button type="button" onClick={() => remove(qualification)} className="text-gray-500 hover:text-red-600">
                                Entfernen
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <form onSubmit={submit} className="mt-3 space-y-2">
                <input
                    type="text"
                    value={qualificationId}
                    onChange={(event) => setQualificationId(event.target.value)}
                    placeholder="Qualifikations-ID"
                    className="w-full rounded border border-gray-300 px-3 py-2 text-sm"
                />
                <input
                    type="text"
                    value={label}
                    onChange={(event) => setLabel(event.target.value)}
                    placeholder="Bezeichnung (optional, zur Anzeige)"
                    className="w-full rounded border border-gray-300 px-3 py-2 text-sm"
                />
                <button
                    type="submit"
                    className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                >
                    Zuordnen
                </button>
            </form>
            {errors?.qualification_id && <p className="mt-1 text-sm text-red-600">{errors.qualification_id}</p>}
        </div>
    );
}
