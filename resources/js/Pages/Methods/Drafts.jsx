import { Head, Link, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-05 Entwuerfe (M03): "Entwuerfe sind ausschliesslich fuer ihre
 * erstellende Person ... und Administration sichtbar" (PROJECT_SPEC.md
 * Abschnitt 5) - der Controller filtert das bereits serverseitig; `ownDraft`
 * kennzeichnet hier nur zusaetzlich fremde Entwuerfe fuer Administration.
 * Seit M04 zusaetzlich ein "Verwerfen"-Schnellaktion direkt aus der Liste
 * (ROADMAP.md M04: "Entwurfslisten, Schnellaktionen"), ohne den
 * Bearbeiten-Umweg ueber die Editor-Seite.
 */
export default function MethodsDrafts({ drafts }) {
    function discard(draft) {
        if (! window.confirm(`Entwurf "${draft.title}" verwerfen? Das kann nicht rueckgaengig gemacht werden.`)) {
            return;
        }

        router.delete(`/methoden/${draft.methodId}/entwurf`);
    }

    return (
        <PublicLayout>
            <Head title="Entwuerfe" />
            <AdminTabs />
            <h1 className="inline-block"><Highlight>Entwuerfe</Highlight></h1>

            {drafts.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Keine Entwuerfe.</p>
            ) : (
                <ul className="mt-6 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                    {drafts.map((draft) => (
                        <li key={draft.methodId} className="flex items-center justify-between gap-3 px-4 py-3">
                            <div>
                                <Link href={`/methoden/${draft.methodId}/bearbeiten`} className="font-medium text-gray-900 hover:underline">
                                    {draft.title}
                                </Link>
                                {!draft.ownDraft && <span className="ml-3 text-xs text-gray-500">fremder Entwurf</span>}
                            </div>
                            <button type="button" onClick={() => discard(draft)} className="shrink-0 text-sm text-gray-500 hover:text-error">
                                Verwerfen
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </PublicLayout>
    );
}
