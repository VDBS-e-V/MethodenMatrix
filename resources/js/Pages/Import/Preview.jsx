import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import Input from '@/Components/Forms/Input';
import Textarea from '@/Components/Forms/Textarea';
import Button from '@/Components/Forms/Button';
import Alert from '@/Components/Forms/Alert';

/**
 * F-08 Importvorschau (M07, IMPORT_CONTRACT.md "Validierung"): eine
 * Zeile je gelesener Importzeile, mit direkter Korrektur der
 * Rohspaltenwerte (erneute Validierung nach jeder Korrektur, siehe
 * ImportBatchService::updateRow()) und bewusster Entscheidung bei
 * Duplikatwarnung. Korrekturfelder sind bewusst einfache Text-/
 * Textarea-Felder statt des vollen Rich-Text-Editors (RichTextEditor.jsx)
 * - der Import ist auf schnelle Fehlerkorrektur einzelner Werte
 * ausgelegt, nicht auf vollwertige Inhaltsbearbeitung (die erfolgt nach
 * dem Import ohnehin im normalen Methoden-Editor), siehe docs/DECISIONS.md.
 */
const COLUMNS = [
    { key: 'titel', label: 'Titel' },
    { key: 'material', label: 'Material', multiline: true },
    { key: 'durchfuehrung', label: 'Durchführung', multiline: true },
    { key: 'dauer_min', label: 'Dauer (Minimum, Minuten)' },
    { key: 'dauer_max', label: 'Dauer (Maximum, Minuten)' },
    { key: 'gruppengroesse_min', label: 'Gruppengröße (Minimum)' },
    { key: 'gruppengroesse_max', label: 'Gruppengröße (Maximum)' },
    { key: 'gruppengroesse_unbegrenzt', label: 'Gruppengröße unbegrenzt (ja/nein)' },
    { key: 'sozialformen', label: 'Sozialformen (mit ; trennen)' },
    { key: 'phase', label: 'Phase' },
    { key: 'workshop_reihen', label: 'Workshop-Reihen (mit ; trennen)' },
];

function DuplicateNotice({ duplicate, decision, onDecide }) {
    if (!duplicate) return null;

    const label = duplicate.classification === 'identical' ? 'Identischer Titel bereits vorhanden' : 'Ähnlicher Titel bereits vorhanden';

    return (
        <Alert variant="warning" className="mt-2">
            <p className="text-sm">
                {label}: „{duplicate.matchedTitle}“{duplicate.source === 'datei' ? ' (selbe Importdatei)' : ''}. Bitte entscheiden:
            </p>
            <div className="vdbs-btn-group mt-1">
                <Button
                    variant={decision === 'import_anyway' ? 'primary' : 'secondary'}
                    size="s"
                    onClick={() => onDecide('import_anyway')}
                >
                    Trotzdem importieren
                </Button>
                <Button variant={decision === 'skip' ? 'primary' : 'secondary'} size="s" onClick={() => onDecide('skip')}>
                    Überspringen
                </Button>
            </div>
        </Alert>
    );
}

