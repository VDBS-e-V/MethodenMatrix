import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';
import Input from '@/Components/Forms/Input';
import PasswordInput from '@/Components/Forms/PasswordInput';
import Button from '@/Components/Forms/Button';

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
                <Input
                    name="base_url"
                    id="field-portal-base-url"
                    label="Basis-URL des Vereinsportals"
                    type="url"
                    value={data.base_url}
                    onChange={(e) => setData('base_url', e.target.value)}
                    error={errors.base_url}
                />

                <Input
                    name="client_id"
                    id="field-portal-client-id"
                    label="Client-ID"
                    value={data.client_id}
                    onChange={(e) => setData('client_id', e.target.value)}
                    error={errors.client_id}
                />

                <PasswordInput
                    name="client_secret"
                    id="field-portal-client-secret"
                    label="Client-Secret"
                    isNew
                    value={data.client_secret}
                    onChange={(e) => setData('client_secret', e.target.value)}
                    error={errors.client_secret}
                />

                <Input
                    name="redirect_uri"
                    id="field-portal-redirect-uri"
                    label="Redirect-URI"
                    type="url"
                    value={data.redirect_uri}
                    onChange={(e) => setData('redirect_uri', e.target.value)}
                    error={errors.redirect_uri}
                />

                <Button type="submit" variant="primary" full disabled={processing}>
                    Speichern und Installation abschließen
                </Button>
            </form>
        </InstallerLayout>
    );
}
