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

function formatDateTime(isoString) {
    if (!isoString) {
        return 'noch keine Sicherung vorhanden';
    }

    return new Date(isoString).toLocaleString('de-DE');
}

/**
 * Technische Kurzübersicht und Aktionen des Browser-Update-Assistenten
 * (M08): Version, PHP-Version, freier Speicherplatz, Datenbankstatus,
 * letzte Datensicherung, Wartungsmodus, ausstehende Migrationen,
 * technische Systemprüfung (PHP-Erweiterungen/Schreibrechte, dieselbe
 * Prüfung wie der Installer - app/Support/Installer/EnvironmentChecker),
 * letzte Systemprotokoll-Einträge.
 */
export default function Dashboard({
    version,
    phpVersion,
    maintenanceMode,
    migrateError,
    pendingMigrations,
    diskFreeBytes,
    databaseOk,
    environmentChecks,
    lastBackupAt,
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

            <details className="rounded-md border border-gray-200 bg-gray-50 p-3 text-sm">
                <summary className="cursor-pointer font-semibold text-gray-900">
                    Kurzhilfe: Wie funktioniert dieser Assistent?
                </summary>
                <ul className="mt-3 list-disc space-y-2 pl-5 text-gray-700">
                    <li>
                        <strong>Ausstehende Migrationen</strong> gleichen die Datenbankstruktur mit der
                        installierten Version ab - nach dem Einspielen eines neuen Pakets meist nötig.
                    </li>
                    <li>
                        <strong>Signiertes Release-Paket einspielen</strong> ersetzt Programmdateien durch
                        eine neue Version. Nur offiziell signierte Pakete (ZIP + <code className="rounded bg-gray-100 px-1">.sig</code>)
                        werden akzeptiert; bei ungültiger Signatur passiert nichts.
                    </li>
                    <li>
                        <strong>Datensicherung</strong> lädt eine ZIP-Datei mit allen Daten herunter -
                        sollte regelmäßig gemacht werden, insbesondere vor jedem Update.
                    </li>
                    <li>
                        <strong>Wiederherstellung</strong> ersetzt alle aktuellen Daten durch eine zuvor
                        heruntergeladene Sicherung. Nicht rückgängig zu machen - im Zweifel vorher eine
                        aktuelle Sicherung herunterladen.
                    </li>
                    <li>
                        Schlägt ein Update oder eine Wiederherstellung fehl, bleibt der Wartungsmodus aus
                        Sicherheitsgründen aktiv (kein automatisches Zurückrollen). In diesem Fall den
                        Projektverantwortlichen informieren, bevor etwas anderes versucht wird - siehe
                        docs/BETRIEB.md.
                    </li>
                </ul>
            </details>

            <dl className="mt-6 grid grid-cols-2 gap-4 text-sm">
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
                <div>
                    <dt className="font-medium text-gray-500">Datenbankverbindung</dt>
                    <dd className={`mt-1 font-semibold ${databaseOk ? 'text-success' : 'text-error'}`}>
                        {databaseOk ? 'erreichbar' : 'nicht erreichbar'}
                    </dd>
                </div>
                <div>
                    <dt className="font-medium text-gray-500">Letzte Datensicherung</dt>
                    <dd className="mt-1 text-gray-900">{formatDateTime(lastBackupAt)}</dd>
                </div>
            </dl>

            <div className="mt-6 border-t border-gray-200 pt-6">
                <h2 className="text-sm font-semibold text-gray-900">Technische Systemprüfung</h2>
                <p className="mt-2 text-sm text-gray-600">
                    Dieselbe Prüfung wie beim ursprünglichen Installer (PHP-Version, benötigte
                    Erweiterungen, Schreibrechte) - hilfreich z. B. nach einem Hosting-Wechsel oder wenn
                    ein Update unerwartet fehlschlägt.
                </p>
                <ul className="mt-3 divide-y divide-gray-100 rounded-md border border-gray-200">
                    {environmentChecks.map((check) => (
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
                                        ? 'shrink-0 font-semibold text-success'
                                        : check.critical
                                          ? 'shrink-0 font-semibold text-error'
                                          : 'shrink-0 font-semibold text-warning-text'
                                }
                            >
                                {check.passed ? 'OK' : check.critical ? 'Fehlt' : 'Fehlt (optional)'}
                            </span>
                        </li>
                    ))}
                </ul>
            </div>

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
