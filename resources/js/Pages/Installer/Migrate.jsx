import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';
import Alert from '@/Components/Forms/Alert';

/**
 * Schritt 4: Migrationen und Standard-Referenzdaten (M01.4). Erzeugt das
 * Datenbankschema sowie die Standard-Phasen/-Sozialformen (F-09), keine
 * Beispielmethoden (docs/ACCEPTANCE_TESTS.md M01-A04).
 */
export default function Migrate({ done, error }) {
    const { post, processing } = useForm();

    function submit(e) {
        e.preventDefault();
        post('/install/migrate');
    }

    return (
        <InstallerLayout step="migrate">
            <Head title="Installation – Migration" />
            <p className="text-sm text-gray-600">
                Legt das Datenbankschema an und befüllt es mit den
                Standard-Phasen (Kennenlernen, Warm-up, Erarbeitung,
                Vertiefung, Reflexion, Abschluss) und -Sozialformen
                (Einzelarbeit, Partnerarbeit, Kleingruppenarbeit, Plenum).
                Keine Beispielmethoden.
            </p>

            {error && (
                <Alert variant="error" className="mt-4">
                    {error}
                </Alert>
            )}

            {done ? (
                <Alert variant="success" className="mt-4">
                    Migration bereits erfolgreich durchgeführt.
                </Alert>
            ) : null}

            <form onSubmit={submit} className="mt-6">
                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-50"
                >
                    {done ? 'Erneut ausführen' : 'Migrationen ausführen'}
                </button>
            </form>
        </InstallerLayout>
    );
}
