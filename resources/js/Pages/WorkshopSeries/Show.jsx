import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Highlight from '@/Components/Highlight';
import Input from '@/Components/Forms/Input';
import Select from '@/Components/Forms/Select';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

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
                    <h1 className="inline-block"><Highlight>{series.name}</Highlight></h1>
                    {series.description && <p className="mt-1 text-sm text-gray-600">{series.description}</p>}
                </div>
                {canManage && <ManageSeriesActions series={series} />}
            </div>

            {status && (
                <Alert variant="success" className="mt-4">
                    {status}
                </Alert>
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
                                                <Button
                                                    variant="danger-text"
                                                    size="s"
                                                    onClick={() => router.delete(`/workshop-reihen/${series.id}/methoden/${method.id}`, { preserveScroll: true })}
                                                >
                                                    Entfernen
                                                </Button>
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
        <div className="vdbs-btn-group shrink-0">
            <Button variant="secondary" size="s" onClick={rename}>
                Umbenennen
            </Button>
            <Button variant="secondary" size="s" onClick={remove}>
                Löschen
            </Button>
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
                <form onSubmit={submit} className="mt-3 flex items-end gap-2">
                    <Select
                        name="method_id"
                        id="field-candidate-method"
                        label="Methode"
                        labelHidden
                        className="mb-0 flex-1"
                        placeholder="Methode wählen…"
                        options={candidateMethods.map((method) => ({ value: method.id, label: method.title }))}
                        value={methodId}
                        onChange={(event) => setMethodId(event.target.value)}
                    />
                    <Button type="submit" variant="primary">
                        Zuordnen
                    </Button>
                </form>
            )}
            {errors?.method_id && (
                <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.method_id}</p>
            )}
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
                            <Button variant="danger-text" size="s" onClick={() => remove(qualification)}>
                                Entfernen
                            </Button>
                        </li>
                    ))}
                </ul>
            )}

            <form onSubmit={submit} className="mt-3 space-y-2">
                <Input
                    name="qualification_id"
                    id="field-qualification-id"
                    label="Qualifikations-ID"
                    labelHidden
                    value={qualificationId}
                    onChange={(event) => setQualificationId(event.target.value)}
                    placeholder="Qualifikations-ID"
                />
                <Input
                    name="label"
                    id="field-qualification-label"
                    label="Bezeichnung"
                    labelHidden
                    optional
                    value={label}
                    onChange={(event) => setLabel(event.target.value)}
                    placeholder="Bezeichnung (optional, zur Anzeige)"
                />
                <Button type="submit" variant="primary">
                    Zuordnen
                </Button>
            </form>
            {errors?.qualification_id && (
                <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.qualification_id}</p>
            )}
        </div>
    );
}
