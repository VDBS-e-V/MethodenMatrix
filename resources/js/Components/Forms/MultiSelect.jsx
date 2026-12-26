import { useEffect, useRef, useState } from 'react';
import { IconChevronDown, IconX } from './icons';

/**
 * Mehrfachauswahl als Dropdown statt Checkbox-Liste (Rückmeldung
 * 2026-12-25, siehe docs/DECISIONS.md): geschlossenes Feld zeigt die
 * Auswahl als Chips, Klick öffnet eine Checkbox-Liste darunter -
 * Funktion bleibt identisch zu `CheckboxGroup` (Mehrfachauswahl über
 * `selected`/`onChange`), nur die Darstellung wird kompakter.
 *
 * Nach dem Vorbild von `<x-vdbs.forms.multi-select>` im Vereinsportal
 * (`vdbs-multiselect`-Klassen 1:1 übernommen), aber als eigenständige
 * React-Komponente statt der dortigen Blade-Vorlage mit progressiver
 * Verbesserung ohne JavaScript - React läuft ohnehin nur mit aktivem
 * JavaScript (gleiche Begründung wie bei `PasswordInput`), daher kein
 * `vdbs-js`/`vdbs-js-only`-Unterschied nötig, nur der direkt
 * interaktive Zustand.
 *
 * `options` als Array aus `{ value, label }`; `selected` die Liste der
 * ausgewählten Werte; `onChange(nextSelected)` wird mit der kompletten
 * neuen Auswahl aufgerufen (nicht nur dem geänderten Wert), analog zu
 * `Select`/`Input`, da hier - anders als bei `CheckboxGroup::onToggle` -
 * auch das Entfernen per Chip-Button denselben Callback nutzt.
 */
export default function MultiSelect({
    name, legend, legendHidden, options, selected, onChange, placeholder = 'Bitte wählen', className = '',
}) {
    const [open, setOpen] = useState(false);
    const rootRef = useRef(null);
    const toggleRef = useRef(null);
    const panelId = `field-${name}-panel`;

    useEffect(() => {
        if (!open) return undefined;

        function handlePointerDown(event) {
            if (!rootRef.current?.contains(event.target)) {
                setOpen(false);
            }
        }

        function handleKeyDown(event) {
            if (event.key === 'Escape') {
                setOpen(false);
                toggleRef.current?.focus();
            }
        }

        document.addEventListener('mousedown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('mousedown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    function toggleOption(value) {
        onChange(selected.includes(value) ? selected.filter((item) => item !== value) : [...selected, value]);
    }

    function removeOption(event, value) {
        event.stopPropagation();
        onChange(selected.filter((item) => item !== value));
    }

    const selectedOptions = options.filter((option) => selected.includes(option.value));

    return (
        <fieldset className={['vdbs-fieldset', className].filter(Boolean).join(' ')} ref={rootRef}>
            <legend className={['vdbs-fieldset__legend', legendHidden && 'vdbs-sr-only'].filter(Boolean).join(' ')}>
                {legend}
            </legend>

            <div className={['vdbs-multiselect', open && 'is-open'].filter(Boolean).join(' ')}>
                <div
                    className="vdbs-multiselect__control vdbs-control vdbs-control--size-m"
                    onClick={() => setOpen((value) => !value)}
                >
                    {selectedOptions.length > 0 ? (
                        <ul className="vdbs-multiselect__chips">
                            {selectedOptions.map((option) => (
                                <li key={option.value} className="vdbs-multiselect__chip">
                                    {option.label}
                                    <button
                                        type="button"
                                        className="vdbs-multiselect__remove"
                                        onClick={(event) => removeOption(event, option.value)}
                                        aria-label={`${option.label} entfernen`}
                                    >
                                        <IconX width={14} height={14} />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <span className="vdbs-multiselect__placeholder">{placeholder}</span>
                    )}
                    <button
                        type="button"
                        ref={toggleRef}
                        className="vdbs-multiselect__toggle"
                        aria-expanded={open}
                        aria-controls={panelId}
                        aria-label={`${legend}: Auswahl ${open ? 'schließen' : 'öffnen'}`}
                        onClick={(event) => {
                            event.stopPropagation();
                            setOpen((value) => !value);
                        }}
                    >
                        <IconChevronDown className="vdbs-icon" width={18} height={18} />
                    </button>
                </div>

                <div className="vdbs-multiselect__panel" id={panelId} hidden={!open}>
                    <div className="vdbs-multiselect__options">
                        {options.map((option) => {
                            const optionId = `field-${name}-${option.value}`;

                            return (
                                <div key={option.value} className="vdbs-choice vdbs-choice--checkbox vdbs-multiselect__option">
                                    <div className="vdbs-choice__row">
                                        <input
                                            className="vdbs-choice__input"
                                            type="checkbox"
                                            id={optionId}
                                            checked={selected.includes(option.value)}
                                            onChange={() => toggleOption(option.value)}
                                        />
                                        <label className="vdbs-choice__label" htmlFor={optionId}>{option.label}</label>
                                    </div>
                                </div>
                            );
                        })}
                        {options.length === 0 && <p className="vdbs-multiselect__empty">Keine Optionen</p>}
                    </div>
                </div>
            </div>
        </fieldset>
    );
}
