import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';
import Input from '@/Components/Forms/Input';
import Checkbox from '@/Components/Forms/Checkbox';
import PasswordInput from '@/Components/Forms/PasswordInput';
import Button from '@/Components/Forms/Button';

/**
 * Schritt 3: Anwendungs-URL und Datenbankverbindung (M01.4). Die
 * Verbindung wird serverseitig vor dem Speichern getestet
 * (docs/ACCEPTANCE_TESTS.md M01-A02); Fehlermeldungen enthalten kein
 * Passwort.
 */
export default function Configuration({ defaults, error }) {
    const { data, setData, post, processing, errors } = useForm({
        app_url: defaults.app_url ?? '',
        production: false,
        db_host: defaults.db_host ?? '',
        db_port: defaults.db_port ?? '3306',
        db_database: defaults.db_database ?? '',
        db_username: defaults.db_username ?? '',
        db_password: '',
    });

    function submit(e) {
        e.preventDefault();
        post('/install/configuration');
    }

    return (
        <InstallerLayout step="configuration">
            <Head title="Installation – Konfiguration" />

            {error && (
                <p className="mb-4 rounded border border-error bg-error-soft px-3 py-2 text-sm text-error">
                    {error}
                </p>
            )}

            <form onSubmit={submit} className="space-y-6">
                <fieldset className="space-y-4">
                    <legend className="text-sm font-semibold text-gray-800">Anwendung</legend>

                    <Input
                        name="app_url"
                        id="field-app-url"
                        label="Anwendungs-URL"
                        type="url"
                        value={data.app_url}
                        onChange={(e) => setData('app_url', e.target.value)}
                        placeholder="https://methodenmatrix.beispiel-verein.de"
                        error={errors.app_url}
                    />

                    <Checkbox
                        id="field-production"
                        label="Produktivmodus (deaktiviert Debug-Ausgaben)"
                        checked={data.production}
                        onChange={(e) => setData('production', e.target.checked)}
                    />
                </fieldset>

                <fieldset className="space-y-4">
                    <legend className="text-sm font-semibold text-gray-800">Datenbank (MySQL/MariaDB)</legend>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div className="sm:col-span-2">
                            <Input
                                name="db_host"
                                id="field-db-host"
                                label="Host"
                                value={data.db_host}
                                onChange={(e) => setData('db_host', e.target.value)}
                                error={errors.db_host}
                            />
                        </div>
                        <Input
                            name="db_port"
                            id="field-db-port"
                            label="Port"
                            type="number"
                            value={data.db_port}
                            onChange={(e) => setData('db_port', e.target.value)}
                            error={errors.db_port}
                        />
                    </div>

                    <Input
                        name="db_database"
                        id="field-db-database"
                        label="Datenbankname"
                        value={data.db_database}
                        onChange={(e) => setData('db_database', e.target.value)}
                        error={errors.db_database}
                    />

                    <Input
                        name="db_username"
                        id="field-db-username"
                        label="Benutzername"
                        value={data.db_username}
                        onChange={(e) => setData('db_username', e.target.value)}
                        error={errors.db_username}
                    />

                    <PasswordInput
                        name="db_password"
                        id="field-db-password"
                        label="Passwort"
                        isNew
                        value={data.db_password}
                        onChange={(e) => setData('db_password', e.target.value)}
                        error={errors.db_password}
                    />
                </fieldset>

                <Button type="submit" variant="primary" full disabled={processing}>
                    Verbindung testen und speichern
                </Button>
            </form>
        </InstallerLayout>
    );
}
