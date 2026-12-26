import { Head, Link } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * Qualitätsanalyse und -kontrolle (2026-12-26, auf Wunsch des
 * Projektverantwortlichen ergänzt): reine Übersichtsseite über
 * MethodQualityService - listet nicht archivierte Methoden mit
 * fehlenden Pflichtangaben (rot) oder Hinweisen (gelb) auf. Korrekturen
 * laufen über den normalen Editor (Link je Zeile), diese Seite selbst
 * ändert nichts.
 */
export default function MethodsQuality({ methods, errorCount, warningCount }) {
    return (
        <PublicLayout>
            <Head title="Qualität" />
            <AdminTabs />
            <h1 className="inline-block"><Highlight>Qualität</Highlight></h1>
            <p className="mt-2 max-w-2xl text-sm text-gray-600">
                Prüft alle nicht archivierten Methoden auf fehlende Pflichtangaben und Hinweise. Nur Methoden mit
                mindestens einem Befund werden angezeigt.
            </p>

            <div className="mt-4 flex gap-4 text-sm">
                <span className="rounded bg-error-soft px-3 py-1 font-medium text-error">{errorCount} fehlend</span>
                <span className="rounded bg-yellow-100 px-3 py-1 font-medium text-yellow-800">{warningCount} Hinweise</span>
            </div>

            {methods.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Keine Befunde - alle Methoden sind vollständig.</p>
            ) : (
                <ul className="mt-6 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                    {methods.map((method) => (
                        <li key={method.id} className="px-4 py-3">
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex items-center gap-3">
                                    <Link href={`/methoden/${method.id}/bearbeiten`} className="font-medium text-gray-900 hover:underline">
                                        {method.title}
                                    </Link>
                                    <span className="text-xs text-gray-500">{method.status}</span>
                                </div>
                            </div>
                            <ul className="mt-2 space-y-1">
                                {method.issues.map((issue, index) => (
                                    <li
                                        key={index}
                                        className={`text-sm ${issue.severity === 'error' ? 'text-error' : 'text-yellow-800'}`}
                                    >
                                        {issue.severity === 'error' ? '●' : '○'} {issue.message}
                                    </li>
                                ))}
                            </ul>
                        </li>
                    ))}
                </ul>
            )}
        </PublicLayout>
    );
}
