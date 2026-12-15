import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';
import Input from '@/Components/Forms/Input';
import Button from '@/Components/Forms/Button';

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
                <p className="mt-4 rounded border border-error bg-error-soft px-3 py-2 text-sm text-error">
                    {error}
                </p>
            )}

            <form onSubmit={submit} className="mt-6 space-y-4">
                <Input
                    name="secret"
                    id="secret"
                    label="Setup-Geheimnis"
                    autoComplete="off"
                    value={data.secret}
                    onChange={(e) => setData('secret', e.target.value)}
                    error={errors.secret}
                    controlClassName="font-mono"
                />

                <Button type="submit" variant="primary" full disabled={processing}>
                    Weiter
                </Button>
            </form>
        </InstallerLayout>
    );
}
