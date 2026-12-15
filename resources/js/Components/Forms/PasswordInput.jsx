import { useState } from 'react';
import Field, { fieldIds } from './Field';
import { IconEye, IconEyeOff } from './icons';

/**
 * Passwortfeld mit Anzeigen/Verbergen-Umschalter, 1:1 aus dem
 * Vereinsportal übernommen (vdbs-password, siehe docs/DECISIONS.md,
 * 2026-12-15). Anders als im Vereinsportal (Umschalter ohne JavaScript
 * ausgeblendet, `.vdbs-js-only`) steht React ohnehin nur mit aktivem
 * JavaScript zur Verfügung - der Umschalter ist daher immer sichtbar,
 * über React-State statt eines Vanilla-JS-`data-vdbs-password-toggle`.
 * `rules` (optionale Anforderungsliste) wird mit dem Feld verknüpft.
 * `display: inline-flex` wird hier inline gesetzt, da es im Vereinsportal
 * nur über die dort aktive `.vdbs-js`-Klasse auf `<html>` kommt (in der
 * MethodenMatrix bewusst nicht gesetzt, siehe Navigation.jsx) - ohne sie
 * stünde `align-items`/`justify-content` in `password.css` ohne Wirkung.
 */
export default function PasswordInput({
    name,
    id,
    label = 'Passwort',
    labelHidden,
    hint,
    error,
    success,
    required = false,
    optional = false,
    size = 'm',
    isNew = false,
    rules = [],
    className = '',
    ...inputProps
}) {
    const [visible, setVisible] = useState(false);
    const fieldId = id ?? `field-${name}`;
    const rulesId = rules.length > 0 ? `${fieldId}-rules` : undefined;
    const { describedBy } = fieldIds(fieldId, { hasHint: Boolean(hint), hasMessage: Boolean(error || success) });
    const fullDescribedBy = [describedBy, rulesId].filter(Boolean).join(' ') || undefined;

    const controlClasses = [
        'vdbs-control',
        'vdbs-control--password',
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
            <div className="vdbs-password">
                <input
                    id={fieldId}
                    name={name}
                    type={visible ? 'text' : 'password'}
                    autoComplete={isNew ? 'new-password' : 'current-password'}
                    autoCapitalize="off"
                    spellCheck="false"
                    required={required}
                    aria-describedby={fullDescribedBy}
                    aria-invalid={error ? 'true' : undefined}
                    className={controlClasses}
                    {...inputProps}
                />
                <button
                    type="button"
                    className="vdbs-password__toggle"
                    style={{ display: 'inline-flex' }}
                    aria-controls={fieldId}
                    aria-pressed={visible}
                    onClick={() => setVisible((v) => !v)}
                >
                    {visible ? <IconEyeOff width={20} height={20} /> : <IconEye width={20} height={20} />}
                    <span className="vdbs-sr-only">{visible ? 'Passwort verbergen' : 'Passwort anzeigen'}</span>
                </button>
            </div>

            {rules.length > 0 && (
                <ul className="vdbs-password__rules" id={rulesId}>
                    {rules.map((rule) => (
                        <li key={rule}>{rule}</li>
                    ))}
                </ul>
            )}
        </Field>
    );
}
