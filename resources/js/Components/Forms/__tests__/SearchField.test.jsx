import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import SearchField from '../SearchField';

describe('SearchField', () => {
    it('rendert kein eigenes <form> (wird stets in ein bestehendes Formular eingebettet)', () => {
        const { container } = render(<SearchField value="" onChange={() => {}} />);
        expect(container.querySelector('form')).toBeNull();
    });

    it('ruft onChange bei Eingabe auf und zeigt den Such-Knopf mit eigenem Label', () => {
        const onChange = vi.fn();
        render(<SearchField value="" onChange={onChange} buttonLabel="Anwenden" />);
        fireEvent.change(screen.getByLabelText('Suche'), { target: { value: 'kennenlernen' } });
        expect(onChange).toHaveBeenCalledTimes(1);
        expect(screen.getByRole('button', { name: 'Anwenden' })).toHaveAttribute('type', 'submit');
    });
});
