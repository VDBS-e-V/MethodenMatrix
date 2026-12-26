import { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';
import Input from '@/Components/Forms/Input';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

/**
 * F-09 zentrale Verwaltung von Phasen und Sozialformen (M04,
 * PROJECT_SPEC.md Abschnitt 10). Nur für Verwaltungsrollen erreichbar
 * (ReferenceDataController::ensureManager()); diese Seite selbst prüft
 * keine Rollen noch einmal (Navigation verlinkt sie ohnehin nur für
 * Verwaltungsrollen, siehe Navigation.jsx), ein direkter Aufruf ohne
 * Berechtigung scheitert serverseitig mit 403.
 *
 * Umsortieren bewusst über Auf/Ab-Schaltflächen statt Drag-and-Drop: kein
 * zusätzliches npm-Paket nötig, vollständig per Tastatur bedienbar
 * (siehe docs/DECISIONS.md).
 */
export default function ReferenceDataIndex({ phases, socialForms, methodTypes }) {
    const { status, errors } = usePage().props;

    return (
        <PublicLayout>
            <Head title="Referenzdaten verwalten" />
            <AdminTabs />

            <h1 className="inline-block"><Highlight>Referenzdaten verwalten</Highlight></h1>
            <p className="mt-1 text-sm text-gray-600">
                Phasen, Sozialformen und Methodentypen sind globale Listen, die bei allen Methoden zur
                Auswahl stehen.
            </p>

            {status && (
                <Alert variant="success" className="mt-4">
                    {status}
                </Alert>
            )}

            <div className="mt-8 grid gap-8 md:grid-cols-2">
                <PhasesSection phases={phases} errors={errors} />
                <SocialFormsSection socialForms={socialForms} errors={errors} />
                <MethodTypesSection methodTypes={methodTypes} errors={errors} />
            </div>
        </PublicLayout>
    );
}

function PhasesSection({ phases, errors }) {
    const [newName, setNewName] = useState('');

    function moveUp(index) {
        if (index === 0) {
            return;
        }

        reorder(swap(phases, index, index - 1));
    }

    function moveDown(index) {
        if (index === phases.length - 1) {
            return;
        }

        reorder(swap(phases, index, index + 1));
    }

    function reorder(orderedPhases) {
        router.patch('/referenzdaten/phasen/reihenfolge', {
            orderedIds: orderedPhases.map((phase) => phase.id),
        }, { preserveScroll: true });
    }

    function rename(phase) {
        const name = window.prompt('Neuer Name der Phase:', phase.name);

        if (name === null || name.trim() === '' || name === phase.name) {
            return;
        }

        router.patch(`/referenzdaten/phasen/${phase.id}`, { name }, { preserveScroll: true });
    }

    function remove(phase) {
        if (! window.confirm(`Phase "${phase.name}" wirklich löschen?`)) {
            return;
        }

        router.delete(`/referenzdaten/phasen/${phase.id}`, { preserveScroll: true });
    }

    function addPhase(event) {
        event.preventDefault();

        if (newName.trim() === '') {
            return;
        }

        router.post('/referenzdaten/phasen', { name: newName }, {
            preserveScroll: true,
            onSuccess: () => setNewName(''),
        });
    }

    return (
        <section>
            <h2 className="text-lg font-semibold text-gray-900">Phasen</h2>
            <p className="mt-1 text-sm text-gray-500">
                Zentrale Standardreihenfolge. Jede Person kann sich davon unabhängig eine eigene
                Anzeigereihenfolge einstellen (siehe „Meine Phasenreihenfolge“).
            </p>

            {(errors?.orderedIds || errors?.phase) && (
                <p className="vdbs-field__message vdbs-field__message--error mt-2">{errors.orderedIds || errors.phase}</p>
            )}

            <ul className="mt-4 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {phases.map((phase, index) => (
                    <li key={phase.id} className="flex items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p className="font-medium text-gray-900">{phase.name}</p>
                            <p className="text-xs text-gray-500">
                                {phase.methodsCount} {phase.methodsCount === 1 ? 'Methodenstand' : 'Methodenstände'}
                            </p>
                        </div>
                        <div className="flex items-center gap-1">
                            <IconButton label="Nach oben" onClick={() => moveUp(index)} disabled={index === 0}>
                                ↑
                            </IconButton>
                            <IconButton label="Nach unten" onClick={() => moveDown(index)} disabled={index === phases.length - 1}>
                                ↓
                            </IconButton>
                            <IconButton label="Umbenennen" onClick={() => rename(phase)}>
                                ✎
                            </IconButton>
                            <IconButton label="Löschen" onClick={() => remove(phase)} disabled={phase.methodsCount > 0}>
                                🗑
                            </IconButton>
                        </div>
                    </li>
                ))}
            </ul>

            <form onSubmit={addPhase} className="mt-4 flex items-end gap-2">
                <Input
                    name="phase_name"
                    id="field-new-phase"
                    label="Neue Phase"
                    labelHidden
                    className="mb-0 flex-1"
                    value={newName}
                    onChange={(event) => setNewName(event.target.value)}
                    placeholder="Neue Phase"
                />
                <Button type="submit" variant="primary">
                    Hinzufügen
                </Button>
            </form>
            {errors?.name && <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.name}</p>}
        </section>
    );
}

