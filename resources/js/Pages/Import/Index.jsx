import { useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';
import FileInput from '@/Components/Forms/FileInput';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

function ValueList({ title, values }) {
    return (
        <div>
            <h3 className="text-sm font-semibold text-gray-900">{title}</h3>
            {values.length === 0 ? (
                <p className="mt-1 text-sm text-gray-500">(aktuell keine Einträge)</p>
            ) : (
                <ul className="mt-1 list-inside list-disc text-sm text-gray-700">
                    {values.map((value) => (
                        <li key={value}>{value}</li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/**
 * F-08 Importergebnis (M07): wird einmalig nach `ImportController::confirm()`
 * per `import_result`-Flash angezeigt (HandleInertiaRequests), da der
 * zugehörige Batch zu diesem Zeitpunkt bereits verworfen ist - diese
 * Anzeige ist die einzige Gelegenheit, übersprungene Zeilen samt Grund zu
 * sehen.
 */
function ImportResult({ result }) {
    if (!result) return null;

    return (
        <div className="mt-6 rounded border border-gray-200 bg-gray-50 p-4">
            <h2 className="text-sm font-semibold text-gray-900">Ergebnis des letzten Imports</h2>
            <p className="mt-1 text-sm text-success">{result.created} neue(r) Entwurf/Entwürfe angelegt.</p>
            {result.createdWorkshopSeries.length > 0 && (
                <p className="mt-1 text-sm text-gray-700">
                    Neu angelegte Workshop-Reihen: {result.createdWorkshopSeries.join(', ')}
                </p>
            )}
            {result.skipped.length > 0 && (
                <div className="mt-2">
                    <p className="text-sm text-warning-text">{result.skipped.length} Zeile(n) übersprungen:</p>
                    <ul className="mt-1 list-inside list-disc text-xs text-gray-700">
                        {result.skipped.map((entry) => (
                            <li key={entry.row}>
                                Zeile {entry.row}
                                {entry.title ? ` (${entry.title})` : ''}: {entry.reason}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}

/**
 * F-08 Methodenimport (M07, PROJECT_SPEC.md Abschnitt 9): Vorlage-/
 * Dokumentations-Downloads sowie Datei-Upload, der zur Importvorschau
 * weiterleitet (Import/Preview.jsx).
 */
export default function ImportIndex({ referenceValues, formatVersion }) {
    const { import_result: importResult, import_error: importError, errors } = usePage().props;
    const [file, setFile] = useState(null);
    const [uploading, setUploading] = useState(false);

    function upload(event) {
        event.preventDefault();
        if (!file) return;

        const formData = new FormData();
        formData.append('file', file);

        setUploading(true);
        router.post('/import/hochladen', formData, {
            forceFormData: true,
            onFinish: () => setUploading(false),
        });
    }

    return (
        <PublicLayout>
            <Head title="Import" />
            <AdminTabs />
            <h1 className="inline-block"><Highlight>Methodenimport</Highlight></h1>
            <p className="mt-2 max-w-2xl text-sm text-gray-600">
                Excel-(.xlsx)- und CSV-Import von Methoden als neue Entwürfe. Bestehende Methoden werden dabei nie
                verändert. Vorlage und Dokumentation (Formatversion {formatVersion}) berücksichtigen die aktuell im
                System hinterlegten Phasen, Sozialformen und Workshop-Reihen.
            </p>

            {importError && (
                <Alert variant="error" className="mt-6">
                    {importError}
                </Alert>
            )}

            <div className="vdbs-btn-group mt-6">
                <a href="/import/vorlage.xlsx" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Vorlage (.xlsx) herunterladen
                </a>
                <a href="/import/vorlage.csv" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Vorlage (.csv) herunterladen
                </a>
                <a href="/import/dokumentation.pdf" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Dokumentation (PDF)
                </a>
                <a href="/import/dokumentation.md" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Dokumentation (Markdown)
                </a>
                <a href="/import/historie" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Importhistorie
                </a>
            </div>

            <form onSubmit={upload} className="mt-8 max-w-xl rounded border border-gray-200 p-4">
                <h2 className="text-sm font-semibold text-gray-900">Importdatei hochladen</h2>
                <p className="mt-1 text-xs text-gray-600">
                    Ausgefüllte Vorlage (.xlsx oder .csv) auswählen. Es folgt eine Vorschau mit Korrekturmöglichkeit vor
                    der eigentlichen Übernahme.
                </p>
                <div className="mt-3">
                    <FileInput
                        name="file"
                        id="field-import-file"
                        label="Importdatei"
                        labelHidden
                        accept=".csv,.xlsx"
                        onChange={(event) => setFile(event.target.files?.[0] ?? null)}
                        error={errors?.file}
                    />
                </div>
                <Button type="submit" variant="primary" disabled={!file || uploading}>
                    {uploading ? 'Wird hochgeladen…' : 'Hochladen und Vorschau anzeigen'}
                </Button>
            </form>

            <ImportResult result={importResult} />

            <div className="mt-10 grid gap-6 sm:grid-cols-3">
                <ValueList title="Phasen" values={referenceValues.phases} />
                <ValueList title="Sozialformen" values={referenceValues.socialForms} />
                <ValueList title="Workshop-Reihen" values={referenceValues.workshopSeries} />
            </div>
        </PublicLayout>
    );
}
