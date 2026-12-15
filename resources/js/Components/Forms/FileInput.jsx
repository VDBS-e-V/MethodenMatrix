import Field, { fieldIds } from './Field';

/**
 * Datei-Upload (Feld-Variante, ohne Dropzone), 1:1 aus dem Vereinsportal
 * übernommen (vdbs-file, siehe docs/DECISIONS.md, 2026-12-15). Der
 * native Dateiauswahl-Dialog bleibt erhalten; anders als im Vereinsportal
 * (progressive enhancement per Vanilla-JS für eine Dateiliste) wird die
 * Auswahl hier - wo benötigt - direkt über React-State der aufrufenden
 * Seite angezeigt, kein eigenes `vdbs-file__list`.
 */
export default function FileInput({
    name,
    id,
    label,
    labelHidden,
    hint,
    error,
    required = false,
    optional = false,
    className = '',
    ...inputProps
}) {
    const fieldId = id ?? `field-${name}`;
    const { describedBy } = fieldIds(fieldId, { hasHint: Boolean(hint), hasMessage: Boolean(error) });

    const classes = ['vdbs-file', error && 'vdbs-file--error', className].filter(Boolean).join(' ');

    return (
        <Field id={fieldId} label={label} labelHidden={labelHidden} hint={hint} error={error} required={required} optional={optional}>
            <div className={classes}>
                <input
                    id={fieldId}
                    name={name}
                    type="file"
                    required={required}
                    aria-describedby={describedBy}
                    aria-invalid={error ? 'true' : undefined}
                    className="vdbs-file__input"
                    {...inputProps}
                />
            </div>
        </Field>
    );
}
