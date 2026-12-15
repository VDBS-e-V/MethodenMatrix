import { IconCircleAlert } from './icons';

/**
 * Checkbox-Gruppe mit Legende, 1:1 aus dem Vereinsportal übernommen
 * (vdbs-fieldset/vdbs-choice-group, siehe docs/DECISIONS.md,
 * 2026-12-15). `options` als Array aus `{ value, label }`; `selected`
 * die Liste der ausgewählten Werte, `onToggle(value)` wird je Option
 * aufgerufen. `name` dient nur der Erzeugung eindeutiger Options-Ids
 * (verhindert Kollisionen, wenn mehrere Gruppen mit gleichen Werten auf
 * derselben Seite stehen), sendet selbst keinen Formularwert.
 */
export default function CheckboxGroup({ name, legend, legendHidden, hint, error, options, selected, onToggle, layout = 'list', className = '' }) {
    const groupClasses = ['vdbs-fieldset', error && 'vdbs-fieldset--error', className].filter(Boolean).join(' ');
    const optionsClasses = ['vdbs-choice-group', `vdbs-choice-group--${layout}`].join(' ');

    return (
        <fieldset className={groupClasses}>
            <legend className={['vdbs-fieldset__legend', legendHidden && 'vdbs-sr-only'].filter(Boolean).join(' ')}>{legend}</legend>

            {hint && <p className="vdbs-field__hint">{hint}</p>}

            <div className={optionsClasses}>
                <div className="vdbs-choice-group__options">
                    {options.map((option) => {
                        const optionId = `field-${name ?? legend}-${option.value}`;

                        return (
                            <div key={option.value} className="vdbs-choice vdbs-choice--checkbox">
                                <div className="vdbs-choice__row">
                                    <input
                                        className="vdbs-choice__input"
                                        type="checkbox"
                                        id={optionId}
                                        checked={selected.includes(option.value)}
                                        onChange={() => onToggle(option.value)}
                                    />
                                    <label className="vdbs-choice__label" htmlFor={optionId}>
                                        {option.label}
                                    </label>
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>

            {error && (
                <p className="vdbs-field__message vdbs-field__message--error">
                    <IconCircleAlert />
                    <span>{error}</span>
                </p>
            )}
        </fieldset>
    );
}
