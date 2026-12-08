import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';

/**
 * Schritt 2: technische Systempruefung (M01.4, docs/ACCEPTANCE_TESTS.md
 * M01-A02). Kritische Pruefungen muessen bestanden sein, um fortzufahren;
 * nicht-kritische (z. B. fehlender Frontend-Build in einem reinen
 * Entwicklungs-Checkout) blockieren nicht.
 */
export default function Requirements({ checks, allCriticalPassed }) {
    const { post, processing } = useForm();

    function submit(e) {
        e.preventDefault();
        post('/install/requirements');
    }

    return (
        <InstallerLayout step="requirements">
            <Head title="Installation – Systemprüfung" />
            <p className="text-sm text-gray-600">
                Prüfung der Serverumgebung. Rot markierte, kritische Punkte
                müssen vor dem nächsten Schritt behoben werden.
            </p>

            <ul className="mt-4 divide-y divide-gray-100 rounded-md border border-gray-200">
                {checks.map((check) => (
                    <li key={check.id} className="flex items-start justify-between gap-4 px-3 py-2 text-sm">
                        <div>
                            <p className="text-gray-800">{check.label}</p>
                            {check.hint && (
                                <p className="mt-0.5 text-xs text-gray-500">{check.hint}</p>
                            )}
                        </div>
                        <span
                            className={
                                check.passed
                                    ? 'shrink-0 font-semibold text-green-600'
                                    : check.critical
                                      ? 'shrink-0 font-semibold text-red-600'
                                      : 'shrink-0 font-semibold text-amber-600'
                            }
                        >
                            {check.passed ? 'OK' : check.critical ? 'Fehlt' : 'Fehlt (optional)'}
                        </span>
                    </li>
                ))}
            </ul>

            <form onSubmit={submit} className="mt-6">
                <button
                    type="submit"
                    disabled={processing || !allCriticalPassed}
                    className="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {allCriticalPassed ? 'Weiter' : 'Bitte zunächst die kritischen Punkte beheben'}
                </button>
            </form>
        </InstallerLayout>
    );
}
