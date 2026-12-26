import { Head, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-05 Archivierte Methoden (M04): einzige Stelle, an der archivierte
 * Methoden ueberhaupt auftauchen (Method::scopeNotArchived() blendet sie
 * sonst ueberall aus, PROJECT_SPEC.md Abschnitt 6: "archivierte Methoden
 * nicht in regulärer Suche"). Wiederherstellen/endgültig löschen rufen
 * die bestehenden methods.unarchive/methods.destroy Routen auf.
 */
export default function ManagementArchived({ methods }) {
    function destroy(method) {
        if (! window.confirm(`Methode "${method.title}" endgültig löschen? Das kann nicht rückgängig gemacht werden.`)) {
            return;
        }

        router.delete(`/methoden/${method.id}`);
    }

    return (
        <PublicLayout>
            <Head title="Archivierte Methoden" />
            <AdminTabs />
            <h1 className="inline-block"><Highlight>Archivierte Methoden</Highlight></h1>

            {methods.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Keine archivierten Methoden.</p>
            ) : (
                <ul className="mt-6 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                    {methods.map((method) => (
                        <li key={method.id} className="flex items-center justify-between gap-3 px-4 py-3">
                            <span className="font-medium text-gray-900">{method.title}</span>
                            <div className="flex gap-3">
                                <button
                                    type="button"
                                    onClick={() => router.post(`/methoden/${method.id}/wiederherstellen`, {}, { preserveScroll: true })}
                                    className="text-sm text-gray-700 hover:underline"
                                >
                                    Wiederherstellen
                                </button>
                                <button
                                    type="button"
                                    onClick={() => destroy(method)}
                                    className="text-sm text-gray-500 hover:text-error"
                                >
                                    Endgültig löschen
                                </button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </PublicLayout>
    );
}
