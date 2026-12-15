import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import Textarea from '../Textarea';

describe('Textarea', () => {
    it('rendert mit der angegebenen Zeilenzahl und ruft onChange auf', () => {
        const onChange = vi.fn();
        render(<Textarea name="beschreibung" label="Beschreibung" value="" onChange={onChange} rows={2} />);
        const textarea = screen.getByLabelText('Beschreibung');
        expect(textarea).toHaveAttribute('rows', '2');
        fireEvent.change(textarea, { target: { value: 'Text' } });
        expect(onChange).toHaveBeenCalledTimes(1);
    });
});
