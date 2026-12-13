import { Head, Link } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

function CountCard({ label, value, href }) {
    return (
        <Link
            href={href}
            className="rounded border border-gray-200 bg-white p-4 hover:border-gray-300 hover:shadow-sm"
        >
            <p className="text-2xl font-semibold text-gray-900">{value}</p>
            <p className="mt-1 text-sm text-gray-600">{label}</p>
        </Link>
    );
}

/**
 * F-05 Zentrale Verwaltungsübersicht (M04, PROJECT_SPEC.md Abschnitt 6):
 * "Übersicht mit Anzahl Methoden/sichtbarer Entwürfe/Reihen/Phasen,
 * Schnellaktionen, zuletzt bearbeitet (Vorschlag)." Import- und
 * Betriebs-Unterseiten sind bewusst nicht Teil dieser Übersicht (siehe
 * app/Modules/Management/README.md).
 */
export default function ManagementIndex({ counts, recentlyEdited }) {
    return (
        <PublicLayout>
            <Head title="Verwaltung" />
            <h1 className="text-2xl font-semibold text-gray-900">Verwaltung</h1>

            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <CountCard label="Methoden" value={counts.methods} href="/methoden" />
                <CountCard label="Entwürfe" value={counts.drafts} href="/methoden/entwuerfe" />
                <CountCard label="Workshop-Reihen" value={counts.workshopSeries} href="/workshop-reihen" />
                <CountCard label="Phasen" value={counts.phases} href="/referenzdaten" />
                <CountCard label="Archivierte Methoden" value={counts.archivedMethods} href="/verwaltung/archiv" />
            </div>

            <div className="mt-8 flex flex-wrap gap-3">
                <Link href="/methoden/entwuerfe" className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300">
                    Entwürfe verwalten
                </Link>
                <Link href="/workshop-reihen" className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300">
                    Workshop-Reihen verwalten
                </Link>
                <Link href="/referenzdaten" className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300">
                    Phasen &amp; Sozialformen verwalten
                </Link>
                <Link href="/verwaltung/archiv" className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300">
                    Archivierte Methoden
                </Link>
            </div>

            <div className="mt-10">
                <h2 className="text-lg font-semibold text-gray-900">Zuletzt bearbeitet</h2>
                {recentlyEdited.length === 0 ? (
                    <p className="mt-2 text-sm text-gray-500">Noch keine Methoden vorhanden.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                        {recentlyEdited.map((method) => (
                            <li key={method.id} className="flex items-center justify-between gap-3 px-4 py-3">
                                <Link href={`/methoden/${method.id}`} className="font-medium text-gray-900 hover:underline">
                                    {method.title}
                                </Link>
                                <span className="text-xs text-gray-500">{method.status}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </PublicLayout>
    );
}
