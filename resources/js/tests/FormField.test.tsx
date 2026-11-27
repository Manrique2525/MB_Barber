import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import FormField from '@/components/app/FormField';

describe('FormField', () => {
    it('asocia la etiqueta y marca el campo obligatorio', () => {
        render(
            <FormField label="Nombre" required>
                <input className="input" />
            </FormField>,
        );

        const input = screen.getByLabelText(/Nombre/);

        expect(input).toHaveAttribute('required');
        expect(screen.getByText('(obligatorio)')).toBeInTheDocument();
    });

    it('conecta pistas y errores con el campo', () => {
        render(
            <FormField label="Correo" hint="Usa tu correo principal">
                <input type="email" />
            </FormField>,
        );

        const input = screen.getByLabelText('Correo');
        const hintId = input.getAttribute('aria-describedby');

        expect(hintId).toBeTruthy();
        expect(document.getElementById(hintId ?? '')).toHaveTextContent('Usa tu correo principal');
    });

    it('anuncia el error y lo asocia al campo', () => {
        render(
            <FormField label="Correo" error="El correo es obligatorio">
                <input type="email" />
            </FormField>,
        );

        const input = screen.getByLabelText('Correo');
        const errorId = input.getAttribute('aria-describedby');

        expect(input).toHaveAttribute('aria-invalid', 'true');
        expect(document.getElementById(errorId ?? '')).toHaveTextContent(
            'El correo es obligatorio',
        );
        expect(screen.getByRole('alert')).toHaveTextContent('El correo es obligatorio');
    });
});
