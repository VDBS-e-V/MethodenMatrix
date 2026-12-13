import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';

/**
 * Schritt 1: Setup-Geheimnis abfragen (M01.4). Verhindert unbefugte
 * Initialisierung (docs/ACCEPTANCE_TESTS.md M01-A03). Das Geheimnis liegt
 * in storage/app/install-secret.txt auf dem Server, nicht per Browser
 * erreichbar.
 */
export default function Secret({ error }) {
    const { data, setData, post, processing, errors } = useForm({ secret: '' });

    function submit(e) {
        e.preventDefault();
        post('/install/secret');
    }

    return (
        <InstallerLayout step="secret">
            <Head title="Installation – Setup-Geheimnis" />
            <p className="text-sm text-gray-600">
                Bitte das Setup-Geheimnis eingeben. Es steht in der Datei{' '}
                <code className="rounded bg-gray-100 px-1 py-0.5 text-xs">
                    storage/app/install-secret.txt
                </code>{' '}
                auf dem Server (per SFTP einsehbar, nicht über den Browser
                erreichbar).
            </p>

            {error && (
                <p className="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {error}
                </p>
            )}

            <form onSubmit={submit} className="mt-6 space-y-4">
                <div>
                    <label htmlFor="secret" className="block text-sm font-medium text-gray-700">
                        Setup-Geheimnis
                    </label>
                    <input
                        id="secret"
                        type="text"
                        autoComplete="off"
                        value={data.secret}
                        onChange={(e) => setData('secret', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 font-mono shadow-sm focus:border-brand focus:ring-brand"
                    />
                    {errors.secret && (
                        <p className="mt-1 text-sm text-red-600">{errors.secret}</p>
                    )}
                </div>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-50"
                >
                    Weiter
                </button>
            </form>
        </InstallerLayout>
    );
}
