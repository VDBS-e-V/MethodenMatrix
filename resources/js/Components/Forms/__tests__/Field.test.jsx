import { describe, it, expect } from 'vitest';
import { render, screen } from '@testing-library/react';
import Field, { fieldIds } from '../Field';

describe('fieldIds', () => {
    it('erzeugt keine IDs ohne Hinweis/Meldung', () => {
        const { hintId, messageId, describedBy } = fieldIds('feld-1');
        expect(hintId).toBeUndefined();
        expect(messageId).toBeUndefined();
        expect(describedBy).toBeUndefined();
    });

    it('erzeugt Hinweis- und Meldungs-ID und kombiniert sie in describedBy', () => {
        const { hintId, messageId, describedBy } = fieldIds('feld-1', { hasHint: true, hasMessage: true });
        expect(hintId).toBe('feld-1-hint');
        expect(messageId).toBe('feld-1-message');
        expect(describedBy).toBe('feld-1-hint feld-1-message');
    });
});

describe('Field', () => {
    it('verknüpft Label und Steuerelement über htmlFor/id', () => {
        render(
            <Field id="titel" label="Titel">
                <input id="titel" />
            </Field>
        );
        expect(screen.getByLabelText('Titel')).toBeInTheDocument();
    });

    it('zeigt ein Pflichtfeld-Kennzeichen mit Screenreader-Text', () => {
        render(
            <Field id="titel" label="Titel" required>
                <input id="titel" />
            </Field>
        );
        expect(screen.getByText('*')).toBeInTheDocument();
        expect(screen.getByText('(Pflichtfeld)')).toBeInTheDocument();
    });

    it('zeigt eine Fehlermeldung mit dem Präfix "Fehler:" für Screenreader', () => {
        render(
            <Field id="titel" label="Titel" error="Titel ist erforderlich.">
                <input id="titel" />
            </Field>
        );
        expect(screen.getByText('Titel ist erforderlich.')).toBeInTheDocument();
        expect(screen.getByText('Fehler:')).toBeInTheDocument();
    });

    it('zeigt bei gleichzeitigem Fehler und Erfolg nur den Fehler', () => {
        render(
            <Field id="titel" label="Titel" error="Fehlertext" success="Erfolgstext">
                <input id="titel" />
            </Field>
        );
        expect(screen.getByText('Fehlertext')).toBeInTheDocument();
        expect(screen.queryByText('Erfolgstext')).not.toBeInTheDocument();
    });
});
