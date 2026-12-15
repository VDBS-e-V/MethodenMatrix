/**
 * Einzelne Checkbox, 1:1 aus dem Vereinsportal übernommen (vdbs-choice,
 * eigene Optik über appearance: none, siehe docs/DECISIONS.md,
 * 2026-12-15). Für Gruppen mehrerer Optionen: <CheckboxGroup>.
 */
export default function Checkbox({ name, id, label, hint, error, checked, onChange, className = '', ...inputProps }) {
    const fieldId = id ?? `field-${name}`;
    const hintId = hint ? `${fieldId}-hint` : undefined;

    const classes = ['vdbs-choice', 'vdbs-choice--checkbox', error && 'vdbs-choice--error', className].filter(Boolean).join(' ');

    return (
        <div className={classes}>
            <div className="vdbs-choice__row">
                <input
                    className="vdbs-choice__input"
                    type="checkbox"
                    id={fieldId}
                    name={name}
                    checked={checked}
                    onChange={onChange}
                    aria-describedby={hintId}
                    aria-invalid={error ? 'true' : undefined}
                    {...inputProps}
                />
                <label className="vdbs-choice__label" htmlFor={fieldId}>
                    {label}
                </label>
            </div>

            {hint && (
                <p className="vdbs-choice__hint" id={hintId}>
                    {hint}
                </p>
            )}

            {error && <p className="vdbs-field__message vdbs-field__message--error">{error}</p>}
        </div>
    );
}
