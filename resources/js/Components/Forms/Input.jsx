import Field, { fieldIds } from './Field';

/**
 * Eingabefeld, 1:1 aus dem Vereinsportal übernommen (vdbs-control, siehe
 * docs/DECISIONS.md, 2026-12-15). Entspricht <x-vdbs.forms.input>,
 * reduziert um die dort server-/Blade-spezifischen Teile (prefix/suffix-
 * Icons, Zähler) - bislang in der MethodenMatrix nirgends benötigt, kann
 * bei Bedarf ergänzt werden.
 *
 * `id` wird aus `name` abgeleitet, wenn nicht explizit angegeben.
 * `className` betrifft den Feld-Rahmen (`vdbs-field`), `controlClassName`
 * zusätzlich das Eingabeelement selbst (z. B. eine Monospace-Schrift für
 * ein Geheimnis/einen Code). `prefix`/`suffix` (reiner Text, z. B. "MB")
 * entsprechen den im Vereinsportal gleichnamigen Props - dort zusätzlich
 * mit Icon-Varianten (`prefixIcon`/`suffixIcon`), die hier mangels
 * eigenem Icon-System (noch) nicht nachgebildet sind.
 */
export default function Input({
    name,
    id,
    label,
    labelHidden,
    type = 'text',
    hint,
    error,
    success,
    required = false,
    optional = false,
    size = 'm',
    widthChars,
    prefix,
    suffix,
    className = '',
    controlClassName = '',
    ...inputProps
}) {
    const fieldId = id ?? `field-${name}`;
    const { describedBy } = fieldIds(fieldId, {
        hasHint: Boolean(hint),
        hasMessage: Boolean(error || success),
    });

    const grouped = Boolean(prefix) || Boolean(suffix);

    const controlClasses = [
        'vdbs-control',
        `vdbs-control--size-${size}`,
        grouped && 'vdbs-control--bare',
        error && 'vdbs-control--error',
        success && 'vdbs-control--success',
        controlClassName,
    ]
        .filter(Boolean)
        .join(' ');

    const input = (
        <input
            id={fieldId}
            name={name}
            type={type}
            required={required}
            aria-describedby={describedBy}
            aria-invalid={error ? 'true' : undefined}
            className={controlClasses}
            {...inputProps}
        />
    );

    const groupClasses = [
        'vdbs-input-group',
        `vdbs-input-group--size-${size}`,
        error && 'vdbs-input-group--error',
        success && 'vdbs-input-group--success',
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <Field
            id={fieldId}
            label={label}
            labelHidden={labelHidden}
            hint={hint}
            error={error}
            success={success}
            required={required}
            optional={optional}
            widthChars={widthChars}
            className={className}
        >
            {grouped ? (
                <div className={groupClasses}>
                    {prefix && <span className="vdbs-input-group__addon">{prefix}</span>}
                    {input}
                    {suffix && <span className="vdbs-input-group__addon">{suffix}</span>}
                </div>
            ) : (
                input
            )}
        </Field>
    );
}
