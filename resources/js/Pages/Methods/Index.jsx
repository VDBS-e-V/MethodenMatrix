import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminTabs from '@/Components/AdminTabs';
import Highlight from '@/Components/Highlight';
import PublicLayout from '@/Layouts/PublicLayout';

/**
 * F-05 Methodenuebersicht (M03-Minimalversion). Volltextsuche, Filter und
 * Kartenansicht folgen erst in M05 - hier ausschliesslich die fuer den
 * M03-Lebenszyklus noetige einfache Liste veroeffentlichter Methoden. Seit
 * M04 ergaenzt um Schnellaktionen fuer Verwaltungsrollen (ROADMAP.md M04:
 * "Methoden- und Entwurfslisten, Schnellaktionen; direkte
 * Editieraktionen"), ohne die Liste selbst (nur veroeffentlichte,
 * nicht-archivierte Methoden) zu veraendern.
 *
 * Seit M09 (F-11 Export, Baustein 2, EXPORT_CONTRACT.md Abschnitt 2)
 * ergaenzt um eine Mehrfachauswahl fuer das Sammel-PDF - bewusst fuer
 * alle Rollen mit Inhaltszugriff nutzbar (nicht nur canManage), da auch
 * das bestehende Einzel-PDF keine Verwaltungsrolle voraussetzt.
 *
 * Seit 2026-12-26 nutzt dieselbe Mehrfachauswahl zusaetzlich die
 * Massenverwaltung ("Ausgewählte archivieren", nur canManage) - teilt
 * sich den `selected`-Zustand mit dem Sammel-PDF-Export statt einer
 * zweiten, eigenen Auswahl.
 */
