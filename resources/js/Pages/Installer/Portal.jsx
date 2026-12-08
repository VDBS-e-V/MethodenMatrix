import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';

/**
 * Schritt 5: Vereinsportal-Grundkonfiguration (M01.4). Der eigentliche
 * OIDC-Login/-Callback folgt erst in M02 (SSO_CONTRACT.md); hier werden
 * nur Basis-URL und Client-Zugangsdaten hinterlegt, optional – die
 * tatsächlichen Werte sind laut O06 noch nicht final verfügbar.
 */
export default function Portal({ defaults }) {
    const { data, setData, post, processing, errors } = useForm({
        base_url: defaults.base_url ?? '',
        client_id: defaults.client_id ?? '',
        client_secret: '',
        redirect_uri: defaults.redirect_uri ?? '',
    });

    function submit(e) {
        e.preventDefault();
        post('/install/portal');
    }

    return (
        <InstallerLayout step="portal">
            <Head title="Installation – Vereinsportal" />
            <p className="text-sm text-gray-600">
                Die Anmeldung über das Vereinsportal wird erst mit Meilenstein
                M02 aktiv (siehe SSO_CONTRACT.md). Falls die Zugangsdaten
                schon vorliegen, können sie hier hinterlegt werden – sonst
                einfach leer lassen und später in der{' '}
                <code className="rounded bg-gray-100 px-1 py-0.5 text-xs">.env</code>{' '}
                nachtragen.
            </p>

            <form onSubmit={submit} className="mt-6 space-y-4">
                <Field label="Basis-URL des Vereinsportals" error={errors.base_url}>
                    <input
                        type="url"
                        value={data.base_url}
                        onChange={(e) => setData('base_url', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                    />
                </Field>

                <Field label="Client-ID" error={errors.client_id}>
                    <input
                        type="text"
                        value={data.client_id}
                        onChange={(e) => setData('client_id', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                    />
                </Field>

                <Field label="Client-Secret" error={errors.client_secret}>
                    <input
                        type="password"
                        autoComplete="new-password"
                        value={data.client_secret}
                        onChange={(e) => setData('client_secret', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                    />
                </Field>

                <Field label="Redirect-URI" error={errors.redirect_uri}>
                    <input
                        type="url"
                        value={data.redirect_uri}
                        onChange={(e) => setData('redirect_uri', e.target.value)}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                    />
                </Field>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-50"
                >
                    Speichern und Installation abschließen
                </button>
            </form>
        </InstallerLayout>
    );
}

function Field({ label, error, children }) {
    return (
        <div>
            <label className="block text-sm font-medium text-gray-700">{label}</label>
            {children}
            {error && <p className="mt-1 text-sm text-red-600">{error}</p>}
        </div>
    );
}
