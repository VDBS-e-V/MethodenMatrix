import { Head, Link } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * Allgemeine Fehlerseite (F-01/M01.3). Eine Seite für alle relevanten
 * HTTP-Statuscodes statt separater Blade-Views; wird von
 * bootstrap/app.php (withExceptions) für 403/404/419/429/500/503
 * gerendert. Zeigt in Produktion keine Stacktraces, Pfade, Schlüssel
 * oder Verbindungsdaten (M01-A07).
 */
const MESSAGES = {
    403: 'Kein Zugriff auf diese Seite.',
    404: 'Diese Seite wurde nicht gefunden.',
    419: 'Die Sitzung ist abgelaufen. Bitte die Seite neu laden.',
    429: 'Zu viele Anfragen. Bitte kurz warten und erneut versuchen.',
    500: 'Es ist ein unerwarteter Fehler aufgetreten.',
    503: 'Der Dienst ist derzeit nicht verfügbar (Wartung oder Störung).',
};

export default function Error({ status }) {
    const message = MESSAGES[status] ?? 'Es ist ein Fehler aufgetreten.';

    return (
        <PublicLayout>
            <Head title={`Fehler ${status}`} />
            <div className="mx-auto max-w-md py-16 text-center">
                <p className="text-sm font-semibold text-brand">Fehler {status}</p>
                <p className="mt-2 text-lg text-gray-700">{message}</p>
                <Link href="/" className="mt-6 inline-block text-sm font-medium text-brand hover:underline">
                    Zurück zur Startseite
                </Link>
            </div>
        </PublicLayout>
    );
}
