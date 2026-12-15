/**
 * Button, 1:1 aus dem Vereinsportal übernommen (vdbs-btn, siehe
 * docs/DECISIONS.md, 2026-12-15). Reduziert um die dort nur dort
 * benötigten Teile (Icon-Buttons, "on"-Flächenvarianten, externe Links) -
 * bislang in der MethodenMatrix nirgends gebraucht, kann bei Bedarf
 * ergänzt werden. variant bestimmt automatisch die zugehörige Form
 * (primary/secondary/danger -> gefüllt, tertiary -> Rahmen, text/
 * danger-text -> nur Schrift), genau wie im Vereinsportal.
 */
const FORM_BY_VARIANT = {
    primary: 'solid',
    secondary: 'solid',
    tertiary: 'outline',
    text: 'text',
    danger: 'solid',
    'danger-text': 'text',
};

export default function Button({
    variant = 'primary',
    size = 'm',
    type = 'button',
    full = false,
    className = '',
    children,
    ...buttonProps
}) {
    const form = FORM_BY_VARIANT[variant] ?? 'solid';

    const classes = [
        'vdbs-btn',
        `vdbs-btn--${variant}`,
        `vdbs-btn--form-${form}`,
        `vdbs-btn--size-${size}`,
        full && 'vdbs-btn--full',
        className,
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <button type={type} className={classes} {...buttonProps}>
            <span className="vdbs-btn__label">{children}</span>
        </button>
    );
}
