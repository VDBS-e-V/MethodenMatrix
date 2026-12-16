import { describe, it, expect } from 'vitest';
import { render, screen } from '@testing-library/react';
import Alert from '../Alert';

describe('Alert', () => {
    it('verwendet role="alert" nur für die Fehler-Variante', () => {
        render(<Alert variant="error">Fehlertext</Alert>);
        expect(screen.getByRole('alert')).toHaveTextContent('Fehlertext');
    });

    it.each(['info', 'success', 'warning'])('verwendet role="status" für die Variante %s', (variant) => {
        render(<Alert variant={variant}>Hinweistext</Alert>);
        expect(screen.getByRole('status')).toHaveTextContent('Hinweistext');
    });

    it('fällt bei unbekannter Variante auf "info" zurück', () => {
        const { container } = render(<Alert variant="unbekannt">Text</Alert>);
        expect(container.firstChild).toHaveClass('vdbs-alert--info');
    });

    it('zeigt einen optionalen Titel fett hervorgehoben', () => {
        render(
            <Alert variant="warning" title="Bitte entscheiden">
                Weiterer Text
            </Alert>
        );
        expect(screen.getByText('Bitte entscheiden').tagName).toBe('STRONG');
    });
});
