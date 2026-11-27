import { beforeEach, describe, expect, it, vi } from 'vitest';
import {
    clearAnnouncedFlashMessages,
    confirmAction,
    confirmDelete,
    isFlashAnnounced,
    markFlashAnnounced,
    resetAlertState,
    showToast,
    UserFacingError,
} from '@/services/alerts';

const { fire } = vi.hoisted(() => ({ fire: vi.fn() }));

vi.mock('sweetalert2', () => ({
    default: { fire },
}));

describe('servicio de alertas', () => {
    beforeEach(() => {
        fire.mockReset();
        fire.mockResolvedValue({ isConfirmed: true });
        resetAlertState();
    });

    it('no ejecuta la acción cuando se cancela la confirmación', async () => {
        const onConfirm = vi.fn();
        fire.mockResolvedValueOnce({ isConfirmed: false });

        const confirmed = await confirmDelete({
            title: '¿Eliminar este cliente?',
            description: 'Se eliminará "Ana".',
            onConfirm,
        });

        expect(confirmed).toBe(false);
        expect(onConfirm).not.toHaveBeenCalled();
        expect(fire).toHaveBeenCalledTimes(1);
        expect(fire).toHaveBeenCalledWith(
            expect.objectContaining({
                title: '¿Eliminar este cliente?',
                icon: 'warning',
                showCancelButton: true,
                buttonsStyling: false,
                focusCancel: true,
            }),
        );
    });

    it('muestra éxito solo después de que el servidor confirma la eliminación', async () => {
        const onConfirm = vi.fn(async () => 'Cliente eliminado.');

        const confirmed = await confirmDelete({
            title: '¿Eliminar este cliente?',
            onConfirm,
        });

        expect(confirmed).toBe(true);
        expect(onConfirm).toHaveBeenCalledTimes(1);
        expect(fire).toHaveBeenNthCalledWith(
            2,
            expect.objectContaining({
                toast: true,
                icon: 'success',
                title: 'Cliente eliminado.',
            }),
        );
        expect(isFlashAnnounced('Cliente eliminado.')).toBe(true);
    });

    it('muestra el mensaje permitido cuando la eliminación falla', async () => {
        const onConfirm = vi.fn(async () => {
            throw new UserFacingError('El cliente tiene citas asociadas.');
        });

        const confirmed = await confirmDelete({
            title: '¿Eliminar este cliente?',
            onConfirm,
        });

        expect(confirmed).toBe(false);
        expect(fire).toHaveBeenNthCalledWith(
            2,
            expect.objectContaining({
                toast: true,
                icon: 'error',
                title: 'El cliente tiene citas asociadas.',
            }),
        );
    });

    it('oculta detalles técnicos cuando la eliminación falla', async () => {
        const onConfirm = vi.fn(async () => {
            throw new Error('SQLSTATE[23000]: integridad referencial');
        });

        const confirmed = await confirmDelete({
            title: '¿Eliminar este cliente?',
            errorMessage: 'No se pudo eliminar el cliente.',
            onConfirm,
        });

        expect(confirmed).toBe(false);
        expect(fire).toHaveBeenNthCalledWith(
            2,
            expect.objectContaining({
                toast: true,
                icon: 'error',
                title: 'No se pudo eliminar el cliente.',
            }),
        );
    });

    it('muestra el mensaje permitido cuando falla una acción', async () => {
        const onConfirm = vi.fn(async () => {
            throw new UserFacingError('No se pudo actualizar el estado del barbero.');
        });

        const confirmed = await confirmAction({
            title: '¿Activar barbero?',
            onConfirm,
        });

        expect(confirmed).toBe(false);
        expect(onConfirm).toHaveBeenCalledTimes(1);
        expect(fire).toHaveBeenNthCalledWith(
            2,
            expect.objectContaining({
                toast: true,
                icon: 'error',
                title: 'No se pudo actualizar el estado del barbero.',
            }),
        );
    });

    it('aplica la clase visual del tono en los toast', async () => {
        await showToast('No se pudo guardar.', 'error');

        expect(fire).toHaveBeenCalledWith(
            expect.objectContaining({
                toast: true,
                icon: 'error',
                title: 'No se pudo guardar.',
                customClass: expect.objectContaining({
                    icon: 'swal-tail-icon swal-tail-icon-error',
                }),
            }),
        );
    });

    it('permite limpiar mensajes ya anunciados', () => {
        markFlashAnnounced('Cambios guardados.');
        expect(isFlashAnnounced('Cambios guardados.')).toBe(true);

        clearAnnouncedFlashMessages();

        expect(isFlashAnnounced('Cambios guardados.')).toBe(false);
    });

    it('evita solicitudes duplicadas mientras una eliminación está en curso', async () => {
        let release: (() => void) | undefined;
        const onConfirm = vi.fn(
            () =>
                new Promise<string | void>((resolve) => {
                    release = () => resolve();
                }),
        );

        const first = confirmDelete({ title: 'Eliminar', onConfirm });
        await new Promise((resolve) => setTimeout(resolve, 0));

        const second = await confirmDelete({ title: 'Eliminar', onConfirm });

        expect(second).toBe(false);
        expect(onConfirm).toHaveBeenCalledTimes(1);

        release?.();
        await expect(first).resolves.toBe(true);
    });
});
