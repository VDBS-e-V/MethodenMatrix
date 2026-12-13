import { Head, useForm } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';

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
                <p className="mb-4 rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {error}
                </p>
            )}

            <form onSubmit={submit} className="space-y-6">
                <fieldset className="space-y-4">
                    <legend className="text-sm font-semibold text-gray-800">Anwendung</legend>

                    <Field label="Anwendungs-URL" error={errors.app_url}>
                        <input
                            type="url"
                            value={data.app_url}
                            onChange={(e) => setData('app_url', e.target.value)}
                            placeholder="https://methodenmatrix.beispiel-verein.de"
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                        />
                    </Field>

                    <label className="flex items-center gap-2 text-sm text-gray-700">
                        <input
                            type="checkbox"
                            checked={data.production}
                            onChange={(e) => setData('production', e.target.checked)}
                            className="rounded border-gray-300 text-brand focus:ring-brand"
                        />
                        Produktivmodus (deaktiviert Debug-Ausgaben)
                    </label>
                </fieldset>

                <fieldset className="space-y-4">
                    <legend className="text-sm font-semibold text-gray-800">Datenbank (MySQL/MariaDB)</legend>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div className="sm:col-span-2">
                            <Field label="Host" error={errors.db_host}>
                                <input
                                    type="text"
                                    value={data.db_host}
                                    onChange={(e) => setData('db_host', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                                />
                            </Field>
                        </div>
                        <Field label="Port" error={errors.db_port}>
                            <input
                                type="number"
                                value={data.db_port}
                                onChange={(e) => setData('db_port', e.target.value)}
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                            />
                        </Field>
                    </div>

                    <Field label="Datenbankname" error={errors.db_database}>
                        <input
                            type="text"
                            value={data.db_database}
                            onChange={(e) => setData('db_database', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                        />
                    </Field>

                    <Field label="Benutzername" error={errors.db_username}>
                        <input
                            type="text"
                            value={data.db_username}
                            onChange={(e) => setData('db_username', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                        />
                    </Field>

                    <Field label="Passwort" error={errors.db_password}>
                        <input
                            type="password"
                            autoComplete="new-password"
                            value={data.db_password}
                            onChange={(e) => setData('db_password', e.target.value)}
                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand focus:ring-brand"
                        />
                    </Field>
                </fieldset>

                <button
                    type="submit"
                    disabled={processing}
                    className="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark disabled:opacity-50"
                >
                    Verbindung testen und speichern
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
