import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import FlashMessages from '@/components/app/FlashMessages';
import {
    clearAnnouncedFlashMessages,
    markFlashAnnounced,
    resetAlertState,
} from '@/services/alerts';

const { flash } = vi.hoisted(() => ({
    flash: { success: null as string | null, error: null as string | null },
}));

vi.mock('@inertiajs/react', () => ({
    usePage: () => ({ props: { flash } }),
}));

describe('FlashMessages', () => {
    beforeEach(() => {
        flash.success = null;
        flash.error = null;
        resetAlertState();
    });

    it('muestra mensajes que no fueron anunciados como toast', () => {
        flash.success = 'Configuración actualizada.';

        render(<FlashMessages />);

        expect(screen.getByRole('status')).toHaveTextContent('Configuración actualizada.');
    });

    it('no duplica un mensaje ya mostrado por SweetAlert2', () => {
        flash.success = 'Cliente eliminado.';
        markFlashAnnounced('Cliente eliminado.');

        render(<FlashMessages />);

        expect(screen.queryByText('Cliente eliminado.')).not.toBeInTheDocument();
    });

    it('muestra errores del servidor que no fueron anunciados', () => {
        flash.error = 'No tienes permiso para realizar esta acción.';

        render(<FlashMessages />);

        expect(screen.getByRole('alert')).toHaveTextContent(
            'No tienes permiso para realizar esta acción.',
        );
    });

    it('vuelve a mostrar un mensaje después de limpiar los anuncios', () => {
        flash.success = 'Configuración actualizada.';
        markFlashAnnounced('Configuración actualizada.');
        clearAnnouncedFlashMessages();

        render(<FlashMessages />);

        expect(screen.getByRole('status')).toHaveTextContent('Configuración actualizada.');
    });
});
