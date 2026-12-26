import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Highlight from '@/Components/Highlight';
import SearchField from '@/Components/Forms/SearchField';
import Button from '@/Components/Forms/Button';
import EmptyState from '@/Components/EmptyState';
import { IconSlidersHorizontal } from '@/Components/Forms/icons';

/**
 * F-01 Startseite (M05, PROJECT_SPEC.md Abschnitt 2). Ursprünglich die
 * einfache authentifizierte Zwischenseite aus M02 - Props `name`,
 * `roles`, `qualifications`, `contentAccess` bleiben unverändert
 * (siehe `tests/Feature/Auth/LoginTest.php`), ergänzt um die
 * eigentlichen Startseiteninhalte: große Suche, Workshop-Reihen und
 * Phasen als Kacheln (`HomepagePreferenceService`). Die Kacheln nutzen
 * die Komponenten `.vdbs-quick-links__list`/`.vdbs-quick-link__link`
 * (einheitlicher Markenakzent statt einer Farbe je Eintrag - die
 * frühere Gruppenfarben-Rotation gehört nicht zum neuen Corporate
 * Design, siehe docs/DECISIONS.md, 2026-12-19).
 *
 * Die Ein-/Ausblend- und Sortiermöglichkeit war ursprünglich inline über
 * einen "Startseite anpassen"-Umschalter eingebettet; sie ist seither
 * Teil der Nutzereinstellungen (`/nutzereinstellungen`,
 * `Account/Settings.jsx`) - das Dashboard verlinkt dorthin, siehe
 * docs/DECISIONS.md.
 */
export default function Dashboard({ name, roles, qualifications, contentAccess, phases, workshopSeries }) {
    const [query, setQuery] = useState('');

    function search(event) {
        event.preventDefault();
        router.get('/suche', query ? { q: query } : {});
    }

    return (
        <PublicLayout>
            <Head title="Startseite" />
            <div className="mx-auto max-w-4xl py-8">
                <h1 className="inline-block">
                    <Highlight>Willkommen{name ? `, ${name}` : ''}</Highlight>
                </h1>

                <form onSubmit={search} className="mt-6 flex items-center gap-2">
                    <div className="flex-1">
                        <SearchField
                            id="field-dashboard-search"
                            label="Methoden durchsuchen"
                            size="l"
                            value={query}
                            onChange={(event) => setQuery(event.target.value)}
                            placeholder="Methoden durchsuchen…"
                            // `.vdbs-search` bringt serienmäßig einen unteren
                            // Rand mit (für den Normalfall: Suchfeld allein
                            // über Inhalt). Hier steht daneben zusätzlich der
                            // "Erweiterte Suche"-Knopf in dergleichen
                            // Flex-Zeile (`items-center`) - der Rand zählt
                            // dort bei der Kreuzachsen-Ausrichtung mit und
                            // schiebt das Suchfeld sichtbar nach oben aus der
                            // Reihe. className überschreibt ihn hier auf 0;
                            // der Abstand nach unten kommt stattdessen vom
                            // `<form>` selbst.
                            className="mb-0"
                        />
                    </div>
                    <Link
                        href="/suche"
                        title="Erweiterte Suche"
                        aria-label="Erweiterte Suche"
                        className="vdbs-btn vdbs-btn--tertiary vdbs-btn--form-outline vdbs-btn--size-l vdbs-btn--icon-only"
                    >
                        <IconSlidersHorizontal />
                    </Link>
                </form>

                {contentAccess !== 'none' && (
                    <>
                        <div className="mt-10 flex items-center justify-between">
                            <h2 className="text-lg font-semibold text-gray-900">Workshop-Reihen</h2>
                            <Link href="/nutzereinstellungen" className="text-sm text-gray-700 hover:underline">
                                Startseite anpassen
                            </Link>
                        </div>

                        {workshopSeries.length === 0 ? (
                            <EmptyState
                                className="mt-3"
                                message="Noch keine Workshop-Reihen für die Startseite ausgewählt."
                                ctaLabel="Workshop-Reihen auswählen"
                                ctaHref="/nutzereinstellungen"
                            />
                        ) : (
                            <ul className="vdbs-quick-links__list mt-3">
                                {workshopSeries.map((series) => (
                                    <li key={series.id}>
                                        <Link href={`/workshop-reihen/${series.id}`} className="vdbs-quick-link__link">
                                            <span className="vdbs-quick-link__label">
                                                {series.name}
                                                {series.recommended && <span className="ml-2 text-xs opacity-75">★ empfohlen</span>}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <h2 className="mt-10 text-lg font-semibold text-gray-900">Phasen</h2>

                        {phases.length === 0 ? (
                            <EmptyState
                                className="mt-3"
                                message="Noch keine Phasen für die Startseite ausgewählt."
                                ctaLabel="Phasen auswählen"
                                ctaHref="/nutzereinstellungen"
                            />
                        ) : (
                            <ul className="vdbs-quick-links__list mt-3">
                                {phases.map((phase) => (
                                    <li key={phase.id}>
                                        <Link href={`/suche?phase_ids[]=${phase.id}`} className="vdbs-quick-link__link">
                                            <span className="vdbs-quick-link__label">{phase.name}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </>
                )}

                <dl className="mt-12 space-y-4 text-sm text-gray-700">
                    <div>
                        <dt className="font-medium text-gray-900">Rollen</dt>
                        <dd className="mt-1">{roles.length > 0 ? roles.join(', ') : 'keine'}</dd>
                    </div>
                    <div>
                        <dt className="font-medium text-gray-900">Qualifikationen</dt>
                        <dd className="mt-1">{qualifications.length > 0 ? qualifications.join(', ') : 'keine'}</dd>
                    </div>
                    <div>
                        <dt className="font-medium text-gray-900">Inhaltsrecht</dt>
                        <dd className="mt-1">{contentAccess}</dd>
                    </div>
                </dl>

                <Button variant="secondary" className="mt-8" onClick={() => router.post('/logout')}>
                    Abmelden
                </Button>
            </div>
        </PublicLayout>
    );
}
