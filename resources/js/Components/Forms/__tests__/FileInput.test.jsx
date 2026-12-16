import { describe, it, expect } from 'vitest';
import { render, screen } from '@testing-library/react';
import FileInput from '../FileInput';

describe('FileInput', () => {
    it('rendert ein natives Dateiauswahl-Feld, über Label referenziert', () => {
        render(<FileInput name="file" label="Importdatei" labelHidden />);
        const input = screen.getByLabelText('Importdatei');
        expect(input).toHaveAttribute('type', 'file');
    });

    it('zeigt eine Fehlermeldung und markiert das Feld als ungültig', () => {
        render(<FileInput name="file" label="Importdatei" error="Bitte eine Datei auswählen." />);
        expect(screen.getByLabelText('Importdatei')).toHaveAttribute('aria-invalid', 'true');
        expect(screen.getByText('Bitte eine Datei auswählen.')).toBeInTheDocument();
    });
});
