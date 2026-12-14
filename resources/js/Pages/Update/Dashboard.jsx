import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import UpdateLayout from '@/Layouts/UpdateLayout';

function formatBytes(bytes) {
    if (bytes === null || bytes === undefined) {
        return 'unbekannt';
    }

    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let value = bytes;
    let unitIndex = 0;

    while (value >= 1024 && unitIndex < units.length - 1) {
        value /= 1024;
        unitIndex += 1;
    }

    return `${value.toFixed(1)} ${units[unitIndex]}`;
}

/**
 * Technische Kurzübersicht und Aktionen des Browser-Update-Assistenten
 * (M08): Version, PHP-Version, freier Speicherplatz, Wartungsmodus,
 * ausstehende Migrationen, letzte Systemprotokoll-Einträge.
 */
export default function Dashboard({
    version,
    phpVersion,
    maintenanceMode,
    migrateError,
    pendingMigrations,
    diskFreeBytes,
    recentLog,
    packageError,
    packageSuccess,
    restoreError,
    restoreSuccess,
}) {
    const [packageFile, setPackageFile] = useState(null);
    const [signatureFile, setSignatureFile] = useState(null);
    const [uploading, setUploading] = useState(false);
    const [backupFile, setBackupFile] = useState(null);
    const [restoring, setRestoring] = useState(false);

    function runMigrations() {
        router.post('/update/migrations/run');
    }

    function toggleMaintenance() {
        router.post(maintenanceMode ? '/update/maintenance/disable' : '/update/maintenance/enable');
    }

    function uploadPackage(event) {
        event.preventDefault();

        if (!packageFile || !signatureFile) {
            return;
        }

        const formData = new FormData();
        formData.append('package', packageFile);
        formData.append('signature', signatureFile);

        setUploading(true);
        router.post('/update/paket', formData, {
            forceFormData: true,
            onFinish: () => setUploading(false),
        });
    }

    function restoreBackup(event) {
        event.preventDefault();

        if (!backupFile) {
            return;
        }

        if (
            !window.confirm(
                'Dies ersetzt ALLE Methoden, Referenzdaten und Anhänge durch den Stand der Sicherung und kann nicht rückgängig gemacht werden. Vorher eine aktuelle Sicherung heruntergeladen? Fortfahren?'
            )
        ) {
            return;
        }

        const formData = new FormData();
        formData.append('backup', backupFile);

        setRestoring(true);
        router.post('/update/wiederherstellung', formData, {
            forceFormData: true,
            onFinish: () => setRestoring(false),
        });
    }

    return (
        <UpdateLayout>
            <Head title="Update-Assistent – Übersicht" />

            <dl className="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <dt className="font-medium text-gray-500">Version</dt>
                    <dd className="mt-1 text-gray-900">{version}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-500">PHP-Version</dt>
                    <dd className="mt-1 text-gray-900">{phpVersion}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-500">Freier Speicherplatz</dt>
                    <dd className="mt-1 text-gray-900">{formatBytes(diskFreeBytes)}</dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-500">Wartungsmodus</dt>
                    <dd className="mt-1 text-gray-900">{maintenanceMode ? 'aktiv' : 'inaktiv'}</dd>
                </div>
            </dl>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Ausstehende Migrationen</h2>
                {migrateError && (
                    <p className="mt-2 rounded border border-error bg-error-soft px-3 py-2 text-sm text-error">
                        {migrateError}
                    </p>
                )}
                {pendingMigrations.length === 0 ? (
                    <p className="mt-2 text-sm text-gray-600">Keine – die Datenbank ist auf dem aktuellen Stand.</p>
                ) : (
                    <>
                        <ul className="mt-2 list-disc space-y-1 pl-5 text-sm text-gray-700">
                            {pendingMigrations.map((name) => (
                                <li key={name} className="font-mono">
                                    {name}
                                </li>
                            ))}
                        </ul>
                        <button
                            type="button"
                            onClick={runMigrations}
                            className="mt-4 rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark"
                        >
                            {pendingMigrations.length} Migration(en) jetzt ausführen
                        </button>
                    </>
                )}
            </div>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Wartungsmodus</h2>
                <p className="mt-2 text-sm text-gray-600">
                    {maintenanceMode
                        ? 'Die Anwendung ist derzeit für reguläre Besucher gesperrt.'
                        : 'Die Anwendung läuft derzeit normal.'}
                    {' '}
                    Beim Aktivieren wird dieser Browser kurz zur Startseite
                    weitergeleitet (Laravels dokumentierter Geheimnis-Bypass) –
                    bitte anschließend einmal zurück zu{' '}
                    <code className="rounded bg-gray-100 px-1 py-0.5 text-xs">/update/dashboard</code>{' '}
                    navigieren.
                </p>
                <button
                    type="button"
                    onClick={toggleMaintenance}
                    className="mt-4 rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Wartungsmodus {maintenanceMode ? 'deaktivieren' : 'aktivieren'}
                </button>
            </div>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Signiertes Release-Paket einspielen</h2>
                <p className="mt-2 text-sm text-gray-600">
                    ZIP-Paket und die dazugehörige Signaturdatei (<code className="rounded bg-gray-100 px-1 py-0.5 text-xs">*.zip.sig</code>)
                    aus dem GitHub-Release hochladen. Bei ungültiger Signatur wird nichts verändert.
                </p>
                {packageError && (
                    <p className="mt-2 rounded border border-error bg-error-soft px-3 py-2 text-sm text-error">
                        {packageError}
                    </p>
                )}
                {packageSuccess && (
                    <p className="mt-2 rounded border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {packageSuccess}
                    </p>
                )}
                <form onSubmit={uploadPackage} className="mt-4 space-y-3">
                    <div>
                        <label className="block text-sm font-medium text-gray-700" htmlFor="package-file">
                            Release-Paket (.zip)
                        </label>
                        <input
                            id="package-file"
                            type="file"
                            accept=".zip"
                            onChange={(event) => setPackageFile(event.target.files?.[0] ?? null)}
                            className="mt-1 block w-full text-sm"
                        />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700" htmlFor="signature-file">
                            Signaturdatei (.sig)
                        </label>
                        <input
                            id="signature-file"
                            type="file"
                            accept=".sig"
                            onChange={(event) => setSignatureFile(event.target.files?.[0] ?? null)}
                            className="mt-1 block w-full text-sm"
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={!packageFile || !signatureFile || uploading}
                        className="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {uploading ? 'Wird eingespielt …' : 'Paket einspielen'}
                    </button>
                </form>
            </div>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Datensicherung</h2>
                <p className="mt-2 text-sm text-gray-600">
                    Eine ZIP-Datei mit allen Methoden, Referenzdaten und Anhängen (inklusive aller noch
                    vorhandenen historischen Stände) herunterladen.
                </p>
                <a
                    href="/update/sicherung"
                    className="mt-4 inline-block rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Datensicherung jetzt herunterladen
                </a>
            </div>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Wiederherstellung</h2>
                <p className="mt-2 text-sm text-gray-600">
                    Ersetzt ALLE Methoden, Referenzdaten und Anhänge durch den Stand einer zuvor
                    heruntergeladenen Sicherungsdatei. Nicht rückgängig zu machen.
                </p>
                {restoreError && (
                    <p className="mt-2 rounded border border-error bg-error-soft px-3 py-2 text-sm text-error">
                        {restoreError}
                    </p>
                )}
                {restoreSuccess && (
                    <p className="mt-2 rounded border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-900">
                        {restoreSuccess}
                    </p>
                )}
                <form onSubmit={restoreBackup} className="mt-4 space-y-3">
                    <div>
                        <label className="block text-sm font-medium text-gray-700" htmlFor="backup-file">
                            Sicherungsdatei (.zip)
                        </label>
                        <input
                            id="backup-file"
                            type="file"
                            accept=".zip"
                            onChange={(event) => setBackupFile(event.target.files?.[0] ?? null)}
                            className="mt-1 block w-full text-sm"
                        />
                    </div>
                    <button
                        type="submit"
                        disabled={!backupFile || restoring}
                        className="rounded-md border border-error px-4 py-2 text-sm font-semibold text-error hover:bg-error-soft disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {restoring ? 'Wird wiederhergestellt …' : 'Wiederherstellen'}
                    </button>
                </form>
            </div>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Letzte Systemprotokoll-Einträge</h2>
                {recentLog.length === 0 ? (
                    <p className="mt-2 text-sm text-gray-600">Noch keine Einträge.</p>
                ) : (
                    <ul className="mt-2 space-y-1 text-sm text-gray-700">
                        {recentLog.map((entry, index) => (
                            <li key={index} className="flex gap-2">
                                <span className="shrink-0 font-mono text-xs text-gray-400">{entry.createdAt}</span>
                                <span
                                    className={
                                        entry.level === 'error'
                                            ? 'font-semibold text-error'
                                            : entry.level === 'warning'
                                              ? 'font-semibold text-warning-text'
                                              : 'text-gray-700'
                                    }
                                >
                                    {entry.message}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </UpdateLayout>
    );
}
