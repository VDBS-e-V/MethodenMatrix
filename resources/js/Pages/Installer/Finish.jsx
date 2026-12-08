import { Head, Link } from '@inertiajs/react';
import InstallerLayout from '@/Layouts/InstallerLayout';

/**
 * Schritt 6: Installation abgeschlossen (M01.4). Der Installer ist ab
 * sofort gesperrt (InstallerGate); diese Seite bleibt als rein
 * informativer Abschluss weiterhin erreichbar.
 */
export default function Finish({ homeUrl }) {
    return (
        <InstallerLayout step="finish">
            <Head title="Installation – Abgeschlossen" />
            <p className="text-sm text-gray-700">
                Die Installation wurde erfolgreich abgeschlossen. Der Installer
                ist jetzt gesperrt und kann nicht erneut ausgeführt werden.
            </p>
            <Link
                href={homeUrl}
                className="mt-6 inline-block w-full rounded-md bg-brand px-4 py-2 text-center text-sm font-semibold text-white hover:bg-brand-dark"
            >
                Zur Startseite
            </Link>
        </InstallerLayout>
    );
}
