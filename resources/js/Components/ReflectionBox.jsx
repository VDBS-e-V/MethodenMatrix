/**
 * Spiegelt die Vereinsportal-Komponente <x-vdbs.content.reflection-box>
 * (Angleichung an das Vereinsportal, 2026-12-20, Corporate-Design-Vorgabe):
 * Pastelllila-Fläche für Reflexions- und Diskussionsfragen. Überschrift
 * Markenlila, Fließtext Anthrazit.
 *
 * prompt=true: kurze Impulsfrage, Überschrift in NeulandFont statt Lato
 * (Styleguide Kap. 5, nur für kurze, plakative Botschaften - nicht für
 * lange Fragen oder Fließtext verwenden).
 */
export default function ReflectionBox({ heading, prompt = false, children, className = '' }) {
    const classes = ['vdbs-reflection-box', className].filter(Boolean).join(' ');
    const headingClasses = ['vdbs-reflection-box__heading', prompt && 'vdbs-reflection-box__heading--prompt']
        .filter(Boolean)
        .join(' ');

    return (
        <div className={classes}>
            {heading && <p className={headingClasses}>{heading}</p>}
            <div className="vdbs-reflection-box__body">{children}</div>
        </div>
    );
}
