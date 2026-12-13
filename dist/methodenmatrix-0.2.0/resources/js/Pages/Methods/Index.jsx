import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-05 Methodenuebersicht (M03-Minimalversion). Volltextsuche, Filter und
 * Kartenansicht folgen erst in M05 - hier ausschliesslich die fuer den
 * M03-Lebenszyklus noetige einfache Liste veroeffentlichter Methoden.
 */
export default function MethodsIndex({ methods, canManage }) {
    return (
        <PublicLayout>
            <Head title="Methoden" />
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
                        <li key={method.id} className="px-4 py-3">
                            <Link href={`/methoden/${method.id}`} className="font-medium text-gray-900 hover:underline">
                                {method.title || '(ohne Titel)'}
                            </Link>
                            {method.phase && <span className="ml-3 text-sm text-gray-500">{method.phase}</span>}
                        </li>
                    ))}
                </ul>
            )}
        </PublicLayout>
    );
}
