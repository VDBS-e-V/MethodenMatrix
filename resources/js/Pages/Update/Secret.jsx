import { Head, useForm } from '@inertiajs/react';
import UpdateLayout from '@/Layouts/UpdateLayout';
import Input from '@/Components/Forms/Input';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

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
                <Alert variant="error" className="mt-4">
                    {error}
                </Alert>
            )}

            <form onSubmit={submit} className="mt-6 space-y-4">
                <Input
                    name="secret"
                    id="secret"
                    label="Update-Geheimnis"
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
        </UpdateLayout>
    );
}
