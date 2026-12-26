import { Head } from '@inertiajs/react';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * Öffentliche Informationsseite (F-01). Unangemeldet sichtbar, zeigt
 * keine Methodeninhalte. Der Login-Button in der Navigation startet den
 * echten OIDC-Fluss gegen das Vereinsportal (M02, SSO_CONTRACT.md).
 *
 * Der Seitentitel ist der einzige echte Hero-/Kampagnentitel der
 * Anwendung (öffentlicher Einstiegspunkt, kein funktionaler Seitentitel
 * wie "Suche"/"Verwaltung") und bekommt deshalb als einzige Stelle das
 * Corporate-Design-Markenelement `.vdbs-highlight` samt NeulandFont in
 * `--font-size-display`-Größe (siehe tokens.css: NeulandFont ist
 * ausdrücklich nur für Hero-/Kampagnentitel vorgesehen, nicht für die
 * übrigen, deutlich kleineren Seitentitel der Anwendung).
 */
export default function Information() {
    return (
        <PublicLayout>
            <Head title="Willkommen" />
            <div className="mx-auto max-w-2xl py-12 text-center">
                <h1 className="inline-block" style={{ fontSize: 'var(--font-size-display)' }}>
                    <Highlight>MethodenMatrix</Highlight>
                </h1>
                <p className="mt-4 text-gray-600">
                    Die zentrale digitale Methodensammlung für die
                    Bildungsarbeit des VDBS e.&nbsp;V. Teamende, Koordination
                    und Bildungsreferent*innen finden hier künftig passende
                    Methoden für ihre Workshops.
                </p>
                <p className="mt-6 text-sm text-gray-500">
                    Die Anwendung befindet sich im Aufbau (Meilenstein M02).
                    Teamende, Koordination und Bildungsreferent*innen melden
                    sich über das Vereinsportal an.
                </p>
            </div>
        </PublicLayout>
    );
}
