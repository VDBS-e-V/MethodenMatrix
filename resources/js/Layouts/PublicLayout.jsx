import { usePage } from '@inertiajs/react';
import Navigation from '@/Components/Navigation';

/**
 * Grundlayout für alle Seiten (F-01, M01.3). Enthält horizontale
 * Navigation samt mobiler Variante; wird sowohl von der öffentlichen
 * Seite als auch vom geschützten Bereich (Dashboard, Methodenverwaltung)
 * verwendet, daher hier auch der global sichtbare `auth_error`-Hinweis
 * (M02: Sitzung abgelaufen, Anmeldung abgebrochen o. Ä. - geteilter Prop
 * aus HandleInertiaRequests, da nicht jede einzelne Seite diesen Fall
 * selbst behandeln soll).
 */
export default function PublicLayout({ children }) {
    const { auth_error: authError } = usePage().props;

    return (
        <div className="flex min-h-screen flex-col bg-gray-50">
            <Navigation />
            {authError && (
                <div className="mx-auto mt-4 w-full max-w-6xl px-4">
                    <div className="rounded border border-error bg-error-soft px-4 py-3 text-sm text-error">
                        {authError}
                    </div>
                </div>
            )}
            <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-8">{children}</main>
        </div>
    );
}
