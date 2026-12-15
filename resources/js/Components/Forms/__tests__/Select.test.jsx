import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import Select from '../Select';

const OPTIONS = [
    { value: '1', label: 'Kennenlernen' },
    { value: '2', label: 'Vertiefung' },
];

describe('Select', () => {
    it('markiert die Platzhalter-Option bei einem Pflichtfeld als nicht wählbar', () => {
        render(
            <Select name="phase" label="Phase" options={OPTIONS} placeholder="Phase wählen…" value="" onChange={() => {}} required />
        );
        expect(screen.getByText('Phase wählen…')).toBeDisabled();
    });

    it('lässt die Platzhalter-Option ohne Pflichtfeld wählbar', () => {
        render(<Select name="phase" label="Phase" options={OPTIONS} placeholder="Phase wählen…" value="" onChange={() => {}} />);
        expect(screen.getByText('Phase wählen…')).not.toBeDisabled();
    });

    it('rendert alle übergebenen Optionen', () => {
        render(<Select name="phase" label="Phase" options={OPTIONS} value="1" onChange={() => {}} />);
        expect(screen.getByText('Kennenlernen')).toBeInTheDocument();
        expect(screen.getByText('Vertiefung')).toBeInTheDocument();
    });

    it('ruft onChange bei Auswahl auf', () => {
        const onChange = vi.fn();
        render(<Select name="phase" label="Phase" options={OPTIONS} value="1" onChange={onChange} />);
        fireEvent.change(screen.getByLabelText('Phase'), { target: { value: '2' } });
        expect(onChange).toHaveBeenCalledTimes(1);
    });
});
