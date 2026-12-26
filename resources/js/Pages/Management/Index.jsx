import { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import PublicLayout from '@/Layouts/PublicLayout';
import Input from '@/Components/Forms/Input';
import Button from '@/Components/Forms/Button';
import FileInput from '@/Components/Forms/FileInput';
import EmptyState from '@/Components/EmptyState';
import {
    IconBookOpen,
    IconPencil,
    IconSquareKanban,
    IconClock,
    IconFolder,
} from '@/Components/Forms/icons';

/**
 * Kennzahl-Kachel (VDBS-Styleguide "Daten": `.vdbs-stat`, 1:1 aus dem
 * Vereinsportal übernommen, siehe resources/views/components/vdbs/data/stat.blade.php
 * dort). Ersetzt die vorherige, nur mit rohem Tailwind nachgebaute Karte.
 */
function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function StatTile({ label, value, href, icon: Icon }) {
    return (
        <div className="vdbs-stat vdbs-stat--link">
            <dl className="vdbs-stat__body">
                <dt className="vdbs-stat__label">
                    {Icon && <Icon width={18} height={18} />}
                    <Link className="vdbs-stat__link" href={href}>{label}</Link>
                </dt>
                <dd className="vdbs-stat__value">{value}</dd>
            </dl>
        </div>
    );
}

/**
 * F-05 Zentrale Verwaltungsübersicht (M04, PROJECT_SPEC.md Abschnitt 6):
 * "Übersicht mit Anzahl Methoden/sichtbarer Entwürfe/Reihen/Phasen,
 * Schnellaktionen, zuletzt bearbeitet (Vorschlag)." Import- und
 * Betriebs-Unterseiten sind bewusst nicht Teil dieser Übersicht (siehe
 * app/Modules/Management/README.md).
 */
export default function ManagementIndex({ counts, recentlyEdited, attachmentMaxSizeMb, pdfTemplate, wordTemplate }) {
    const { errors } = usePage().props;
    const [maxSizeMb, setMaxSizeMb] = useState(attachmentMaxSizeMb);
    const [templateFile, setTemplateFile] = useState(null);
    const [uploadingTemplate, setUploadingTemplate] = useState(false);
    const [wordTemplateFile, setWordTemplateFile] = useState(null);
    const [uploadingWordTemplate, setUploadingWordTemplate] = useState(false);

    function saveAttachmentLimit(event) {
        event.preventDefault();
        router.put('/verwaltung/anhang-groessenlimit', { max_size_mb: maxSizeMb }, { preserveScroll: true });
    }

    function uploadPdfTemplate(event) {
        event.preventDefault();
        if (!templateFile) return;

        const formData = new FormData();
        formData.append('file', templateFile);

        setUploadingTemplate(true);
        router.post('/verwaltung/pdf-vorlage', formData, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                setUploadingTemplate(false);
                setTemplateFile(null);
            },
        });
    }

    function deletePdfTemplate() {
        router.delete('/verwaltung/pdf-vorlage', { preserveScroll: true });
    }

    function uploadWordTemplate(event) {
        event.preventDefault();
        if (!wordTemplateFile) return;

        const formData = new FormData();
        formData.append('file', wordTemplateFile);

        setUploadingWordTemplate(true);
        router.post('/verwaltung/word-vorlage', formData, {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => {
                setUploadingWordTemplate(false);
                setWordTemplateFile(null);
            },
        });
    }

    function deleteWordTemplate() {
        router.delete('/verwaltung/word-vorlage', { preserveScroll: true });
    }

    return (
        <PublicLayout wide>
            <Head title="Verwaltung" />
            <AdminTabs />

            <div className="flex items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold text-gray-900">Verwaltung</h1>
                <Button variant="primary" onClick={() => router.post('/methoden')}>
                    + Neue Methode
                </Button>
            </div>

            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <StatTile label="Methoden" value={counts.methods} href="/methoden" icon={IconBookOpen} />
                <StatTile label="Entwürfe" value={counts.drafts} href="/methoden/entwuerfe" icon={IconPencil} />
                <StatTile label="Workshop-Reihen" value={counts.workshopSeries} href="/workshop-reihen" icon={IconSquareKanban} />
                <StatTile label="Phasen" value={counts.phases} href="/referenzdaten" icon={IconClock} />
                <StatTile label="Archivierte Methoden" value={counts.archivedMethods} href="/verwaltung/archiv" icon={IconFolder} />
            </div>

            <div className="vdbs-btn-group mt-8">
                <Link href="/methoden/entwuerfe" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Entwürfe verwalten
                </Link>
                <Link href="/workshop-reihen" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Workshop-Reihen verwalten
                </Link>
                <Link href="/referenzdaten" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Phasen &amp; Sozialformen verwalten
                </Link>
                <Link href="/verwaltung/archiv" className="vdbs-btn vdbs-btn--secondary vdbs-btn--form-solid vdbs-btn--size-m">
                    Archivierte Methoden
                </Link>
            </div>

            <div className="vdbs-card mt-10 max-w-xl">
                <div className="vdbs-card__body">
                    <h2 className="vdbs-card__title text-lg font-semibold text-gray-900">Anhänge: Größenlimit</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Maximale Dateigröße je Anhang (PDF/Word/Excel/PowerPoint/Bilder), begrenzt durch das Hosting.
                    </p>
                    <form onSubmit={saveAttachmentLimit} className="mt-3 flex items-end gap-2">
                        <Input
                            name="max_size_mb"
                            id="field-attachment-max-size"
                            label="Maximale Dateigröße je Anhang"
                            labelHidden
                            type="number"
                            min="0.1"
                            max="50"
                            step="0.1"
                            widthChars="5"
                            suffix="MB"
                            className="mb-0"
                            value={maxSizeMb}
                            onChange={(e) => setMaxSizeMb(e.target.value)}
                        />
                        <Button type="submit" variant="secondary">
                            Speichern
                        </Button>
                    </form>
                </div>
            </div>

            <div className="vdbs-card mt-6 max-w-xl">
                <div className="vdbs-card__body">
                    <h2 className="vdbs-card__title text-lg font-semibold text-gray-900">PDF-Vorlage (Deckblatt für Exporte)</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Wird jedem Einzel- und Sammel-PDF-Export als erste Seite(n) vorangestellt (z. B. Briefkopf/Logo).
                    </p>

                    {pdfTemplate ? (
                        <div className="mt-3 flex items-center justify-between gap-3 rounded border border-gray-200 bg-gray-50 p-3 text-sm">
                            <span className="text-gray-800">
                                {pdfTemplate.originalFilename}
                                <span className="ml-2 text-xs text-gray-500">{formatBytes(pdfTemplate.sizeBytes)}</span>
                            </span>
                            <Button type="button" variant="tertiary" onClick={deletePdfTemplate}>
                                Entfernen
                            </Button>
                        </div>
                    ) : (
                        <p className="mt-2 text-sm text-gray-500">Aktuell keine Vorlage hinterlegt.</p>
                    )}

                    <form onSubmit={uploadPdfTemplate} className="mt-3 flex items-end gap-2">
                        <FileInput
                            name="file"
                            id="field-pdf-template"
                            label="PDF-Vorlage hochladen"
                            labelHidden
                            accept="application/pdf"
                            error={errors?.file}
                            onChange={(e) => setTemplateFile(e.target.files?.[0] ?? null)}
                        />
                        <Button type="submit" variant="secondary" disabled={!templateFile || uploadingTemplate}>
                            {pdfTemplate ? 'Ersetzen' : 'Hochladen'}
                        </Button>
                    </form>
                </div>
            </div>

            <div className="vdbs-card mt-6 max-w-xl">
                <div className="vdbs-card__body">
                    <h2 className="vdbs-card__title text-lg font-semibold text-gray-900">Word-Vorlage (Platzhalter für den Word-Export)</h2>
                    <p className="mt-1 text-sm text-gray-600">
                        Eigene .docx-Datei mit Platzhaltern - Sie bestimmen Layout und Position frei in Word, das
                        System setzt beim Export die echten Werte je Methode ein. Ohne hinterlegte Vorlage bleibt das
                        bisherige, fest aufgebaute Layout.
                    </p>

                    <p className="mt-2 text-sm text-gray-600">
                        Enthält die Beispielvorlage bereits alle Platzhalter in einem sinnvollen Layout. Einfach in
                        Word anpassen (Texte/Überschriften/Reihenfolge nach Wunsch ändern, Platzhalter dabei
                        unverändert stehen lassen) und wieder hochladen.
                    </p>
                    <a
                        href="/verwaltung/word-vorlage/beispiel"
                        className="vdbs-btn vdbs-btn--tertiary vdbs-btn--form-outline vdbs-btn--size-s mt-2"
                    >
                        Beispielvorlage herunterladen (.docx)
                    </a>

                    <details className="mt-2 text-sm text-gray-600">
                        <summary className="cursor-pointer font-medium text-gray-700">Verfügbare Platzhalter</summary>
                        <ul className="mt-2 list-disc space-y-1 pl-5">
                            <li><code>{'${titel}'}</code> – Titel</li>
                            <li><code>{'${kurzbeschreibung}'}</code> – Kurzbeschreibung</li>
                            <li><code>{'${phase}'}</code> – Phase</li>
                            <li><code>{'${dauer}'}</code> – Dauer</li>
                            <li><code>{'${gruppengroesse}'}</code> – Gruppengröße</li>
                            <li><code>{'${sozialformen}'}</code> – Sozialformen (kommagetrennt)</li>
                            <li><code>{'${durchfuehrungsort}'}</code> – Durchführungsort</li>
                            <li><code>{'${schlagwoerter}'}</code> – Schlagwörter (kommagetrennt)</li>
                            <li><code>{'${material}'}</code> – Material (reiner Text, Formatierung geht verloren)</li>
                            <li><code>{'${durchfuehrung}'}</code> – Durchführung (reiner Text, Formatierung geht verloren)</li>
                            <li><code>{'${entwurfshinweis}'}</code> – „ENTWURF – nicht veröffentlicht&rdquo; bei einer Entwurfsvorschau, sonst leer</li>
                        </ul>
                        <p className="mt-2">
                            Jeder Platzhalter darf mehrfach, einmal oder gar nicht in der Vorlage vorkommen.
                        </p>
                        <p className="mt-2 font-medium text-gray-700">Wichtig beim Eintippen in Word:</p>
                        <ul className="mt-1 list-disc space-y-1 pl-5">
                            <li>
                                Am besten aus dieser Liste oder der Beispielvorlage kopieren, nicht neu abtippen.
                                Word kann einen Platzhalter beim Tippen unbemerkt in mehrere Textabschnitte
                                aufteilen (z. B. durch Autokorrektur oder einen Formatwechsel mittendrin) - er wird
                                dann nicht erkannt und bleibt unverändert im exportierten Dokument stehen.
                            </li>
                            <li>
                                Tritt das auf: den kompletten Platzhalter markieren, löschen und neu eintippen
                                (am Stück, ohne während des Tippens Formatierung zu ändern).
                            </li>
                            <li>
                                Nach dem Hochladen einmal einen Test-Export einer Methode ziehen und prüfen, ob
                                noch ein <code>{'${...}'}</code>-Text sichtbar ist.
                            </li>
                        </ul>
                    </details>

                    {wordTemplate ? (
                        <div className="mt-3 flex items-center justify-between gap-3 rounded border border-gray-200 bg-gray-50 p-3 text-sm">
                            <span className="text-gray-800">
                                {wordTemplate.originalFilename}
                                <span className="ml-2 text-xs text-gray-500">{formatBytes(wordTemplate.sizeBytes)}</span>
                            </span>
                            <Button type="button" variant="tertiary" onClick={deleteWordTemplate}>
                                Entfernen
                            </Button>
                        </div>
                    ) : (
                        <p className="mt-2 text-sm text-gray-500">Aktuell keine Vorlage hinterlegt.</p>
                    )}

                    <form onSubmit={uploadWordTemplate} className="mt-3 flex items-end gap-2">
                        <FileInput
                            name="file"
                            id="field-word-template"
                            label="Word-Vorlage hochladen"
                            labelHidden
                            accept="application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                            error={errors?.file}
                            onChange={(e) => setWordTemplateFile(e.target.files?.[0] ?? null)}
                        />
                        <Button type="submit" variant="secondary" disabled={!wordTemplateFile || uploadingWordTemplate}>
                            {wordTemplate ? 'Ersetzen' : 'Hochladen'}
                        </Button>
                    </form>
                </div>
            </div>

            <div className="mt-10">
                <h2 className="text-lg font-semibold text-gray-900">Zuletzt bearbeitet</h2>
                {recentlyEdited.length === 0 ? (
                    <EmptyState className="mt-3" message="Noch keine Methoden vorhanden." />
                ) : (
                    <div className="vdbs-table-wrap mt-3">
                        <table className="vdbs-table vdbs-table--zebra">
                            <thead>
                                <tr>
                                    <th>Titel</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {recentlyEdited.map((method) => {
                                    const href = method.status === 'Entwurf'
                                        ? `/methoden/${method.id}/bearbeiten`
                                        : `/methoden/${method.id}`;

                                    return (
                                        <tr key={method.id} className="vdbs-table__row--link">
                                            <td>
                                                <Link href={href} className="vdbs-table__row-link">{method.title}</Link>
                                            </td>
                                            <td>{method.status}</td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </PublicLayout>
    );
}
