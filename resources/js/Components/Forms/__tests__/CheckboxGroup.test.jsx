import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import CheckboxGroup from '../CheckboxGroup';

const OPTIONS = [
    { value: 'einzelarbeit', label: 'Einzelarbeit' },
    { value: 'plenum', label: 'Plenum' },
];

describe('CheckboxGroup', () => {
    it('zeigt alle Optionen mit ihrem Auswahlzustand', () => {
        render(
            <CheckboxGroup name="sozialform" legend="Sozialform" options={OPTIONS} selected={['plenum']} onToggle={() => {}} />
        );
        expect(screen.getByLabelText('Einzelarbeit')).not.toBeChecked();
        expect(screen.getByLabelText('Plenum')).toBeChecked();
    });

    it('ruft onToggle mit dem jeweiligen Optionswert auf', () => {
        const onToggle = vi.fn();
        render(<CheckboxGroup name="sozialform" legend="Sozialform" options={OPTIONS} selected={[]} onToggle={onToggle} />);
        fireEvent.click(screen.getByLabelText('Einzelarbeit'));
        expect(onToggle).toHaveBeenCalledWith('einzelarbeit');
    });

    it('erzeugt eindeutige Options-IDs je Gruppenname, um Kollisionen zu vermeiden', () => {
        render(<CheckboxGroup name="gruppe-a" legend="Gruppe A" options={OPTIONS} selected={[]} onToggle={() => {}} />);
        expect(screen.getByLabelText('Einzelarbeit')).toHaveAttribute('id', 'field-gruppe-a-einzelarbeit');
    });
});
