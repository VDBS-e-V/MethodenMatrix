import { describe, it, expect, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import Input from '../Input';

describe('Input', () => {
    it('leitet die id aus dem name ab, wenn keine explizit gesetzt ist', () => {
        render(<Input name="titel" label="Titel" value="" onChange={() => {}} />);
        expect(screen.getByLabelText('Titel')).toHaveAttribute('id', 'field-titel');
    });

    it('ruft onChange bei Eingabe auf', () => {
        const onChange = vi.fn();
        render(<Input name="titel" label="Titel" value="" onChange={onChange} />);
        fireEvent.change(screen.getByLabelText('Titel'), { target: { value: 'Neuer Titel' } });
        expect(onChange).toHaveBeenCalledTimes(1);
    });

    it('wendet controlClassName auf das Eingabeelement an, nicht className', () => {
        render(
            <Input
                name="geheimnis"
                label="Geheimnis"
                value=""
                onChange={() => {}}
                className="aussen"
                controlClassName="font-mono"
            />
        );
        const input = screen.getByLabelText('Geheimnis');
        expect(input.className).toContain('font-mono');
        expect(input.className).not.toContain('aussen');
    });

    it('rendert prefix/suffix als Input-Group-Zusätze', () => {
        render(<Input name="max_size_mb" label="Maximale Größe" value="5" onChange={() => {}} suffix="MB" />);
        expect(screen.getByText('MB')).toBeInTheDocument();
    });

    it('setzt aria-invalid und verknüpft die Fehlermeldung bei einem Fehler', () => {
        render(<Input name="titel" label="Titel" value="" onChange={() => {}} error="Titel ist erforderlich." />);
        const input = screen.getByLabelText('Titel');
        expect(input).toHaveAttribute('aria-invalid', 'true');
        expect(input).toHaveAttribute('aria-describedby', 'field-titel-message');
    });
});
