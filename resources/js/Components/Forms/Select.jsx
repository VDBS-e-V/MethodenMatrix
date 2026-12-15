import Field, { fieldIds } from './Field';
import { IconChevronDown } from './icons';

/**
 * Auswahlliste, 1:1 aus dem Vereinsportal übernommen (vdbs-control--select
 * mit eigenem Pfeil über appearance: none, siehe docs/DECISIONS.md,
 * 2026-12-15). `options` als Array aus `{ value, label }` statt VPs
 * PHP-Array-Form (`[wert => text]`), da das in JSX ohnehin der
 * natürliche Umgang mit Listen ist (`.map()`); Platzhalter-Option
 * (`placeholder`) entspricht VPs erster, nicht wählbarer Option.
 */
export default function Select({
    name,
    id,
    label,
    labelHidden,
    options,
    placeholder,
    hint,
    error,
    success,
    required = false,
    optional = false,
    size = 'm',
    className = '',
    ...selectProps
}) {
    const fieldId = id ?? `field-${name}`;
    const { describedBy } = fieldIds(fieldId, {
        hasHint: Boolean(hint),
        hasMessage: Boolean(error || success),
    });

    const controlClasses = [
        'vdbs-control',
        'vdbs-control--select',
        `vdbs-control--size-${size}`,
        error && 'vdbs-control--error',
        success && 'vdbs-control--success',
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
            className={className}
        >
            <div className="vdbs-select">
                <select
                    id={fieldId}
                    name={name}
                    required={required}
                    aria-describedby={describedBy}
                    aria-invalid={error ? 'true' : undefined}
                    className={controlClasses}
                    {...selectProps}
                >
                    {placeholder && (
                        <option value="" disabled={required}>
                            {placeholder}
                        </option>
                    )}
                    {options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
                <span className="vdbs-select__arrow" aria-hidden="true">
                    <IconChevronDown />
                </span>
            </div>
        </Field>
    );
}
