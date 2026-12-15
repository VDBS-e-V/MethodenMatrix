import { IconCircleAlert } from './icons';

/**
 * Formularfeld-Rahmen, 1:1 aus dem Vereinsportal übernommen
 * (resources/css/vdbs/components/forms/field.css, dort als Blade-
 * Komponente <x-vdbs.forms.field>, hier als React-Pendant - siehe
 * docs/DECISIONS.md, 2026-12-15, "VDBS-Formularbausteine übernehmen").
 * Label mit Pflicht-/Optional-Kennzeichnung, Hinweis, Steuerelement
 * (children) und Fehler-/Erfolgsmeldung.
 *
 * Wird von Input/Select direkt verwendet; für ein nicht von diesem Paket
 * abgedecktes Steuerelement (z. B. RichTextEditor) kann Field auch direkt
 * eingesetzt werden - id/aria-describedby dann selbst ans Steuerelement
 * durchreichen (siehe fieldIds()).
 */
export function fieldIds(id, { hasHint, hasMessage } = {}) {
    const hintId = hasHint ? `${id}-hint` : undefined;
    const messageId = hasMessage ? `${id}-message` : undefined;
    const describedBy = [hintId, messageId].filter(Boolean).join(' ') || undefined;

    return { hintId, messageId, describedBy };
}

export default function Field({
    id,
    label,
    labelHidden = false,
    hint,
    error,
    success,
    required = false,
    optional = false,
    widthChars,
    className = '',
    children,
}) {
    const { hintId, messageId } = fieldIds(id, { hasHint: Boolean(hint), hasMessage: Boolean(error || success) });

    const classes = [
        'vdbs-field',
        error && 'vdbs-field--error',
        success && 'vdbs-field--success',
        widthChars && `vdbs-field--w-${widthChars}`,
        className,
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <div className={classes}>
            <div className="vdbs-field__head">
                <label className={['vdbs-field__label', labelHidden && 'vdbs-sr-only'].filter(Boolean).join(' ')} htmlFor={id}>
                    {label}
                    {required && (
                        <>
                            <span className="vdbs-field__flag vdbs-field__flag--required" aria-hidden="true">
                                *
                            </span>
                            <span className="vdbs-sr-only"> (Pflichtfeld)</span>
                        </>
                    )}
                    {optional && !required && <span className="vdbs-field__flag">(optional)</span>}
                </label>

                {hint && (
                    <p className="vdbs-field__hint" id={hintId}>
                        {hint}
                    </p>
                )}
            </div>

            <div className="vdbs-field__body">
                {children}

                {error && (
                    <p className="vdbs-field__message vdbs-field__message--error" id={messageId}>
                        <IconCircleAlert />
                        <span>
                            <span className="vdbs-sr-only">Fehler: </span>
                            {error}
                        </span>
                    </p>
                )}
                {!error && success && (
                    <p className="vdbs-field__message vdbs-field__message--success" id={messageId}>
                        <span>{success}</span>
                    </p>
                )}
            </div>
        </div>
    );
}