function SocialFormsSection({ socialForms, errors }) {
    const [newName, setNewName] = useState('');

    function rename(socialForm) {
        const name = window.prompt('Neuer Name der Sozialform:', socialForm.name);

        if (name === null || name.trim() === '' || name === socialForm.name) {
            return;
        }

        router.patch(`/referenzdaten/sozialformen/${socialForm.id}`, { name }, { preserveScroll: true });
    }

    function remove(socialForm) {
        if (! window.confirm(`Sozialform "${socialForm.name}" wirklich löschen?`)) {
            return;
        }

        router.delete(`/referenzdaten/sozialformen/${socialForm.id}`, { preserveScroll: true });
    }

    function addSocialForm(event) {
        event.preventDefault();

        if (newName.trim() === '') {
            return;
        }

        router.post('/referenzdaten/sozialformen', { name: newName }, {
            preserveScroll: true,
            onSuccess: () => setNewName(''),
        });
    }

    return (
        <section>
            <h2 className="text-lg font-semibold text-gray-900">Sozialformen</h2>
            <p className="mt-1 text-sm text-gray-500">Verwaltbare Liste, keine persönliche Reihenfolge.</p>

            {errors?.socialForm && (
                <p className="vdbs-field__message vdbs-field__message--error mt-2">{errors.socialForm}</p>
            )}

            <ul className="mt-4 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {socialForms.map((socialForm) => (
                    <li key={socialForm.id} className="flex items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p className="font-medium text-gray-900">{socialForm.name}</p>
                            <p className="text-xs text-gray-500">
                                {socialForm.methodsCount} {socialForm.methodsCount === 1 ? 'Methodenstand' : 'Methodenstände'}
                            </p>
                        </div>
                        <div className="flex items-center gap-1">
                            <IconButton label="Umbenennen" onClick={() => rename(socialForm)}>
                                ✎
                            </IconButton>
                            <IconButton label="Löschen" onClick={() => remove(socialForm)} disabled={socialForm.methodsCount > 0}>
                                🗑
                            </IconButton>
                        </div>
                    </li>
                ))}
            </ul>

            <form onSubmit={addSocialForm} className="mt-4 flex items-end gap-2">
                <Input
                    name="social_form_name"
                    id="field-new-social-form"
                    label="Neue Sozialform"
                    labelHidden
                    className="mb-0 flex-1"
                    value={newName}
                    onChange={(event) => setNewName(event.target.value)}
                    placeholder="Neue Sozialform"
                />
                <Button type="submit" variant="primary">
                    Hinzufügen
                </Button>
            </form>
            {errors?.name && <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.name}</p>}
        </section>
    );
}

function MethodTypesSection({ methodTypes, errors }) {
    const [newName, setNewName] = useState('');

    function rename(methodType) {
        const name = window.prompt('Neuer Name des Methodentyps:', methodType.name);

        if (name === null || name.trim() === '' || name === methodType.name) {
            return;
        }

        router.patch(`/referenzdaten/methodentypen/${methodType.id}`, { name }, { preserveScroll: true });
    }

    function remove(methodType) {
        if (! window.confirm(`Methodentyp "${methodType.name}" wirklich löschen?`)) {
            return;
        }

        router.delete(`/referenzdaten/methodentypen/${methodType.id}`, { preserveScroll: true });
    }

    function addMethodType(event) {
        event.preventDefault();

        if (newName.trim() === '') {
            return;
        }

        router.post('/referenzdaten/methodentypen', { name: newName }, {
            preserveScroll: true,
            onSuccess: () => setNewName(''),
        });
    }

    return (
        <section>
            <h2 className="text-lg font-semibold text-gray-900">Methodentypen</h2>
            <p className="mt-1 text-sm text-gray-500">
                Optionale Kategorisierung (z. B. Energizer, Kennenlernspiel, Reflexionsmethode) -
                verwaltbare Liste, keine persönliche Reihenfolge, kein Pflichtfeld.
            </p>

            {errors?.methodType && (
                <p className="vdbs-field__message vdbs-field__message--error mt-2">{errors.methodType}</p>
            )}

            <ul className="mt-4 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                {methodTypes.map((methodType) => (
                    <li key={methodType.id} className="flex items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <p className="font-medium text-gray-900">{methodType.name}</p>
                            <p className="text-xs text-gray-500">
                                {methodType.methodsCount} {methodType.methodsCount === 1 ? 'Methodenstand' : 'Methodenstände'}
                            </p>
                        </div>
                        <div className="flex items-center gap-1">
                            <IconButton label="Umbenennen" onClick={() => rename(methodType)}>
                                ✎
                            </IconButton>
                            <IconButton label="Löschen" onClick={() => remove(methodType)} disabled={methodType.methodsCount > 0}>
                                🗑
                            </IconButton>
                        </div>
                    </li>
                ))}
            </ul>

            <form onSubmit={addMethodType} className="mt-4 flex items-end gap-2">
                <Input
                    name="method_type_name"
                    id="field-new-method-type"
                    label="Neuer Methodentyp"
                    labelHidden
                    className="mb-0 flex-1"
                    value={newName}
                    onChange={(event) => setNewName(event.target.value)}
                    placeholder="Neuer Methodentyp"
                />
                <Button type="submit" variant="primary">
                    Hinzufügen
                </Button>
            </form>
            {errors?.name && <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.name}</p>}
        </section>
    );
}

function IconButton({ label, onClick, disabled = false, children }) {
    return (
        <Button variant="tertiary" size="s" aria-label={label} title={label} onClick={onClick} disabled={disabled}>
            {children}
        </Button>
    );
}

function swap(list, i, j) {
    const copy = [...list];
    [copy[i], copy[j]] = [copy[j], copy[i]];

    return copy;
}
