import { Link } from '@inertiajs/react';
import { IconArrowRight } from './Forms/icons';

/**
 * Karte für eine klickbare Liste gleichartiger Einträge (hier:
 * Workshop-Reihen), 1:1 aus dem Vereinsportal übernommen (`vdbs-teaser`,
 * `<x-vdbs.cards.teaser>`, siehe docs/DECISIONS.md). Reduziert um die dort
 * zusätzlich vorhandenen Bild-/Varianten-/Ton-Optionen (image, variant,
 * tone, ratio, credit) - für die MethodenMatrix bislang nirgends benötigt
 * (reine Textkarten ohne Bilder), kann bei Bedarf ergänzt werden. Die
 * ganze Karte ist über den Titel-Link klickbar (CSS `::after` in
 * `vdbs-teaser.css`), die Pfeilfläche rechts unten ist rein dekorativ.
 * Inertia-`Link` statt einfachem `<a>`, da das Ziel immer eine interne
 * Route ist (anders als z. B. der Vereinsportal-Link in Navigation.jsx).
 */
export default function Teaser({ title, href, text, category, level = 3, className = '' }) {
    const Heading = `h${Math.max(2, Math.min(5, level))}`;

    return (
        <article className={['vdbs-teaser', className].filter(Boolean).join(' ')}>
            <div className="vdbs-teaser__body">
                <Heading className="vdbs-teaser__title">
                    <Link className="vdbs-teaser__link" href={href}>
                        {title}
                    </Link>
                </Heading>
                {text && <p className="vdbs-teaser__text">{text}</p>}
                <p className="vdbs-teaser__footer">
                    {category && <span className="vdbs-teaser__category">{category}</span>}
                    <span className="vdbs-teaser__arrow" aria-hidden="true">
                        <IconArrowRight width={22} height={22} />
                    </span>
                </p>
            </div>
        </article>
    );
}