function RowEditor({ batchId, index, row, knownWorkshopSeries }) {
    const [values, setValues] = useState(() => {
        const initial = {};
        COLUMNS.forEach(({ key }) => {
            initial[key] = row.raw[key] ?? '';
        });

        return initial;
    });

    function save(event) {
        event.preventDefault();
        router.patch(`/import/vorschau/${batchId}/zeilen/${index}`, values, { preserveScroll: true });
    }

    function decide(decision) {
        router.patch(`/import/vorschau/${batchId}/zeilen/${index}/entscheidung`, { decision }, { preserveScroll: true });
    }

    const errors = row.errors ?? {};
    const hasErrors = Object.keys(errors).length > 0;
    const newWorkshopSeries = (row.fields.workshop_series_names ?? []).filter(
        (name) => !knownWorkshopSeries.some((known) => known.toLowerCase() === name.toLowerCase())
    );
    const decisionPending = row.duplicate !== null && row.decision !== 'import_anyway' && row.decision !== 'skip';
    const willBeImported = !hasErrors && !decisionPending && row.decision !== 'skip';

    return (
        <li className={`rounded border p-4 ${hasErrors ? 'border-error' : 'border-gray-200'}`}>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="text-sm font-semibold text-gray-900">
                    Zeile {row.row}
                    {row.fields.title ? `: ${row.fields.title}` : ' (ohne Titel)'}
                </h3>
                <span
                    className={`text-xs font-medium ${
                        willBeImported ? 'text-success' : hasErrors ? 'text-error' : 'text-warning-text'
                    }`}
                >
                    {willBeImported ? 'wird importiert' : hasErrors ? 'fehlerhaft' : 'Entscheidung ausstehend'}
                </span>
            </div>

            <DuplicateNotice duplicate={row.duplicate} decision={row.decision} onDecide={decide} />

            {newWorkshopSeries.length > 0 && (
                <p className="mt-2 text-xs text-gray-600">
                    Wird nach Bestätigung neu angelegt: {newWorkshopSeries.join(', ')}
                </p>
            )}

            <form onSubmit={save} className="mt-3 grid gap-3 sm:grid-cols-2">
                {COLUMNS.map(({ key, label, multiline }) =>
                    multiline ? (
                        <Textarea
                            key={key}
                            id={`field-${batchId}-${index}-${key}`}
                            label={label}
                            size="s"
                            rows={3}
                            value={values[key]}
                            onChange={(event) => setValues({ ...values, [key]: event.target.value })}
                            error={errors[key]}
                        />
                    ) : (
                        <Input
                            key={key}
                            id={`field-${batchId}-${index}-${key}`}
                            label={label}
                            size="s"
                            value={values[key]}
                            onChange={(event) => setValues({ ...values, [key]: event.target.value })}
                            error={errors[key]}
                        />
                    ),
                )}
                <Button type="submit" variant="secondary" size="s" className="col-span-full justify-self-start">
                    Korrektur übernehmen
                </Button>
            </form>
        </li>
    );
}

export default function ImportPreview({ batchId, rows, referenceValues }) {
    const errorCount = rows.filter((row) => Object.keys(row.errors ?? {}).length > 0).length;
    const pendingDecisionCount = rows.filter(
        (row) => row.duplicate !== null && row.decision !== 'import_anyway' && row.decision !== 'skip'
    ).length;
    const readyCount = rows.length - errorCount - pendingDecisionCount;

    function confirm() {
        router.post(`/import/vorschau/${batchId}/bestaetigen`);
    }

    function cancel() {
        if (window.confirm('Import wirklich abbrechen? Alle Korrekturen und Entscheidungen gehen verloren.')) {
            router.delete(`/import/vorschau/${batchId}`);
        }
    }

    return (
        <PublicLayout>
            <Head title="Importvorschau" />
            <h1 className="text-2xl font-semibold text-gray-900">Importvorschau</h1>
            <p className="mt-2 max-w-2xl text-sm text-gray-600">
                {rows.length} Zeile(n) gelesen – {readyCount} bereit, {errorCount} mit Fehlern, {pendingDecisionCount} mit
                offener Duplikatentscheidung. Beim Bestätigen werden ausschließlich bereite Zeilen als neue Entwürfe
                angelegt; alle übrigen Zeilen werden übersprungen und im Ergebnis mit Grund aufgelistet. Bestehende
                Methoden werden dabei nie verändert.
            </p>

            <ul className="mt-6 space-y-4">
                {rows.map((row, index) => (
                    <RowEditor
                        key={index}
                        batchId={batchId}
                        index={index}
                        row={row}
                        knownWorkshopSeries={referenceValues.workshopSeries}
                    />
                ))}
            </ul>

            <div className="vdbs-btn-group mt-6">
                <Button variant="primary" onClick={confirm}>
                    Import bestätigen
                </Button>
                <Button variant="secondary" onClick={cancel}>
                    Abbrechen
                </Button>
            </div>
        </PublicLayout>
    );
}
