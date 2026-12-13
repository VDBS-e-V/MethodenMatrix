import { Head } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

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
 * F-08 Methodenimport (M07, PROJECT_SPEC.md Abschnitt 9). Erste
 * Unterfeature-PR: nur Vorlage-/Dokumentations-Downloads, noch kein
 * Datei-Upload (siehe docs/PROGRESS.md, folgt als eigene, kleinere PR).
 */
export default function ImportIndex({ referenceValues, formatVersion }) {
    return (
        <PublicLayout>
            <Head title="Import" />
            <h1 className="text-2xl font-semibold text-gray-900">Methodenimport</h1>
            <p className="mt-2 max-w-2xl text-sm text-gray-600">
                Excel-(.xlsx)- und CSV-Import von Methoden als neue Entwürfe. Bestehende Methoden werden dabei nie
                verändert. Vorlage und Dokumentation (Formatversion {formatVersion}) berücksichtigen die aktuell im
                System hinterlegten Phasen, Sozialformen und Workshop-Reihen.
            </p>

            <div className="mt-6 flex flex-wrap gap-3">
                <a
                    href="/import/vorlage.xlsx"
                    className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Vorlage (.xlsx) herunterladen
                </a>
                <a
                    href="/import/vorlage.csv"
                    className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Vorlage (.csv) herunterladen
                </a>
                <a
                    href="/import/dokumentation.pdf"
                    className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Dokumentation (PDF)
                </a>
                <a
                    href="/import/dokumentation.md"
                    className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Dokumentation (Markdown)
                </a>
            </div>

            <div className="mt-10 grid gap-6 sm:grid-cols-3">
                <ValueList title="Phasen" values={referenceValues.phases} />
                <ValueList title="Sozialformen" values={referenceValues.socialForms} />
                <ValueList title="Workshop-Reihen" values={referenceValues.workshopSeries} />
            </div>

            <p className="mt-10 text-sm text-gray-500">
                Datei-Upload, Vorschau und Validierung folgen als eigene Ergänzung.
            </p>
        </PublicLayout>
    );
}
