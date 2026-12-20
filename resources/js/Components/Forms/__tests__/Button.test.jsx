import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import Button from '../Button';

describe('Button', () => {
    it.each([
        ['primary', 'vdbs-btn--form-solid'],
        ['secondary', 'vdbs-btn--form-solid'],
        ['danger', 'vdbs-btn--form-solid'],
        ['tertiary', 'vdbs-btn--form-outline'],
        ['text', 'vdbs-btn--form-text'],
        ['danger-text', 'vdbs-btn--form-text'],
        ['activating', 'vdbs-btn--form-solid'],
    ])('ordnet der Rolle %s die Form %s zu', (variant, form) => {
        render(<Button variant={variant}>Weiter</Button>);
        expect(screen.getByRole('button')).toHaveClass(`vdbs-btn--${variant}`, form);
    });

    it('verwendet standardmäßig type="button" (kein versehentliches Formular-Submit)', () => {
        render(<Button>Abbrechen</Button>);
        expect(screen.getByRole('button')).toHaveAttribute('type', 'button');
    });

    it('ruft onClick auf', () => {
        const onClick = vi.fn();
        render(<Button onClick={onClick}>Speichern</Button>);
        fireEvent.click(screen.getByRole('button'));
        expect(onClick).toHaveBeenCalledTimes(1);
    });
});
