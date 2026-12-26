import { useEffect, useRef, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Highlight from '@/Components/Highlight';
import RichTextEditor from '@/Components/RichTextEditor';
import Field from '@/Components/Forms/Field';
import Input from '@/Components/Forms/Input';
import Textarea from '@/Components/Forms/Textarea';
import Select from '@/Components/Forms/Select';
import Checkbox from '@/Components/Forms/Checkbox';
import CheckboxGroup from '@/Components/Forms/CheckboxGroup';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

/**
 * F-03 Metadaten-Erweiterung (M10, docs/DECISIONS.md 2026-12-21):
 * Schlagwörter sind freie Mehrfachwerte ohne eigene Verwaltungsseite -
 * Eingabe über ein einfaches Textfeld + "Hinzufügen" (datalist-gestützte
 * Autovervollständigung aus bereits vorhandenen Tags), Anzeige/Entfernen
 * über Badges, analog zur bereits bestehenden `AttachmentsPanel`-Muster
 * (lokale, in dieser Datei gekapselte Komponente statt eines neuen
 * geteilten Forms-Bausteins, da Tag-Eingabe bislang nur hier gebraucht
 * wird).
 */
function TagsEditor({ tagNames, onChange, allTagNames }) {
    const [value, setValue] = useState('');

    function addTag(event) {
        event.preventDefault();
        const name = value.trim();

        if (name === '' || tagNames.some((existing) => existing.toLowerCase() === name.toLowerCase())) {
            setValue('');

            return;
        }

        onChange([...tagNames, name]);
        setValue('');
    }

    function removeTag(name) {
        onChange(tagNames.filter((existing) => existing !== name));
    }

    return (
        <div>
            <span className="vdbs-field__label">Schlagwörter</span>
            {tagNames.length > 0 && (
                <div className="mt-1 flex flex-wrap gap-2">
                    {tagNames.map((name) => (
                        <span key={name} className="vdbs-badge">
                            {name}
                            <button
                                type="button"
                                aria-label={`Schlagwort "${name}" entfernen`}
                                onClick={() => removeTag(name)}
                                className="ml-1"
                            >
                                ×
                            </button>
                        </span>
                    ))}
                </div>
            )}
            <form onSubmit={addTag} className="mt-2 flex items-end gap-2">
                <Input
                    id="field-new-tag"
                    label="Neues Schlagwort"
                    labelHidden
                    size="s"
                    className="mb-0 flex-1"
                    placeholder="Schlagwort…"
                    list="existing-tag-names"
                    value={value}
                    onChange={(e) => setValue(e.target.value)}
                />
                <datalist id="existing-tag-names">
                    {allTagNames.map((name) => (
                        <option key={name} value={name} />
                    ))}
                </datalist>
                <Button type="submit" variant="secondary" size="s">
                    Hinzufügen
                </Button>
            </form>
        </div>
    );
}

/**
 * F-04 Erfassungs-/Bearbeitungsmaske (M03): gemeinsame Maske fuer neue und
 * bestehende Methoden. Entwuerfe duerfen unvollstaendig gespeichert werden
 * - Pflichtfelder werden ausschliesslich beim Veroeffentlichen serverseitig
 * geprueft (siehe Fehleranzeige unten). Die Bearbeitungssperre (Token im
 * `method`-Prop) wird bei jedem Speichern mitgeschickt; schlaegt die
 * Konfliktpruefung fehl (jemand anderes hat die Sperre uebernommen), zeigt
 * der Server das ueber `errors.lock` an statt still zu ueberschreiben
 * (PROJECT_SPEC.md Abschnitt 5).
 */
function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/**
 * F-07 Anhänge (M06): Upload/Umbenennen/Entfernen nur auf dem aktiven
 * Entwurf. Upload per FormData (Dateiauswahl), da Inertias
 * `useForm` kein gemischtes Datei-+Textfeld-Objekt im selben Request
 * unterstützt, ohne den gesamten Methoden-Entwurf mitzuschicken.
 */
function AttachmentsPanel({ methodId, attachments, errors }) {
    const [file, setFile] = useState(null);
    const [displayName, setDisplayName] = useState('');
    const [renaming, setRenaming] = useState({});

    function upload(event) {
        event.preventDefault();
        if (!file) return;

        const formData = new FormData();
        formData.append('file', file);
        if (displayName) formData.append('display_name', displayName);

        router.post(`/methoden/${methodId}/entwurf/anhaenge`, formData, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setFile(null);
                setDisplayName('');
            },
        });
    }

    function rename(attachmentId) {
        const value = renaming[attachmentId];
        if (!value) return;

        router.patch(`/methoden/${methodId}/entwurf/anhaenge/${attachmentId}`, { display_name: value }, { preserveScroll: true });
    }

    function remove(attachmentId) {
        if (window.confirm('Anhang wirklich entfernen?')) {
            router.delete(`/methoden/${methodId}/entwurf/anhaenge/${attachmentId}`, { preserveScroll: true });
        }
    }

    return (
        <div>
            <span className="vdbs-field__label">Anhänge</span>
            {attachments.length > 0 && (
                <ul className="mt-1 space-y-2 text-sm">
                    {attachments.map((attachment) => (
                        <li key={attachment.id} className="rounded border border-gray-200 p-2">
                            <div className="flex items-center justify-between gap-2">
                                <a href={attachment.downloadUrl} className="truncate text-brand-dark hover:underline">
                                    {attachment.displayName}
                                </a>
                                <Button variant="danger-text" size="s" onClick={() => remove(attachment.id)}>
                                    Entfernen
                                </Button>
                            </div>
                            <div className="mt-1 text-xs text-gray-500">{formatBytes(attachment.sizeBytes)}</div>
                            <div className="mt-1 flex items-end gap-2">
                                <Input
                                    id={`attachment-${attachment.id}-rename`}
                                    label="Umbenennen"
                                    labelHidden
                                    size="s"
                                    className="mb-0 flex-1"
                                    placeholder="umbenennen…"
                                    value={renaming[attachment.id] ?? ''}
                                    onChange={(e) => setRenaming({ ...renaming, [attachment.id]: e.target.value })}
                                />
                                <Button variant="text" size="s" onClick={() => rename(attachment.id)}>
                                    Speichern
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            <form onSubmit={upload} className="mt-2 space-y-2">
                <input
                    type="file"
                    onChange={(e) => setFile(e.target.files?.[0] ?? null)}
                    className="vdbs-file__input"
                />
                <Input
                    id="attachment-new-display-name"
                    label="Bezeichnung"
                    labelHidden
                    optional
                    size="s"
                    className="mb-0"
                    placeholder="Bezeichnung (optional)"
                    value={displayName}
                    onChange={(e) => setDisplayName(e.target.value)}
                />
                <Button type="submit" variant="secondary" size="s" disabled={!file}>
                    Hochladen
                </Button>
            </form>
            {errors?.file && <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.file}</p>}
        </div>
    );
}

export default function MethodsEdit({ method, phases, socialForms, methodTypes, allTagNames, history, errors, status }) {
    const { data, setData, patch, processing } = useForm({
        lock_token: method.lockToken,
        title: method.title ?? '',
        short_description: method.shortDescription ?? '',
        material_html: method.materialHtml ?? '',
        material_not_required: method.materialNotRequired,
        durchfuehrung_html: method.durchfuehrungHtml ?? '',
        duration_min_minutes: method.durationMinMinutes ?? '',
        duration_max_minutes: method.durationMaxMinutes ?? '',
        group_size_min: method.groupSizeMin ?? '',
        group_size_max: method.groupSizeMax ?? '',
        group_size_no_max: method.groupSizeNoMax,
        phase_id: method.phaseId ?? '',
        method_type_id: method.methodTypeId ?? '',
        location: method.location ?? '',
        social_form_ids: method.socialFormIds ?? [],
        tag_names: method.tagNames ?? [],
    });

    const [savedAt, setSavedAt] = useState(null);
    const uploadUrl = `/methoden/${method.methodId}/entwurf/bilder`;

    function save(onSuccess) {
        patch(`/methoden/${method.methodId}/entwurf`, {
            preserveScroll: true,
            onSuccess: () => {
                setSavedAt(new Date());
                onSuccess?.();
            },
        });
    }

    // Autosave: 20 Sekunden nach der letzten Aenderung, solange gerade
    // nicht schon gespeichert wird (Bearbeitungssperren-Verlaengerung,
    // PROJECT_SPEC.md Abschnitt 5 "automatisch bei Inaktivitaet auslaufend").
    const dataRef = useRef(data);
    dataRef.current = data;
    useEffect(() => {
        const interval = setInterval(() => {
            if (!processing) save();
        }, 20000);
        return () => clearInterval(interval);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [processing]);

    function toggleSocialForm(id) {
        setData(
            'social_form_ids',
            data.social_form_ids.includes(id)
                ? data.social_form_ids.filter((x) => x !== id)
                : [...data.social_form_ids, id],
        );
    }

    function publish() {
        save(() => router.post(`/methoden/${method.methodId}/entwurf/veroeffentlichen`));
    }

    function discard() {
        if (window.confirm('Entwurf wirklich verwerfen? Nicht gespeicherte und gespeicherte Aenderungen gehen verloren.')) {
            router.delete(`/methoden/${method.methodId}/entwurf`);
        }
    }

    function restoreHistorical(versionId) {
        if (window.confirm('Diesen Stand als neue Veröffentlichung wiederherstellen?')) {
            router.post(`/methoden/${method.methodId}/historie/${versionId}/wiederherstellen`);
        }
    }

    return (
        <PublicLayout wide>
            <Head title={method.title || 'Neue Methode'} />
            <div className="flex items-center justify-between gap-4">
                <h1 className="inline-block"><Highlight>Methode bearbeiten</Highlight></h1>
                <div className="flex shrink-0 gap-3">
                    <a
                        href={`/methoden/${method.methodId}/entwurf/pdf-vorschau`}
                        target="_blank"
                        rel="noreferrer"
                        className="rounded border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-100"
                    >
                        PDF-Vorschau
                    </a>
                    <a
                        href={`/export/methoden/${method.methodId}/entwurf/word-vorschau`}
                        className="rounded border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-100"
                    >
                        Word-Vorschau
                    </a>
                </div>
            </div>

            {status === 'conflict' && errors?.lock && (
                <Alert variant="error" className="mt-4">
                    {errors.lock} Bitte Seite neu laden und Aenderungen erneut vornehmen.
                </Alert>
            )}
            {savedAt && (
                <p className="mt-2 text-xs text-gray-500">Zuletzt gespeichert um {savedAt.toLocaleTimeString()}</p>
            )}

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <Input
                        name="title"
                        id="field-title"
                        label="Titel"
                        value={data.title}
                        onChange={(e) => setData('title', e.target.value)}
                        error={errors?.title}
                    />

                    <Textarea
                        name="short_description"
                        id="field-short-description"
                        label="Kurzbeschreibung"
                        optional
                        hint="Ein bis zwei Sätze, erscheinen als Vorschau in der Suche."
                        rows={2}
                        maxLength={300}
                        value={data.short_description}
                        onChange={(e) => setData('short_description', e.target.value)}
                        error={errors?.short_description}
                    />

                    <div>
                        <div className="flex items-center justify-between">
                            <span className="vdbs-field__label">Material</span>
                            <Checkbox
                                id="field-material-not-required"
                                label="Kein Material erforderlich"
                                checked={data.material_not_required}
                                onChange={(e) => setData('material_not_required', e.target.checked)}
                            />
                        </div>
                        {!data.material_not_required && (
                            <RichTextEditor
                                value={data.material_html}
                                onChange={(html) => setData('material_html', html)}
                                uploadUrl={uploadUrl}
                            />
                        )}
                        {errors?.material_html && (
                            <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.material_html}</p>
                        )}
                    </div>

                    <div>
                        <span className="vdbs-field__label">Durchführung</span>
                        <RichTextEditor
                            value={data.durchfuehrung_html}
                            onChange={(html) => setData('durchfuehrung_html', html)}
                            uploadUrl={uploadUrl}
                        />
                        {errors?.durchfuehrung_html && (
                            <p className="vdbs-field__message vdbs-field__message--error mt-1">{errors.durchfuehrung_html}</p>
                        )}
                    </div>
                </div>

                <div className="space-y-6">
                    <Field
                        id="field-duration-min"
                        label="Dauer (Minuten)"
                        error={errors?.duration_min_minutes || errors?.duration_max_minutes}
                    >
                        <div className="flex gap-2">
                            <input
                                id="field-duration-min"
                                type="number"
                                min="1"
                                placeholder="min"
                                aria-label="Minimale Dauer in Minuten"
                                value={data.duration_min_minutes}
                                onChange={(e) => setData('duration_min_minutes', e.target.value)}
                                className="vdbs-control"
                            />
                            <input
                                type="number"
                                min="1"
                                placeholder="max"
                                aria-label="Maximale Dauer in Minuten"
                                value={data.duration_max_minutes}
                                onChange={(e) => setData('duration_max_minutes', e.target.value)}
                                className="vdbs-control"
                            />
                        </div>
                    </Field>

                    <Field
                        id="field-group-size-min"
                        label="Gruppengröße"
                        error={errors?.group_size_min || errors?.group_size_max}
                    >
                        <div className="flex gap-2">
                            <input
                                id="field-group-size-min"
                                type="number"
                                min="1"
                                placeholder="min"
                                aria-label="Minimale Gruppengröße"
                                value={data.group_size_min}
                                onChange={(e) => setData('group_size_min', e.target.value)}
                                className="vdbs-control"
                            />
                            <input
                                type="number"
                                min="1"
                                placeholder="max"
                                disabled={data.group_size_no_max}
                                aria-label="Maximale Gruppengröße"
                                value={data.group_size_max}
                                onChange={(e) => setData('group_size_max', e.target.value)}
                                className="vdbs-control"
                            />
                        </div>
                        <div className="mt-2">
                            <Checkbox
                                id="field-group-size-no-max"
                                label="keine Obergrenze"
                                checked={data.group_size_no_max}
                                onChange={(e) => setData('group_size_no_max', e.target.checked)}
                            />
                        </div>
                    </Field>

                    <Select
                        name="phase_id"
                        id="field-phase"
                        label="Phase"
                        placeholder="– auswählen –"
                        options={phases.map((phase) => ({ value: phase.id, label: phase.name }))}
                        value={data.phase_id}
                        onChange={(e) => setData('phase_id', e.target.value)}
                        error={errors?.phase_id}
                    />

                    <Select
                        name="method_type_id"
                        id="field-method-type"
                        label="Methodentyp"
                        optional
                        placeholder="– keiner –"
                        options={methodTypes.map((methodType) => ({ value: methodType.id, label: methodType.name }))}
                        value={data.method_type_id}
                        onChange={(e) => setData('method_type_id', e.target.value)}
                        error={errors?.method_type_id}
                    />

                    <Select
                        name="location"
                        id="field-location"
                        label="Durchführungsort"
                        optional
                        placeholder="– keine Angabe –"
                        options={[
                            { value: 'indoor', label: 'Drinnen' },
                            { value: 'outdoor', label: 'Draußen' },
                            { value: 'both', label: 'Beides' },
                        ]}
                        value={data.location}
                        onChange={(e) => setData('location', e.target.value)}
                        error={errors?.location}
                    />

                    <TagsEditor
                        tagNames={data.tag_names}
                        onChange={(names) => setData('tag_names', names)}
                        allTagNames={allTagNames}
                    />

                    <CheckboxGroup
                        name="social-form"
                        legend="Sozialform"
                        layout="inline"
                        options={socialForms.map((form) => ({ value: form.id, label: form.name }))}
                        selected={data.social_form_ids}
                        onToggle={toggleSocialForm}
                        error={errors?.social_form_ids}
                    />

                    <AttachmentsPanel methodId={method.methodId} attachments={method.attachments ?? []} errors={errors} />

                    {history.length > 0 && (
                        <div>
                            <span className="block text-sm font-medium text-gray-900">Historie (60 Tage)</span>
                            <ul className="mt-1 space-y-1 text-sm text-gray-700">
                                {history.map((version) => (
                                    <li key={version.id} className="flex items-center justify-between">
                                        <span>{version.title || '(ohne Titel)'}</span>
                                        <Button variant="text" size="s" onClick={() => restoreHistorical(version.id)}>
                                            Wiederherstellen
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </div>

            <div className="vdbs-btn-group mt-8 border-t border-gray-200 pt-6">
                <Button variant="secondary" disabled={processing} onClick={() => save()}>
                    Entwurf speichern
                </Button>
                <Button variant="primary" disabled={processing} onClick={publish}>
                    Veröffentlichen
                </Button>
                <Button variant="danger-text" onClick={discard}>
                    Entwurf verwerfen
                </Button>
                <Button
                    variant="text"
                    className="ml-auto"
                    onClick={() => router.post(`/methoden/${method.methodId}/entwurf/sperre/freigeben`)}
                >
                    Bearbeitung beenden (ohne zu verwerfen)
                </Button>
            </div>
        </PublicLayout>
    );
}
