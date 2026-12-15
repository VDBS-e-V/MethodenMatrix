import { describe, it, expect } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import PasswordInput from '../PasswordInput';

describe('PasswordInput', () => {
    it('verbirgt das Passwort standardmäßig und zeigt es nach Klick auf den Umschalter', () => {
        render(<PasswordInput name="secret" value="geheim" onChange={() => {}} />);
        const input = screen.getByLabelText('Passwort');
        expect(input).toHaveAttribute('type', 'password');

        fireEvent.click(screen.getByRole('button', { name: 'Passwort anzeigen' }));
        expect(input).toHaveAttribute('type', 'text');
        expect(screen.getByRole('button', { name: 'Passwort verbergen' })).toBeInTheDocument();
    });

    it('setzt autoComplete abhängig von isNew', () => {
        const { rerender } = render(<PasswordInput name="secret" value="" onChange={() => {}} />);
        expect(screen.getByLabelText('Passwort')).toHaveAttribute('autoComplete', 'current-password');

        rerender(<PasswordInput name="secret" value="" onChange={() => {}} isNew />);
        expect(screen.getByLabelText('Passwort')).toHaveAttribute('autoComplete', 'new-password');
    });

    it('verknüpft eine Anforderungsliste über aria-describedby', () => {
        render(<PasswordInput name="secret" value="" onChange={() => {}} rules={['Mindestens 8 Zeichen']} />);
        const input = screen.getByLabelText('Passwort');
        expect(input).toHaveAttribute('aria-describedby', 'field-secret-rules');
        expect(screen.getByText('Mindestens 8 Zeichen')).toBeInTheDocument();
    });
});
