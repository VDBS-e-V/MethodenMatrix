import { Head, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * Einfache authentifizierte Zwischenseite (M02). Zeigt die über das
 * Vereinsportal geprüften Angaben der aktuellen Anfrage (kein Cache,
 * siehe RequiresPortalSession); echte Inhalte folgen ab M03/M05.
 */
export default function Dashboard({ name, roles, qualifications, contentAccess }) {
    return (
        <PublicLayout>
            <Head title="Angemeldet" />
            <div className="mx-auto max-w-2xl py-12">
                <h1 className="text-2xl font-semibold text-gray-900">
                    Willkommen{name ? `, ${name}` : ''}
                </h1>

                <dl className="mt-6 space-y-4 text-sm text-gray-700">
                    <div>
                        <dt className="font-medium text-gray-900">Rollen</dt>
                        <dd className="mt-1">{roles.length > 0 ? roles.join(', ') : 'keine'}</dd>
                    </div>
                    <div>
                        <dt className="font-medium text-gray-900">Qualifikationen</dt>
                        <dd className="mt-1">{qualifications.length > 0 ? qualifications.join(', ') : 'keine'}</dd>
                    </div>
                    <div>
                        <dt className="font-medium text-gray-900">Inhaltsrecht</dt>
                        <dd className="mt-1">{contentAccess}</dd>
                    </div>
                </dl>

                <p className="mt-8 text-sm text-gray-500">
                    Diese Seite ist ein Platzhalter bis zur echten
                    Methodensammlung (M03). Rollen und Qualifikationen werden
                    bei jedem Aufruf frisch beim Vereinsportal geprüft.
                </p>

                <button
                    type="button"
                    onClick={() => router.post('/logout')}
                    className="mt-8 rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                >
                    Abmelden
                </button>
            </div>
        </PublicLayout>
    );
}
