import { Head, useForm } from '@inertiajs/react';
import UpdateLayout from '@/Layouts/UpdateLayout';

/**
 * Zugangsgeheimnis für den Browser-Update-Assistenten (M08). Anders als
 * beim Installer bleibt dieses Geheimnis dauerhaft gültig (siehe
 * App\Support\Update\UpdateSecret) - Updates finden wiederholt über die
 * Lebenszeit der Installation statt.
 */
export default function Secret({ error }) {
    const { data, setData, post, processing, errors } = useForm({ secret: '' });

    function submit(e) {
        e.preventDefault();
        post('/update/secret');
    }

    return (
        <UpdateLayout>
            <Head title="Update-Assistent – Geheimnis" />
            <p className="text-sm text-gray-600">
                Bitte das Update-Geheimnis eingeben. Es steht in der Datei{' '}
                <code className="rounded bg-gray-100 px-1 py-0.5 text-xs">
                    storage/app/update-secret.txt
                </code>{' '}
                auf dem Server (per SFTP einsehbar, nicht über den Browser
                erreichbar). Falls die Datei fehlt, wird beim nächsten Aufruf
                dieser Seite automatisch ein neues Geheimnis erzeugt.
            </p>

            {error && (
                <p className="mt-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {error}
                </p>
            )}

            <form onSubmit={submit} className="mt-6 space-y-4">
                <div>
                    <label htmlFor="secret" className="block text-sm font-medium text-gray-700">
                        Update-Geheimnis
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
        </UpdateLayout>
    );
}
