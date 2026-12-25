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

export function IconSearch(props) {
    return (
        <svg {...iconProps(props)}>
            <circle cx="11" cy="11" r="8" />
            <path d="m21 21-4.3-4.3" />
        </svg>
    );
}

export function IconEye(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
            <circle cx="12" cy="12" r="3" />
        </svg>
    );
}

export function IconEyeOff(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
            <path d="M6.61 6.61A13.53 13.53 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
            <line x1="2" y1="2" x2="22" y2="22" />
        </svg>
    );
}

export function IconInfo(props) {
    return (
        <svg {...iconProps({ width: 24, height: 24, ...props })}>
            <circle cx="12" cy="12" r="10" />
            <line x1="12" y1="16" x2="12" y2="12" />
            <line x1="12" y1="8" x2="12.01" y2="8" />
        </svg>
    );
}

export function IconCheck(props) {
    return (
        <svg {...iconProps({ width: 24, height: 24, ...props })}>
            <path d="M20 6 9 17l-5-5" />
        </svg>
    );
}

export function IconTriangleAlert(props) {
    return (
        <svg {...iconProps({ width: 24, height: 24, ...props })}>
            <path d="m21.73 18-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
            <line x1="12" y1="9" x2="12" y2="13" />
            <line x1="12" y1="17" x2="12.01" y2="17" />
        </svg>
    );
}

export function IconArrowRight(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M5 12h14" />
            <path d="m12 5 7 7-7 7" />
        </svg>
    );
}

export function IconPlus(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M5 12h14" />
            <path d="M12 5v14" />
        </svg>
    );
}

export function IconX(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </svg>
    );
}

export function IconSlidersHorizontal(props) {
    return (
        <svg {...iconProps(props)}>
            <line x1="21" y1="4" x2="14" y2="4" />
            <line x1="10" y1="4" x2="3" y2="4" />
            <line x1="21" y1="12" x2="12" y2="12" />
            <line x1="8" y1="12" x2="3" y2="12" />
            <line x1="21" y1="20" x2="16" y2="20" />
            <line x1="12" y1="20" x2="3" y2="20" />
            <line x1="14" y1="2" x2="14" y2="6" />
            <line x1="8" y1="10" x2="8" y2="14" />
            <line x1="16" y1="18" x2="16" y2="22" />
        </svg>
    );
}

export function IconBookOpen(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M12 5v16" />
            <path d="M20.001 19A2 2 0 0 0 22 17V5a2 2 0 0 0-1.999-2L16 3.002A5 5 0 0 0 12 5a5 5 0 0 0-4-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 1.999 2H8a5 5 0 0 1 4 2 5 5 0 0 1 4-2z" />
        </svg>
    );
}

export function IconPencil(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" />
            <path d="m15 5 4 4" />
        </svg>
    );
}

export function IconSquareKanban(props) {
    return (
        <svg {...iconProps(props)}>
            <rect width="18" height="18" x="3" y="3" rx="2" />
            <path d="M8 7v7" />
            <path d="M12 7v4" />
            <path d="M16 7v9" />
        </svg>
    );
}

export function IconClock(props) {
    return (
        <svg {...iconProps(props)}>
            <circle cx="12" cy="12" r="10" />
            <path d="M12 6v6l4 2" />
        </svg>
    );
}

export function IconFolder(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
        </svg>
    );
}

export function IconFileText(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
            <path d="M14 2v4a2 2 0 0 0 2 2h4" />
            <path d="M10 9H8" />
            <path d="M16 13H8" />
            <path d="M16 17H8" />
        </svg>
    );
}

export function IconDownload(props) {
    return (
        <svg {...iconProps(props)}>
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <polyline points="7 10 12 15 17 10" />
            <line x1="12" y1="15" x2="12" y2="3" />
        </svg>
    );
}
