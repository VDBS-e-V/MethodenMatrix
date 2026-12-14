import { useEffect, useRef, useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import RichTextEditor from '@/Components/RichTextEditor';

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
        // eslint-disable-next-line no-alert
        if (window.confirm('Anhang wirklich entfernen?')) {
            router.delete(`/methoden/${methodId}/entwurf/anhaenge/${attachmentId}`, { preserveScroll: true });
        }
    }

    return (
        <div>
            <span className="block text-sm font-medium text-gray-900">Anhänge</span>
            {attachments.length > 0 && (
                <ul className="mt-1 space-y-2 text-sm text-gray-700">
                    {attachments.map((attachment) => (
                        <li key={attachment.id} className="rounded border border-gray-200 p-2">
                            <div className="flex items-center justify-between gap-2">
                                <a href={attachment.downloadUrl} className="truncate text-brand-dark hover:underline">
                                    {attachment.displayName}
                                </a>
                                <button type="button" onClick={() => remove(attachment.id)} className="text-xs text-red-700 hover:underline">
                                    Entfernen
                                </button>
                            </div>
                            <div className="mt-1 text-xs text-gray-500">{formatBytes(attachment.sizeBytes)}</div>
                            <div className="mt-1 flex gap-2">
                                <input
                                    type="text"
                                    placeholder="umbenennen…"
                                    value={renaming[attachment.id] ?? ''}
                                    onChange={(e) => setRenaming({ ...renaming, [attachment.id]: e.target.value })}
                                    className="w-full rounded border-gray-300 text-xs"
                                />
                                <button type="button" onClick={() => rename(attachment.id)} className="text-xs text-gray-700 hover:underline">
                                    Speichern
                                </button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            <form onSubmit={upload} className="mt-2 space-y-2">
                <input
                    type="file"
                    onChange={(e) => setFile(e.target.files?.[0] ?? null)}
                    className="block w-full text-xs"
                />
                <input
                    type="text"
                    placeholder="Bezeichnung (optional)"
                    value={displayName}
                    onChange={(e) => setDisplayName(e.target.value)}
                    className="w-full rounded border-gray-300 text-xs"
                />
                <button
                    type="submit"
                    disabled={!file}
                    className="rounded bg-gray-200 px-3 py-1 text-xs font-medium text-gray-800 hover:bg-gray-300 disabled:opacity-50"
                >
                    Hochladen
                </button>
            </form>
            {errors?.file && <p className="mt-1 text-sm text-red-600">{errors.file}</p>}
        </div>
    );
}

export default function MethodsEdit({ method, phases, socialForms, history, errors, status }) {
    const { data, setData, patch, processing } = useForm({
        lock_token: method.lockToken,
        title: method.title ?? '',
        material_html: method.materialHtml ?? '',
        material_not_required: method.materialNotRequired,
        durchfuehrung_html: method.durchfuehrungHtml ?? '',
        duration_min_minutes: method.durationMinMinutes ?? '',
        duration_max_minutes: method.durationMaxMinutes ?? '',
        group_size_min: method.groupSizeMin ?? '',
        group_size_max: method.groupSizeMax ?? '',
        group_size_no_max: method.groupSizeNoMax,
        phase_id: method.phaseId ?? '',
        social_form_ids: method.socialFormIds ?? [],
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
        // eslint-disable-next-line no-alert
        if (window.confirm('Entwurf wirklich verwerfen? Nicht gespeicherte und gespeicherte Aenderungen gehen verloren.')) {
            router.delete(`/methoden/${method.methodId}/entwurf`);
        }
    }

    function restoreHistorical(versionId) {
        // eslint-disable-next-line no-alert
        if (window.confirm('Diesen Stand als neue Veroeffentlichung wiederherstellen?')) {
            router.post(`/methoden/${method.methodId}/historie/${versionId}/wiederherstellen`);
        }
    }

    return (
        <PublicLayout>
            <Head title={method.title || 'Neue Methode'} />
            <div className="flex items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold text-gray-900">Methode bearbeiten</h1>
                <a
                    href={`/methoden/${method.methodId}/entwurf/pdf-vorschau`}
                    target="_blank"
                    rel="noreferrer"
                    className="shrink-0 rounded border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-100"
                >
                    PDF-Vorschau
                </a>
            </div>

            {status === 'conflict' && errors?.lock && (
                <div className="mt-4 rounded border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {errors.lock} Bitte Seite neu laden und Aenderungen erneut vornehmen.
                </div>
            )}
            {savedAt && (
                <p className="mt-2 text-xs text-gray-500">Zuletzt gespeichert um {savedAt.toLocaleTimeString()}</p>
            )}

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div className="space-y-6 lg:col-span-2">
                    <div>
                        <label className="block text-sm font-medium text-gray-900">Titel</label>
                        <input
                            type="text"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            className="mt-1 w-full rounded border-gray-300"
                        />
                        {errors?.title && <p className="mt-1 text-sm text-red-600">{errors.title}</p>}
                    </div>

                    <div>
                        <div className="flex items-center justify-between">
                            <label className="block text-sm font-medium text-gray-900">Material</label>
                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={data.material_not_required}
                                    onChange={(e) => setData('material_not_required', e.target.checked)}
                                />
                                Kein Material erforderlich
                            </label>
                        </div>
                        {!data.material_not_required && (
                            <RichTextEditor
                                value={data.material_html}
                                onChange={(html) => setData('material_html', html)}
                                uploadUrl={uploadUrl}
                            />
                        )}
                        {errors?.material_html && <p className="mt-1 text-sm text-red-600">{errors.material_html}</p>}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-900">Durchfuehrung</label>
                        <RichTextEditor
                            value={data.durchfuehrung_html}
                            onChange={(html) => setData('durchfuehrung_html', html)}
                            uploadUrl={uploadUrl}
                        />
                        {errors?.durchfuehrung_html && (
                            <p className="mt-1 text-sm text-red-600">{errors.durchfuehrung_html}</p>
                        )}
                    </div>
                </div>

                <div className="space-y-6">
                    <div>
                        <label className="block text-sm font-medium text-gray-900">Dauer (Minuten)</label>
                        <div className="mt-1 flex gap-2">
                            <input
                                type="number"
                                min="1"
                                placeholder="min"
                                value={data.duration_min_minutes}
                                onChange={(e) => setData('duration_min_minutes', e.target.value)}
                                className="w-1/2 rounded border-gray-300"
                            />
                            <input
                                type="number"
                                min="1"
                                placeholder="max"
                                value={data.duration_max_minutes}
                                onChange={(e) => setData('duration_max_minutes', e.target.value)}
                                className="w-1/2 rounded border-gray-300"
                            />
                        </div>
                        {(errors?.duration_min_minutes || errors?.duration_max_minutes) && (
                            <p className="mt-1 text-sm text-red-600">
                                {errors.duration_min_minutes || errors.duration_max_minutes}
                            </p>
                        )}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-900">Gruppengroesse</label>
                        <div className="mt-1 flex gap-2">
                            <input
                                type="number"
                                min="1"
                                placeholder="min"
                                value={data.group_size_min}
                                onChange={(e) => setData('group_size_min', e.target.value)}
                                className="w-1/2 rounded border-gray-300"
                            />
                            <input
                                type="number"
                                min="1"
                                placeholder="max"
                                disabled={data.group_size_no_max}
                                value={data.group_size_max}
                                onChange={(e) => setData('group_size_max', e.target.value)}
                                className="w-1/2 rounded border-gray-300 disabled:bg-gray-100"
                            />
                        </div>
                        <label className="mt-2 flex items-center gap-2 text-sm text-gray-700">
                            <input
                                type="checkbox"
                                checked={data.group_size_no_max}
                                onChange={(e) => setData('group_size_no_max', e.target.checked)}
                            />
                            keine Obergrenze
                        </label>
                        {(errors?.group_size_min || errors?.group_size_max) && (
                            <p className="mt-1 text-sm text-red-600">{errors.group_size_min || errors.group_size_max}</p>
                        )}
                    </div>

                    <div>
                        <label className="block text-sm font-medium text-gray-900">Phase</label>
                        <select
                            value={data.phase_id}
                            onChange={(e) => setData('phase_id', e.target.value)}
                            className="mt-1 w-full rounded border-gray-300"
                        >
                            <option value="">– auswaehlen –</option>
                            {phases.map((phase) => (
                                <option key={phase.id} value={phase.id}>
                                    {phase.name}
                                </option>
                            ))}
                        </select>
                        {errors?.phase_id && <p className="mt-1 text-sm text-red-600">{errors.phase_id}</p>}
                    </div>

                    <div>
                        <span className="block text-sm font-medium text-gray-900">Sozialform</span>
                        <div className="mt-1 space-y-1">
                            {socialForms.map((form) => (
                                <label key={form.id} className="flex items-center gap-2 text-sm text-gray-700">
                                    <input
                                        type="checkbox"
                                        checked={data.social_form_ids.includes(form.id)}
                                        onChange={() => toggleSocialForm(form.id)}
                                    />
                                    {form.name}
                                </label>
                            ))}
                        </div>
                        {errors?.social_form_ids && <p className="mt-1 text-sm text-red-600">{errors.social_form_ids}</p>}
                    </div>

                    <AttachmentsPanel methodId={method.methodId} attachments={method.attachments ?? []} errors={errors} />

                    {history.length > 0 && (
                        <div>
                            <span className="block text-sm font-medium text-gray-900">Historie (60 Tage)</span>
                            <ul className="mt-1 space-y-1 text-sm text-gray-700">
                                {history.map((version) => (
                                    <li key={version.id} className="flex items-center justify-between">
                                        <span>{version.title || '(ohne Titel)'}</span>
                                        <button
                                            type="button"
                                            onClick={() => restoreHistorical(version.id)}
                                            className="text-xs text-brand-dark hover:underline"
                                        >
                                            Wiederherstellen
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </div>

            <div className="mt-8 flex flex-wrap gap-3 border-t border-gray-200 pt-6">
                <button
                    type="button"
                    disabled={processing}
                    onClick={() => save()}
                    className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 disabled:opacity-50"
                >
                    Entwurf speichern
                </button>
                <button
                    type="button"
                    disabled={processing}
                    onClick={publish}
                    className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                >
                    Veroeffentlichen
                </button>
                <button
                    type="button"
                    onClick={discard}
                    className="rounded border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50"
                >
                    Entwurf verwerfen
                </button>
                <button
                    type="button"
                    onClick={() => router.post(`/methoden/${method.methodId}/entwurf/sperre/freigeben`)}
                    className="ml-auto text-sm text-gray-500 hover:underline"
                >
                    Bearbeitung beenden (ohne zu verwerfen)
                </button>
            </div>
        </PublicLayout>
    );
}
