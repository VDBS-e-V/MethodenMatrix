import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import PublicLayout from '@/Layouts/PublicLayout';
import Input from '@/Components/Forms/Input';
import Button from '@/Components/Forms/Button';

function CountCard({ label, value, href }) {
    return (
        <Link
            href={href}
            className="rounded border border-gray-200 bg-white p-4 hover:border-gray-300 hover:shadow-sm"
        >
            <p className="text-2xl font-semibold text-gray-900">{value}</p>
            <p className="mt-1 text-sm text-gray-600">{label}</p>
        </Link>
    );
}

/**
 * F-05 Zentrale Verwaltungsübersicht (M04, PROJECT_SPEC.md Abschnitt 6):
 * "Übersicht mit Anzahl Methoden/sichtbarer Entwürfe/Reihen/Phasen,
 * Schnellaktionen, zuletzt bearbeitet (Vorschlag)." Import- und
 * Betriebs-Unterseiten sind bewusst nicht Teil dieser Übersicht (siehe
 * app/Modules/Management/README.md).
 */
export default function ManagementIndex({ counts, recentlyEdited, attachmentMaxSizeMb }) {
    const [maxSizeMb, setMaxSizeMb] = useState(attachmentMaxSizeMb);

    function saveAttachmentLimit(event) {
        event.preventDefault();
        router.put('/verwaltung/anhang-groessenlimit', { max_size_mb: maxSizeMb }, { preserveScroll: true });
    }

    return (
        <PublicLayout>
            <Head title="Verwaltung" />
            <AdminTabs />

            <div className="flex items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold text-gray-900">Verwaltung</h1>
                <Button variant="primary" onClick={() => router.post('/methoden')}>
                    + Neue Methode
                </Button>
            </div>

            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <CountCard label="Methoden" value={counts.methods} href="/methoden" />
                <CountCard label="Entwürfe" value={counts.drafts} href="/methoden/entwuerfe" />
                <CountCard label="Workshop-Reihen" value={counts.workshopSeries} href="/workshop-reihen" />
                <CountCard label="Phasen" value={counts.phases} href="/referenzdaten" />
                <CountCard label="Archivierte Methoden" value={counts.archivedMethods} href="/verwaltung/archiv" />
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

            <div className="mt-10">
                <h2 className="text-lg font-semibold text-gray-900">Anhänge: Größenlimit</h2>
                <p className="mt-1 text-sm text-gray-600">
                    Maximale Dateigröße je Anhang (PDF/Word/Excel/PowerPoint/Bilder), begrenzt durch das Hosting.
                </p>
                <form onSubmit={saveAttachmentLimit} className="mt-2 flex items-end gap-2">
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

            <div className="mt-10">
                <h2 className="text-lg font-semibold text-gray-900">Zuletzt bearbeitet</h2>
                {recentlyEdited.length === 0 ? (
                    <p className="mt-2 text-sm text-gray-500">Noch keine Methoden vorhanden.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                        {recentlyEdited.map((method) => (
                            <li key={method.id} className="flex items-center justify-between gap-3 px-4 py-3">
                                <Link href={`/methoden/${method.id}`} className="font-medium text-gray-900 hover:underline">
                                    {method.title}
                                </Link>
                                <span className="text-xs text-gray-500">{method.status}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </PublicLayout>
    );
}
