import { Link } from '@inertiajs/react';

/**
 * Leerer Zustand für Listen (z. B. "keine Workshop-Reihen ausgewählt"):
 * gestrichelte Fläche statt reinem Fließtext, optional mit
 * Call-to-Action-Knopf - entweder ein Link (`ctaHref`, z. B. zu den
 * Nutzereinstellungen) oder eine Aktion in derselben Seite (`onCtaClick`,
 * z. B. ein Formular einblenden). Ohne `ctaLabel` nur die Nachricht, für
 * Fälle ohne mögliche Aktion (z. B. fehlende Berechtigung). Ursprünglich
 * lokal in Dashboard.jsx (2026-12-17, docs/DECISIONS.md), hier
 * herausgezogen, damit weitere Listenseiten (hier: WorkshopSeries/Index)
 * denselben Knopfstil statt eigener Varianten verwenden.
 */
export default function EmptyState({ message, ctaLabel, ctaHref, onCtaClick, className = '' }) {
    const ctaClasses = 'vdbs-btn vdbs-btn--tertiary vdbs-btn--form-outline vdbs-btn--size-m shrink-0';
    const hasCta = Boolean(ctaLabel) && (Boolean(ctaHref) || Boolean(onCtaClick));

    return (
        <div
            className={[
                'flex flex-col items-start gap-3 rounded border border-dashed border-gray-300 bg-gray-50 px-5 py-6 sm:flex-row sm:items-center sm:justify-between',
                className,
            ]
                .filter(Boolean)
                .join(' ')}
        >
            <p className="text-sm text-gray-500">{message}</p>
            {hasCta && (ctaHref ? (
                <Link href={ctaHref} className={ctaClasses}>
                    {ctaLabel}
                </Link>
            ) : (
                <button type="button" onClick={onCtaClick} className={ctaClasses}>
                    {ctaLabel}
                </button>
            ))}
        </div>
    );
}
