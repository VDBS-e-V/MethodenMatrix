import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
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
export default function ManagementIndex({ counts, recentlyEdited, attachmentMaxSizeMb }) {
    const [maxSizeMb, setMaxSizeMb] = useState(attachmentMaxSizeMb);

    function saveAttachmentLimit(event) {
        event.preventDefault();
        router.put('/verwaltung/anhang-groessenlimit', { max_size_mb: maxSizeMb }, { preserveScroll: true });
    }

    return (
        <PublicLayout>
            <Head title="Verwaltung" />
            <AdminTabs />

            <div className="flex items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold text-gray-900">Verwaltung</h1>
                <button
                    type="button"
                    onClick={() => router.post('/methoden')}
                    className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                >
                    + Neue Methode
                </button>
            </div>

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
                <h2 className="text-lg font-semibold text-gray-900">Anhänge: Größenlimit</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Maximale Dateigröße je Anhang (PDF/Word/Excel/PowerPoint/Bilder), begrenzt durch das Hosting.
                </p>
                <form onSubmit={saveAttachmentLimit} className="mt-2 flex items-center gap-2">
                    <input
                        type="number"
                        min="0.1"
                        max="50"
                        step="0.1"
                        value={maxSizeMb}
                        onChange={(e) => setMaxSizeMb(e.target.value)}
                        className="w-24 rounded border-gray-300 text-sm"
                    />
                    <span className="text-sm text-gray-700">MB</span>
                    <button type="submit" className="rounded bg-gray-200 px-3 py-1.5 text-sm font-medium text-gray-800 hover:bg-gray-300">
                        Speichern
                    </button>
                </form>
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
