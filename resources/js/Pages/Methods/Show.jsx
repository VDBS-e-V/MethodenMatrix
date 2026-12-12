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

/**
 * F-03 Detailseite (M03). PDF-Download (F-06) und Zuordnung zu
 * Workshop-Reihen (F-09, erst ab M04 verwaltbar) folgen in spaeteren
 * Meilensteinen; hier ausschliesslich die in M03 verbindlichen Felder.
 */
export default function MethodsShow({ method, canManage }) {
    return (
        <PublicLayout>
            <Head title={method.title || 'Methode'} />
            <div className="flex items-start justify-between gap-4">
                <h1 className="text-2xl font-semibold text-gray-900">{method.title}</h1>
                {canManage && (
                    <div className="flex shrink-0 gap-3">
                        <Link
                            href={`/methoden/${method.methodId}/bearbeiten`}
                            className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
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
                    </div>
                )}
            </div>

            <dl className="mt-6 grid grid-cols-2 gap-4 text-sm text-gray-700 sm:grid-cols-4">
                <div>
                    <dt className="font-medium text-gray-900">Dauer</dt>
                    <dd>{durationLabel(method)}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-900">Gruppengroesse</dt>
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
                <h2 className="text-lg font-semibold text-gray-900">Durchfuehrung</h2>
                <div
                    className="richtext mt-2 text-sm text-gray-800"
                    dangerouslySetInnerHTML={{ __html: method.durchfuehrungHtml }}
                />
            </div>
        </PublicLayout>
    );
}
