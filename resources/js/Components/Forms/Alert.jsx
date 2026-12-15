import { IconInfo, IconCheck, IconTriangleAlert, IconCircleAlert } from './icons';

const VARIANTS = ['info', 'success', 'warning', 'error'];

const ICONS = {
    info: IconInfo,
    success: IconCheck,
    warning: IconTriangleAlert,
    error: IconCircleAlert,
};

/**
 * Spiegelt die Vereinsportal-Komponente <x-vdbs.feedback.alert> (Styleguide
 * 5.7): Icon + Text, nie allein über Farbe unterschieden. Ersetzt die
 * bisherigen Tailwind-Status-/Fehlerbanner (border-success/bg-success-soft
 * etc.), die bewusst nicht Teil der Formular-Migration waren, da sie keine
 * Formularelemente sind.
 */
export default function Alert({ variant = 'info', title, children, className = '' }) {
    const safeVariant = VARIANTS.includes(variant) ? variant : 'info';
    const Icon = ICONS[safeVariant];
    const classes = ['vdbs-alert', `vdbs-alert--${safeVariant}`, className].filter(Boolean).join(' ');

    return (
        <div className={classes} role={safeVariant === 'error' ? 'alert' : 'status'}>
            <Icon width={24} height={24} />
            <div className="vdbs-alert__body">
                {title && (
                    <p className="vdbs-alert__title">
                        <strong>{title}</strong>
                    </p>
                )}
                {children}
            </div>
        </div>
    );
}
