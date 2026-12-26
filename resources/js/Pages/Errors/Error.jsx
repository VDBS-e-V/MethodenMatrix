import { Head, Link } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * Allgemeine Fehlerseite (F-01/M01.3). Eine Seite für alle relevanten
 * HTTP-Statuscodes statt separater Blade-Views; wird von
 * bootstrap/app.php (withExceptions) für 403/404/419/429/500/503
 * gerendert. Zeigt in Produktion keine Stacktraces, Pfade, Schlüssel
 * oder Verbindungsdaten (M01-A07).
 *
 * Nutzt seit 2026-12-26 das bereits 1:1 aus dem Vereinsportal
 * übernommene, bislang aber unbenutzte `.vdbs-error-page`-Markenelement
 * (resources/css/vdbs/components/feedback/error-page.css) statt einer
 * eigenen Minimalgestaltung - Titel in NeulandFont/`--font-size-display`
 * ist hier (anders als die regulären Seitentitel) von vornherein als
 * Hero-/Kampagnengröße vorgesehen, siehe docs/DECISIONS.md zur
 * NeulandFont-Einschränkung. `tone` steuert den Akzent (linker Rand,
 * große Hintergrundnummer) nach Schwere: `info` für "nicht gefunden"
 * (kein echter Fehlerzustand), `warning` für selbst behebbare Fälle
 * (Sitzung abgelaufen, zu viele Anfragen), `danger` für echte
 * Zugriffs-/Serverfehler.
 */
const CONTENT = {
    403: {
        tone: 'danger',
        title: 'Kein Zugriff',
        lead: 'Für diese Seite fehlt die Berechtigung.',
        support: 'Bei Fragen dazu bitte die Verwaltung des VDBS-Vereinsportals kontaktieren.',
    },
    404: {
        tone: 'info',
        title: 'Seite nicht gefunden',
        lead: 'Die aufgerufene Seite existiert nicht oder wurde verschoben.',
        support: 'Bitte die Adresse prüfen oder über die Startseite neu starten.',
    },
    419: {
        tone: 'warning',
        title: 'Sitzung abgelaufen',
        lead: 'Die Sitzung ist aus Sicherheitsgründen abgelaufen.',
        support: 'Die Seite neu laden und bei Bedarf erneut anmelden.',
        showReload: true,
    },
    429: {
        tone: 'warning',
        title: 'Zu viele Anfragen',
        lead: 'Es wurden zu viele Anfragen in kurzer Zeit gestellt.',
        support: 'Bitte kurz warten und die Seite danach erneut aufrufen.',
    },
    500: {
        tone: 'danger',
        title: 'Unerwarteter Fehler',
        lead: 'Es ist ein unerwarteter Fehler aufgetreten.',
        support: 'Das Problem liegt nicht an einer falschen Eingabe. Bitte später erneut versuchen.',
    },
    503: {
        tone: 'danger',
        title: 'Dienst nicht verfügbar',
        lead: 'Der Dienst ist derzeit nicht erreichbar (Wartung oder Störung).',
        support: 'Bitte in Kürze erneut versuchen.',
    },
};

const FALLBACK = {
    tone: 'danger',
    title: 'Fehler',
    lead: 'Es ist ein Fehler aufgetreten.',
    support: 'Bitte später erneut versuchen.',
};

export default function Error({ status }) {
    const { tone, title, lead, support, showReload } = CONTENT[status] ?? FALLBACK;
    const toneClass = tone === 'info' ? '' : ` vdbs-error-page--${tone}`;

    return (
        <PublicLayout>
            <Head title={`Fehler ${status}`} />
            <div className={`vdbs-error-page${toneClass}`}>
                <div className="vdbs-error-page__text">
                    <p className="vdbs-error-page__eyebrow">Fehler {status}</p>
                    <h1 className="vdbs-error-page__title">{title}</h1>
                    <p className="vdbs-error-page__lead">{lead}</p>
                    <p className="vdbs-error-page__support">{support}</p>
                    <div className="vdbs-error-page__actions">
                        <Link href="/" className="vdbs-btn vdbs-btn--primary vdbs-btn--form-solid vdbs-btn--size-m">
                            Zurück zur Startseite
                        </Link>
                        {showReload && (
                            <button
                                type="button"
                                onClick={() => window.location.reload()}
                                className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m"
                            >
                                Seite neu laden
                            </button>
                        )}
                    </div>
                </div>
                <p className="vdbs-error-page__code" data-code={status} aria-hidden="true" />
            </div>
        </PublicLayout>
    );
}
