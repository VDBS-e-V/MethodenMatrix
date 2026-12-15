/**
 * Kleine Inline-SVG-Icons im selben Lucide-Stil wie die bestehenden Icons
 * in Navigation.jsx (gleiche viewBox/Strich-Konventionen) - es gibt in
 * der MethodenMatrix (anders als im Vereinsportal, `<x-vdbs.icon>`) noch
 * kein eigenes Icon-System; für die beiden hier benötigten Symbole reicht
 * das etablierte Inline-Muster, statt dafür eine neue Abhängigkeit
 * einzuführen.
 */
function iconProps(extra = {}) {
    return {
        width: 18,
        height: 18,
        viewBox: '0 0 24 24',
        fill: 'none',
        stroke: 'currentColor',
        strokeWidth: 2,
        strokeLinecap: 'round',
        strokeLinejoin: 'round',
        'aria-hidden': 'true',
        ...extra,
    };
}

export function IconChevronDown(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}

export function IconCircleAlert(props) {
    return (
        <svg {...iconProps({ width: 16, height: 16, ...props })}>
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="8" x2="12" y2="12" />
            <line x1="12" y1="16" x2="12.01" y2="16" />
        </svg>
    );
}
