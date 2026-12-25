import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import MultiSelect from '../MultiSelect';

const OPTIONS = [
    { value: 'kennenlernen', label: 'Kennenlernen' },
    { value: 'warmup', label: 'Warm-up' },
];

describe('MultiSelect', () => {
    it('zeigt den Platzhalter, solange nichts ausgewählt ist, und öffnet die Optionsliste erst auf Klick', () => {
        render(<MultiSelect name="phase" legend="Phase" options={OPTIONS} selected={[]} onChange={() => {}} />);
        expect(screen.getByText('Bitte wählen')).toBeInTheDocument();
        expect(screen.queryByLabelText('Kennenlernen')).not.toBeVisible();

        fireEvent.click(screen.getByRole('button', { name: 'Phase: Auswahl öffnen' }));
        expect(screen.getByLabelText('Kennenlernen')).toBeVisible();
    });

    it('zeigt ausgewählte Optionen als Chips statt des Platzhalters', () => {
        const { container } = render(
            <MultiSelect name="phase" legend="Phase" options={OPTIONS} selected={['warmup']} onChange={() => {}} />
        );
        expect(screen.queryByText('Bitte wählen')).not.toBeInTheDocument();
        expect(container.querySelector('.vdbs-multiselect__chip')).toHaveTextContent('Warm-up');
    });

    it('ruft onChange mit der vollständigen neuen Auswahl auf, wenn eine Option angehakt wird', () => {
        const onChange = vi.fn();
        render(<MultiSelect name="phase" legend="Phase" options={OPTIONS} selected={['warmup']} onChange={onChange} />);
        fireEvent.click(screen.getByRole('button', { name: 'Phase: Auswahl öffnen' }));
        fireEvent.click(screen.getByLabelText('Kennenlernen'));
        expect(onChange).toHaveBeenCalledWith(['warmup', 'kennenlernen']);
    });

    it('entfernt eine Auswahl über den Chip-Entfernen-Knopf, ohne die Liste zu öffnen', () => {
        const onChange = vi.fn();
        render(<MultiSelect name="phase" legend="Phase" options={OPTIONS} selected={['warmup']} onChange={onChange} />);
        fireEvent.click(screen.getByRole('button', { name: 'Warm-up entfernen' }));
        expect(onChange).toHaveBeenCalledWith([]);
        expect(screen.queryByLabelText('Kennenlernen')).not.toBeVisible();
    });

    it('schließt die Liste bei Escape und gibt den Fokus an den Öffnen-Knopf zurück', () => {
        render(<MultiSelect name="phase" legend="Phase" options={OPTIONS} selected={[]} onChange={() => {}} />);
        const toggle = screen.getByRole('button', { name: 'Phase: Auswahl öffnen' });
        fireEvent.click(toggle);
        expect(screen.getByLabelText('Kennenlernen')).toBeVisible();

        fireEvent.keyDown(document, { key: 'Escape' });
        expect(screen.queryByLabelText('Kennenlernen')).not.toBeVisible();
        expect(toggle).toHaveFocus();
    });
});
