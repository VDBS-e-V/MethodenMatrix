import { Head, Link, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-05 Methodenuebersicht (M03-Minimalversion). Volltextsuche, Filter und
 * Kartenansicht folgen erst in M05 - hier ausschliesslich die fuer den
 * M03-Lebenszyklus noetige einfache Liste veroeffentlichter Methoden. Seit
 * M04 ergaenzt um Schnellaktionen fuer Verwaltungsrollen (ROADMAP.md M04:
 * "Methoden- und Entwurfslisten, Schnellaktionen; direkte
 * Editieraktionen"), ohne die Liste selbst (nur veroeffentlichte,
 * nicht-archivierte Methoden) zu veraendern.
 */
export default function MethodsIndex({ methods, canManage }) {
    function archive(method) {
        if (! window.confirm(`Methode "${method.title || '(ohne Titel)'}" archivieren? Sie erscheint danach nicht mehr in der regulaeren Suche.`)) {
            return;
        }

        router.post(`/methoden/${method.id}/archivieren`, {}, { preserveScroll: true });
    }

    return (
        <PublicLayout>
            <Head title="Methoden" />
            {canManage && <AdminTabs />}
            <div className="flex items-center justify-between">
                <h1 className="text-2xl font-semibold text-gray-900">Methoden</h1>
                {canManage && (
                    <div className="flex gap-3">
                        <Link
                            href="/methoden/entwuerfe"
                            className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                        >
                            Entwuerfe
                        </Link>
                        <button
                            type="button"
                            onClick={() => router.post('/methoden')}
                            className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                        >
                            Neue Methode
                        </button>
                    </div>
                )}
            </div>

            {methods.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Noch keine veroeffentlichten Methoden.</p>
            ) : (
                <ul className="mt-6 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                    {methods.map((method) => (
                        <li key={method.id} className="flex items-center justify-between gap-3 px-4 py-3">
                            <div>
                                <Link href={`/methoden/${method.id}`} className="font-medium text-gray-900 hover:underline">
                                    {method.title || '(ohne Titel)'}
                                </Link>
                                {method.phase && <span className="ml-3 text-sm text-gray-500">{method.phase}</span>}
                            </div>
                            {canManage && (
                                <div className="flex shrink-0 gap-3 text-sm">
                                    <Link href={`/methoden/${method.id}/bearbeiten`} className="text-gray-700 hover:underline">
                                        Bearbeiten
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => router.post(`/methoden/${method.id}/duplizieren`, {}, { preserveScroll: true })}
                                        className="text-gray-700 hover:underline"
                                    >
                                        Duplizieren
                                    </button>
                                    <button type="button" onClick={() => archive(method)} className="text-gray-500 hover:text-error">
                                        Archivieren
                                    </button>
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </PublicLayout>
    );
}
