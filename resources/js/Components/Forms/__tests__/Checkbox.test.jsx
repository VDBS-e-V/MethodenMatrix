import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import Checkbox from '../Checkbox';

describe('Checkbox', () => {
    it('zeigt den aktuellen Zustand und meldet Änderungen', () => {
        const onChange = vi.fn();
        render(<Checkbox name="material" label="Material erforderlich" checked={false} onChange={onChange} />);
        const checkbox = screen.getByLabelText('Material erforderlich');
        expect(checkbox).not.toBeChecked();
        fireEvent.click(checkbox);
        expect(onChange).toHaveBeenCalledTimes(1);
    });

    it('zeigt eine Fehlermeldung an', () => {
        render(<Checkbox name="material" label="Material erforderlich" checked={false} onChange={() => {}} error="Pflichtfeld" />);
        expect(screen.getByText('Pflichtfeld')).toBeInTheDocument();
    });
});
