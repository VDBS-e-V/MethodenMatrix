import Field, { fieldIds } from './Field';

/**
 * Mehrzeiliges Textfeld, 1:1 aus dem Vereinsportal übernommen
 * (vdbs-control--textarea, siehe docs/DECISIONS.md, 2026-12-15). Für
 * formatierten Text: `RichTextEditor.jsx` (TinyMCE), nicht dieses
 * einfache Textfeld.
 */
export default function Textarea({
    name,
    id,
    label,
    labelHidden,
    hint,
    error,
    success,
    required = false,
    optional = false,
    size = 'm',
    rows = 5,
    resize = 'vertical',
    className = '',
    ...textareaProps
}) {
    const fieldId = id ?? `field-${name}`;
    const { describedBy } = fieldIds(fieldId, {
        hasHint: Boolean(hint),
        hasMessage: Boolean(error || success),
    });

    const controlClasses = [
        'vdbs-control',
        'vdbs-control--textarea',
        `vdbs-control--size-${size}`,
        `vdbs-control--resize-${resize}`,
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
            <textarea
                id={fieldId}
                name={name}
                rows={rows}
                required={required}
                aria-describedby={describedBy}
                aria-invalid={error ? 'true' : undefined}
                className={controlClasses}
                {...textareaProps}
            />
        </Field>
    );
}
