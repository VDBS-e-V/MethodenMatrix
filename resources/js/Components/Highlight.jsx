/**
 * Spiegelt die Vereinsportal-Komponente <x-vdbs.content.highlight>
 * (Angleichung an das Vereinsportal, 2026-12-20, Corporate-Design-Vorgabe):
 * grafisches Markenelement für kurze Botschaften, inline. Leicht geneigt,
 * keine Schatten, keine Farbverläufe, keine Animation.
 *
 * tone="lila": Lila-Fläche mit Mint-Schrift statt der Standard-Mint-Fläche
 * mit Lila-Schrift.
 */
export default function Highlight({ tone, children, className = '' }) {
    const classes = ['vdbs-highlight', tone === 'lila' && 'vdbs-highlight--lila', className]
        .filter(Boolean)
        .join(' ');

    return <span className={classes}>{children}</span>;
}