export default function MethodsIndex({ methods, canManage }) {
    const [selected, setSelected] = useState([]);
    const [batchPdfError, setBatchPdfError] = useState(null);
    const [batchPdfLoading, setBatchPdfLoading] = useState(false);

    function archive(method) {
        if (! window.confirm(`Methode "${method.title || '(ohne Titel)'}" archivieren? Sie erscheint danach nicht mehr in der regulaeren Suche.`)) {
            return;
        }

        router.post(`/methoden/${method.id}/archivieren`, {}, { preserveScroll: true });
    }

    function toggleSelected(methodId) {
        setSelected((current) => (
            current.includes(methodId) ? current.filter((id) => id !== methodId) : [...current, methodId]
        ));
    }

    const allSelected = methods.length > 0 && selected.length === methods.length;
    const someSelected = selected.length > 0 && ! allSelected;

    function toggleAll() {
        setSelected(allSelected ? [] : methods.map((method) => method.id));
    }

    // Massenverwaltung (Ergänzung zur bereits bestehenden Mehrfachauswahl
    // fürs Sammel-PDF): dieselbe Auswahl zusätzlich für eine echte
    // Verwaltungsaktion nutzbar machen, statt jede Methode einzeln über
    // die Zeilen-Schnellaktion zu archivieren.
    function bulkArchive() {
        if (selected.length === 0) {
            return;
        }

        if (! window.confirm(`${selected.length} ausgewählte Methode(n) archivieren? Sie erscheinen danach nicht mehr in der regulären Suche.`)) {
            return;
        }

        router.post('/methoden/massenaktionen/archivieren', { ids: selected }, {
            preserveScroll: true,
            onSuccess: () => setSelected([]),
        });
    }

    function bulkOpenDraft() {
        if (selected.length === 0) {
            return;
        }

        router.post('/methoden/massenaktionen/entwurf-oeffnen', { ids: selected }, {
            preserveScroll: true,
            onSuccess: () => setSelected([]),
        });
    }

    // Sammel-PDF (F-11, M09, EXPORT_CONTRACT.md Abschnitt 2) - bewusst per
    // fetch() statt einem einfachen <a href>, damit ein teilweiser
    // Fehlschlag einzelner Methoden (X-Export-Skipped-Count-Header) der
    // Person mitgeteilt werden kann, statt das Ergebnis-PDF kommentarlos
    // unvollstaendig zu lassen.
    async function createBatchPdf() {
        setBatchPdfError(null);
        setBatchPdfLoading(true);

        try {
            const params = new URLSearchParams();
            selected.forEach((id) => params.append('ids[]', id));

            const response = await fetch(`/export/methoden/pdf?${params.toString()}`);

            if (! response.ok) {
                const body = await response.json().catch(() => null);
                setBatchPdfError(body?.message || 'Sammel-PDF konnte nicht erzeugt werden.');
                return;
            }

            const skippedCount = Number(response.headers.get('X-Export-Skipped-Count') || '0');
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            window.open(url, '_blank');

            if (skippedCount > 0) {
                setBatchPdfError(`Hinweis: ${skippedCount} Auswahl(en) konnten nicht in das Sammel-PDF aufgenommen werden.`);
            }
        } catch {
            setBatchPdfError('Sammel-PDF konnte nicht erzeugt werden.');
        } finally {
            setBatchPdfLoading(false);
        }
    }

    return (
        <PublicLayout>
            <Head title="Methoden" />
            {canManage && <AdminTabs />}
            <div className="flex items-center justify-between">
                <h1 className="inline-block"><Highlight>Methoden</Highlight></h1>
                {canManage && (
                    <div className="flex gap-3">
                        <Link
                            href="/methoden/entwuerfe"
                            className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300"
                        >
                            Entwuerfe
                        </Link>
                        <button
                            type="button"
                            onClick={() => router.post('/methoden')}
                            className="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                        >
                            Neue Methode
                        </button>
                    </div>
                )}
            </div>

            {methods.length === 0 ? (
                <p className="mt-8 text-sm text-gray-500">Noch keine veröffentlichten Methoden.</p>
            ) : (
                <>
                    <div className="mt-6 flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <label className="flex items-center gap-2 text-sm text-gray-700">
                                <input
                                    type="checkbox"
                                    checked={allSelected}
                                    ref={(el) => { if (el) el.indeterminate = someSelected; }}
                                    onChange={toggleAll}
                                    className="h-4 w-4 rounded border-gray-300"
                                />
                                Alle auswählen
                            </label>
                            <p className="text-sm text-gray-600">
                                {selected.length > 0 ? `${selected.length} ausgewählt` : 'Methoden für Sammel-PDF oder Massenverwaltung auswählen'}
                            </p>
                        </div>
                        <div className="flex items-center gap-3">
                            {batchPdfError && <p className="text-sm text-error">{batchPdfError}</p>}
                            {canManage && (
                                <>
                                    <button
                                        type="button"
                                        disabled={selected.length === 0}
                                        onClick={bulkOpenDraft}
                                        className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        Ausgewählte als Entwurf bearbeiten
                                    </button>
                                    <button
                                        type="button"
                                        disabled={selected.length === 0}
                                        onClick={bulkArchive}
                                        className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        Ausgewählte archivieren
                                    </button>
                                </>
                            )}
                            <button
                                type="button"
                                disabled={selected.length === 0 || batchPdfLoading}
                                onClick={createBatchPdf}
                                className="rounded bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 hover:bg-gray-300 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {batchPdfLoading ? 'Sammel-PDF wird erzeugt…' : 'Als Sammel-PDF exportieren'}
                            </button>
                        </div>
                    </div>
                    <ul className="mt-3 divide-y divide-gray-200 rounded border border-gray-200 bg-white">
                        {methods.map((method) => (
                            <li key={method.id} className="flex items-center justify-between gap-3 px-4 py-3">
                                <div className="flex items-center gap-3">
                                    <input
                                        type="checkbox"
                                        aria-label={`"${method.title || '(ohne Titel)'}" auswählen`}
                                        checked={selected.includes(method.id)}
                                        onChange={() => toggleSelected(method.id)}
                                        className="h-4 w-4 rounded border-gray-300"
                                    />
                                    <div>
                                        <Link href={`/methoden/${method.id}`} className="font-medium text-gray-900 hover:underline">
                                            {method.title || '(ohne Titel)'}
                                        </Link>
                                        {method.phase && <span className="ml-3 text-sm text-gray-500">{method.phase}</span>}
                                    </div>
                                </div>
                            {canManage && (
                                <div className="flex shrink-0 gap-3 text-sm">
                                    <Link href={`/methoden/${method.id}/bearbeiten`} className="text-gray-700 hover:underline">
                                        Bearbeiten
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => router.post(`/methoden/${method.id}/duplizieren`, {}, { preserveScroll: true })}
                                        className="text-gray-700 hover:underline"
                                    >
                                        Duplizieren
                                    </button>
                                    <button type="button" onClick={() => archive(method)} className="text-gray-500 hover:text-error">
                                        Archivieren
                                    </button>
                                </div>
                            )}
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </PublicLayout>
    );
}
