import { Head, Link } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

function formatDateTime(value) {
    return new Date(value).toLocaleString('de-DE', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/**
 * Laravels Standard-Paginator liefert "&laquo; Previous"/"Next &raquo;"
 * (keine deutsche Sprachdatei im Projekt, siehe andere Seiten - UI-Texte
 * stehen überall direkt auf Deutsch im Code, nicht über Laravels
 * Übersetzungssystem). Übersetzt nur diese beiden festen Spezial-Labels,
 * damit keine rohen HTML-Entities im Markup landen und kein
 * `dangerouslySetInnerHTML` nötig ist; Seitenzahlen bleiben Klartext.
 */
function paginationLabel(label) {
    if (label.includes('Previous')) return '‹ Zurück';
    if (label.includes('Next')) return 'Weiter ›';

    return label;
}

/**
 * F-08 Import-Historie/Protokoll (M09 Baustein 6): schreibgeschützte,
 * paginierte Übersicht aller bestätigten Importläufe, neueste zuerst.
 * `entries` ist Laravels Standard-Paginator-Shape
 * (`ImportBatchLog::query()->paginate()`).
 */
export default function ImportHistorie({ entries }) {
    const rows = entries.data;

    return (
        <PublicLayout>
            <Head title="Importhistorie" />
            <AdminTabs />
            <h1 className="inline-block"><Highlight>Importhistorie</Highlight></h1>
            <p className="mt-2 max-w-2xl text-sm text-gray-600">
                Protokoll aller bestätigten Importläufe (Zusammenfassung je Lauf, keine Einzelzeilen). Abgebrochene
                oder verworfene Vorschauen erscheinen hier nicht, da sie keine Methoden angelegt haben.
            </p>

            {rows.length === 0 ? (
                <p className="mt-6 text-sm text-gray-500">Bisher wurde noch kein Import bestätigt.</p>
            ) : (
                <div className="vdbs-table-wrap mt-6">
                    <table className="vdbs-table vdbs-table--zebra">
                        <thead>
                            <tr>
                                <th scope="col">Zeitpunkt</th>
                                <th scope="col">Datei</th>
                                <th scope="col">Zeilen</th>
                                <th scope="col">Importiert</th>
                                <th scope="col">Übersprungen</th>
                                <th scope="col">Neue Workshop-Reihen</th>
                                <th scope="col">Neue Schlagwörter</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((entry) => (
                                <tr key={entry.id}>
                                    <td>{formatDateTime(entry.created_at)}</td>
                                    <td>{entry.original_filename ?? '–'}</td>
                                    <td>{entry.total_rows}</td>
                                    <td>{entry.imported_count}</td>
                                    <td>{entry.skipped_count}</td>
                                    <td>{entry.created_workshop_series_count}</td>
                                    <td>{entry.created_tags_count}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {entries.last_page > 1 && (
                <nav className="vdbs-pagination mt-4" aria-label="Seiten der Importhistorie">
                    <p className="vdbs-pagination__summary">
                        {entries.from}–{entries.to} von {entries.total}
                    </p>
                    <ul className="vdbs-pagination__list">
                        {entries.links.map((link, index) => (
                            <li key={`${link.label}-${index}`}>
                                {link.url === null ? (
                                    <span className="vdbs-pagination__link vdbs-pagination__link--disabled" aria-hidden="true">
                                        {paginationLabel(link.label)}
                                    </span>
                                ) : (
                                    <Link
                                        href={link.url}
                                        className="vdbs-pagination__link"
                                        aria-current={link.active ? 'page' : undefined}
                                        preserveScroll
                                    >
                                        {paginationLabel(link.label)}
                                    </Link>
                                )}
                            </li>
                        ))}
                    </ul>
                </nav>
            )}
        </PublicLayout>
    );
}
