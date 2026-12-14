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
 *
 * Seiteninhalt nutzt dieselbe `.vdbs-container`-Klasse wie der Header
 * (`Navigation.jsx`/`vdbs-header.css`) statt eines eigenen,
 * abweichenden Tailwind-`max-w-6xl px-4` - beide hatten zwar dieselbe
 * maximale Breite (1152px = `--container-default` = Tailwinds
 * `max-w-6xl`), aber einen unterschiedlichen, nicht responsiven
 * Seitenabstand (Tailwind `px-4` immer 16px) statt des echten,
 * mit der Fensterbreite wachsenden VDBS-Gutters (`--gutter`: 16px,
 * ab 768px 24px) - Kopf- und Seiteninhalt standen dadurch nicht auf
 * derselben Randlinie. Siehe docs/DECISIONS.md, 2026-12-14.
 *
 * Footer mit Datenschutzlink (M08): `privacyPolicyUrl` wird zentral in
 * HandleInertiaRequests aus config/legal.php geteilt. Der Link erscheint
 * nur, wenn dort eine echte URL hinterlegt ist - ohne Konfiguration lieber
 * gar kein Link als einer ins Leere (siehe config/legal.php).
 */
export default function PublicLayout({ children }) {
    const { auth_error: authError, privacyPolicyUrl } = usePage().props;

    return (
        <div className="flex min-h-screen flex-col bg-gray-50">
            <Navigation />
            {authError && (
                <div className="vdbs-container mt-4">
                    <div className="rounded border border-error bg-error-soft px-4 py-3 text-sm text-error">
                        {authError}
                    </div>
                </div>
            )}
            <main className="vdbs-container flex-1 py-8">{children}</main>
            {privacyPolicyUrl && (
                <footer className="border-t border-gray-200 py-4">
                    <div className="vdbs-container">
                        <a
                            href={privacyPolicyUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-sm text-gray-500 hover:text-gray-700 hover:underline"
                        >
                            Datenschutzerklärung
                        </a>
                    </div>
                </footer>
            )}
        </div>
    );
}
