/**
 * Spiegelt die Vereinsportal-Komponente <x-vdbs.content.knowledge-box>
 * (Angleichung an das Vereinsportal, 2026-12-20, Corporate-Design-Vorgabe):
 * Pastellmint-Fläche für Hintergrundwissen und Fakten. Überschrift
 * Dunkelmint, Fließtext Anthrazit.
 */
export default function KnowledgeBox({ heading, children, className = '' }) {
    const classes = ['vdbs-knowledge-box', className].filter(Boolean).join(' ');

    return (
        <div className={classes}>
            {heading && <p className="vdbs-knowledge-box__heading">{heading}</p>}
            <div className="vdbs-knowledge-box__body">{children}</div>
        </div>
    );
}
