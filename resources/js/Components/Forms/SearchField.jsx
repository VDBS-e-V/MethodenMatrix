import Button from './Button';
import { IconSearch } from './icons';

/**
 * Suchfeld mit Suchen-Knopf, 1:1 aus dem Vereinsportal übernommen
 * (vdbs-search/vdbs-input-group, siehe docs/DECISIONS.md, 2026-12-15).
 * Anders als im Vereinsportal (eigenes `<form role="search" method="get">`)
 * hier bewusst ohne eigenes `<form>`-Element: wird in der MethodenMatrix
 * stets innerhalb eines bereits bestehenden Formular-Handlers (Inertia
 * `router.get`) verwendet - ein verschachteltes `<form>` ist in HTML
 * ohnehin ungültig. `onSubmit` wird vom aufrufenden Formular übernommen.
 */
export default function SearchField({
    id = 'field-search',
    label = 'Suche',
    value,
    onChange,
    placeholder,
    buttonLabel = 'Suchen',
    size = 'm',
    className = '',
}) {
    return (
        <div className={['vdbs-search', className].filter(Boolean).join(' ')}>
            <label className="vdbs-sr-only" htmlFor={id}>
                {label}
            </label>
            <div className={['vdbs-input-group', 'vdbs-search__group', `vdbs-input-group--size-${size}`].join(' ')}>
                <span className="vdbs-input-group__addon">
                    <IconSearch />
                </span>
                <input
                    id={id}
                    type="search"
                    autoComplete="off"
                    value={value}
                    onChange={onChange}
                    placeholder={placeholder}
                    className={`vdbs-control vdbs-control--bare vdbs-control--size-${size}`}
                />
            </div>
            <Button type="submit" size={size}>
                {buttonLabel}
            </Button>
        </div>
    );
}
