import { Head, Link, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Button from '@/Components/Forms/Button';
import { IconFileText, IconDownload } from '@/Components/Forms/icons';

function durationLabel(method) {
    if (!method.durationMinMinutes) return '–';
    if (method.durationMinMinutes === method.durationMaxMinutes) {
        return `${method.durationMinMinutes} Minuten`;
    }
    return `${method.durationMinMinutes}–${method.durationMaxMinutes} Minuten`;
}

function groupSizeLabel(method) {
    if (!method.groupSizeMin) return '–';
    if (method.groupSizeNoMax) return `ab ${method.groupSizeMin} Personen`;
    return `${method.groupSizeMin}–${method.groupSizeMax} Personen`;
}

function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

const LOCATION_LABELS = { indoor: 'Drinnen', outdoor: 'Draußen', both: 'Beides' };

function locationLabel(method) {
    return LOCATION_LABELS[method.location] ?? '–';
}

/**
 * VDBS-Kartendesign (docs/DECISIONS.md, 2026-12-18): Seitenkopf
 * (`vdbs-page-header`) und Anhänge als Download-Karten (`vdbs-download`)
 * statt der vorherigen, rohen Tailwind-Auszeichnung - analog zur bereits
 * umgestellten Suche/Verwaltung. Rein optisch, keine Verhaltensänderung.
 *
 * Kennzahlen (Dauer, Gruppengröße, Sozialform, Phase, ...) als Chips
 * statt der vorherigen, viel vertikalen Platz einnehmenden
 * Inline-Detailliste mit Trennlinien je Zeile (Rückmeldung
 * 2026-12-25, siehe docs/DECISIONS.md) - nutzt dieselbe
 * `vdbs-badge`-Komponente wie die Schlagwörter weiter unten auf dieser
 * Seite, mit "Label: Wert" als Chip-Text statt reinem Marken-/Kategorie-
 * Namen.
 */
function MetaChip({ label, value }) {
    return (
        <span className="vdbs-badge">
            <span className="font-normal text-gray-500">{label}:</span>&nbsp;{value}
        </span>
    );
}

function AttachmentDownload({ attachment }) {
    return (
        <article className="vdbs-download">
            <span className="vdbs-download__icon" aria-hidden="true">
                <IconFileText width={28} height={28} />
            </span>
            <div className="vdbs-download__body">
                <h3 className="vdbs-download__title">
                    <a className="vdbs-download__link" href={attachment.downloadUrl} download>
                        {attachment.displayName}
                    </a>
                </h3>
                <p className="vdbs-download__meta" aria-hidden="true">{formatBytes(attachment.sizeBytes)}</p>
            </div>
            <span className="vdbs-download__arrow" aria-hidden="true">
                <IconDownload width={20} height={20} />
            </span>
        </article>
    );
}

/**
 * F-03 Detailseite (M03), seit M06 ergaenzt um F-06 (PDF-Download,
 * prominent neben dem Titel, PROJECT_SPEC.md Abschnitt 4: "Titel oben,
 * PDF-Download prominent daneben") und F-07 (Anhaenge, nur Download).
 * Zuordnung zu Workshop-Reihen (F-09) auf dieser Seite bleibt eine
 * eigene, kleinere, bereits in docs/PROGRESS.md vorgemerkte Ergaenzung.
 */
export default function MethodsShow({ method, canManage }) {
    return (
        <PublicLayout>
            <Head title={method.title || 'Methode'} />
            <header className="vdbs-page-header">
                <div className="vdbs-page-header__main">
                    <div className="vdbs-page-header__text">
                        <h1 className="vdbs-page-header__title">{method.title}</h1>
                        {method.shortDescription && (
                            <p className="vdbs-page-header__lead">{method.shortDescription}</p>
                        )}
                    </div>
                    <div className="vdbs-page-header__actions">
                        <a
                            href={`/methoden/${method.methodId}/pdf`}
                            target="_blank"
                            rel="noreferrer"
                            className="vdbs-btn vdbs-btn--primary vdbs-btn--form-solid vdbs-btn--size-m"
                        >
                            <span className="vdbs-btn__label">Als PDF</span>
                        </a>
                        <a
                            href={`/export/methoden/${method.methodId}/word`}
                            className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m"
                        >
                            <span className="vdbs-btn__label">Als Word</span>
                        </a>
                        {canManage && (
                            <>
                                <Link
                                    href={`/methoden/${method.methodId}/bearbeiten`}
                                    className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m"
                                >
                                    <span className="vdbs-btn__label">Bearbeiten</span>
                                </Link>
                                <Button
                                    variant="secondary"
                                    type="button"
                                    onClick={() => router.post(`/methoden/${method.methodId}/duplizieren`)}
                                >
                                    Duplizieren
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </header>

            <div className="mt-6 flex flex-wrap gap-2">
                <MetaChip label="Dauer" value={durationLabel(method)} />
                <MetaChip label="Gruppengröße" value={groupSizeLabel(method)} />
                <MetaChip label="Sozialform" value={method.socialFormNames.join(', ') || '–'} />
                <MetaChip label="Phase" value={method.phase || '–'} />
                {method.methodType && <MetaChip label="Methodentyp" value={method.methodType} />}
                {method.location && <MetaChip label="Durchführungsort" value={locationLabel(method)} />}
            </div>

            {method.tagNames?.length > 0 && (
                <div className="mt-4 flex flex-wrap gap-2">
                    {method.tagNames.map((name) => (
                        <span key={name} className="vdbs-badge">{name}</span>
                    ))}
                </div>
            )}

            <div className="mt-8">
                <h2 className="text-lg font-semibold text-gray-900">Material</h2>
                {method.materialNotRequired ? (
                    <p className="mt-2 text-sm text-gray-500">Kein Material erforderlich.</p>
                ) : (
                    <div
                        className="richtext mt-2 text-sm text-gray-800"
                        dangerouslySetInnerHTML={{ __html: method.materialHtml }}
                    />
                )}
            </div>

            <div className="mt-8">
                <h2 className="text-lg font-semibold text-gray-900">Durchführung</h2>
                <div
                    className="richtext mt-2 text-sm text-gray-800"
                    dangerouslySetInnerHTML={{ __html: method.durchfuehrungHtml }}
                />
            </div>

            {method.attachments?.length > 0 && (
                <div className="mt-8">
                    <h2 className="text-lg font-semibold text-gray-900">Anhänge</h2>
                    <div className="mt-3 grid gap-3 sm:grid-cols-2">
                        {method.attachments.map((attachment) => (
                            <AttachmentDownload key={attachment.id} attachment={attachment} />
                        ))}
                    </div>
                </div>
            )}
        </PublicLayout>
    );
}
