import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

function durationLabel(method) {
    if (!method.durationMinMinutes) return '–';
    if (method.durationMinMinutes === method.durationMaxMinutes) {
        return `${method.durationMinMinutes} Minuten`;
    }
    return `${method.durationMinMinutes}–${method.durationMaxMinutes} Minuten`;
}

function groupSizeLabel(method) {
    if (!method.groupSizeMin) return '–';
    if (method.groupSizeNoMax) return `ab ${method.groupSizeMin} Personen`;
    return `${method.groupSizeMin}–${method.groupSizeMax} Personen`;
}

function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/**
 * F-03 Detailseite (M03), seit M06 ergaenzt um F-06 (PDF-Download,
 * prominent neben dem Titel, PROJECT_SPEC.md Abschnitt 4: "Titel oben,
 * PDF-Download prominent daneben") und F-07 (Anhaenge, nur Download).
 * Zuordnung zu Workshop-Reihen (F-09) auf dieser Seite bleibt eine
 * eigene, kleinere, bereits in docs/PROGRESS.md vorgemerkte Ergaenzung.
 */
export default function MethodsShow({ method, canManage }) {
    return (
        <PublicLayout>
            <Head title={method.title || 'Methode'} />
            <div className="flex items-start justify-between gap-4">
                <h1 className="text-2xl font-semibold text-gray-900">{method.title}</h1>
                <div className="flex shrink-0 gap-3">
                    <a
                        href={`/methoden/${method.methodId}/pdf`}
                        target="_blank"
                        rel="noreferrer"
                        className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                    >
                        Als PDF
                    </a>
                    <a
                        href={`/export/methoden/${method.methodId}/word`}
                        className="rounded border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                    >
                        Als Word
                    </a>
                    {canManage && (
                        <>
                            <Link
                                href={`/methoden/${method.methodId}/bearbeiten`}
                                className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                            >
                                Bearbeiten
                            </Link>
                            <button
                                type="button"
                                onClick={() => router.post(`/methoden/${method.methodId}/duplizieren`)}
                                className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                            >
                                Duplizieren
                            </button>
                        </>
                    )}
                </div>
            </div>

            <dl className="mt-6 grid grid-cols-2 gap-4 text-sm text-gray-700 sm:grid-cols-4">
                <div>
                    <dt className="font-medium text-gray-900">Dauer</dt>
                    <dd>{durationLabel(method)}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-900">Gruppengröße</dt>
                    <dd>{groupSizeLabel(method)}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-900">Sozialform</dt>
                    <dd>{method.socialFormNames.join(', ') || '–'}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-900">Phase</dt>
                    <dd>{method.phase || '–'}</dd>
                </div>
            </dl>

            <div className="mt-8">
                <h2 className="text-lg font-semibold text-gray-900">Material</h2>
                {method.materialNotRequired ? (
                    <p className="mt-2 text-sm text-gray-500">Kein Material erforderlich.</p>
                ) : (
                    <div
                        className="richtext mt-2 text-sm text-gray-800"
                        dangerouslySetInnerHTML={{ __html: method.materialHtml }}
                    />
                )}
            </div>

            <div className="mt-8">
                <h2 className="text-lg font-semibold text-gray-900">Durchführung</h2>
                <div
                    className="richtext mt-2 text-sm text-gray-800"
                    dangerouslySetInnerHTML={{ __html: method.durchfuehrungHtml }}
                />
            </div>

            {method.attachments?.length > 0 && (
                <div className="mt-8">
                    <h2 className="text-lg font-semibold text-gray-900">Anhaenge</h2>
                    <ul className="mt-2 space-y-1 text-sm">
                        {method.attachments.map((attachment) => (
                            <li key={attachment.id}>
                                <a href={attachment.downloadUrl} className="text-brand-dark hover:underline">
                                    {attachment.displayName}
                                </a>
                                <span className="ml-2 text-xs text-gray-500">{formatBytes(attachment.sizeBytes)}</span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </PublicLayout>
    );
}
