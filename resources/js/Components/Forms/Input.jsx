import Field, { fieldIds } from './Field';

/**
 * Eingabefeld, 1:1 aus dem Vereinsportal übernommen (vdbs-control, siehe
 * docs/DECISIONS.md, 2026-12-15). Entspricht <x-vdbs.forms.input>,
 * reduziert um die dort server-/Blade-spezifischen Teile (prefix/suffix-
 * Icons, Zähler) - bislang in der MethodenMatrix nirgends benötigt, kann
 * bei Bedarf ergänzt werden.
 *
 * `id` wird aus `name` abgeleitet, wenn nicht explizit angegeben.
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
    className = '',
    ...inputProps
}) {
    const fieldId = id ?? `field-${name}`;
    const { describedBy } = fieldIds(fieldId, {
        hasHint: Boolean(hint),
        hasMessage: Boolean(error || success),
    });

    const controlClasses = ['vdbs-control', `vdbs-control--size-${size}`, error && 'vdbs-control--error', success && 'vdbs-control--success']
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
        </Field>
    );
}
