import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import DeleteButton from '@/components/app/DeleteButton';

const { confirmDelete, UserFacingError } = vi.hoisted(() => ({
    confirmDelete: vi.fn(),
    UserFacingError: class UserFacingError extends Error {},
}));
const { router } = vi.hoisted(() => ({ router: { delete: vi.fn() } }));

vi.mock('@/services/alerts', () => ({ confirmDelete, UserFacingError }));
vi.mock('@inertiajs/react', () => ({ router }));

describe('DeleteButton', () => {
    beforeEach(() => {
        confirmDelete.mockReset();
        router.delete.mockReset();
        router.delete.mockImplementation((_href: string, options: Record<string, unknown>) => {
            const onSuccess = options.onSuccess as (page: unknown) => void;
            onSuccess({ props: { flash: { success: 'Cliente eliminado.' } } });
        });
    });

    it('no envía la petición si la confirmación se cancela', () => {
        confirmDelete.mockResolvedValue(false);

        render(<DeleteButton href="/app/alfa/customers/1" label="Ana López" resource="cliente" />);

        fireEvent.click(screen.getByRole('button', { name: 'Eliminar cliente Ana López' }));

        expect(confirmDelete).toHaveBeenCalledWith(
            expect.objectContaining({
                title: '¿Eliminar este cliente?',
                description: 'Se eliminará "Ana López". Esta acción no se puede deshacer.',
            }),
        );
        expect(router.delete).not.toHaveBeenCalled();
    });

    it('ejecuta la eliminación Inertia cuando se confirma', async () => {
        confirmDelete.mockImplementation(async (options: { onConfirm: () => unknown }) => {
            await options.onConfirm();
            return true;
        });

        render(<DeleteButton href="/app/alfa/customers/1" label="Ana López" resource="cliente" />);

        fireEvent.click(screen.getByRole('button', { name: 'Eliminar cliente Ana López' }));

        await waitFor(() => {
            expect(router.delete).toHaveBeenCalledTimes(1);
        });
        expect(router.delete).toHaveBeenCalledWith(
            '/app/alfa/customers/1',
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('usa artículo femenino cuando el recurso lo requiere', () => {
        confirmDelete.mockResolvedValue(false);

        render(
            <DeleteButton
                href="/app/alfa/branches/1"
                label="Sucursal Centro"
                resource="sucursal"
                gender="feminine"
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'Eliminar sucursal Sucursal Centro' }));

        expect(confirmDelete).toHaveBeenCalledWith(
            expect.objectContaining({ title: '¿Eliminar esta sucursal?' }),
        );
    });

    it('rechaza la eliminación cuando el servidor devuelve un error visible', async () => {
        confirmDelete.mockResolvedValue(false);
        router.delete.mockImplementation((_href: string, options: Record<string, unknown>) => {
            const onSuccess = options.onSuccess as (page: unknown) => void;
            onSuccess({ props: { flash: { error: 'El cliente tiene citas asociadas.' } } });
        });

        render(<DeleteButton href="/app/alfa/customers/1" label="Ana López" resource="cliente" />);
        fireEvent.click(screen.getByRole('button', { name: 'Eliminar cliente Ana López' }));

        const options = confirmDelete.mock.calls[0][0] as { onConfirm: () => Promise<unknown> };
        const rejection = await options.onConfirm().catch((error: unknown) => error);

        expect(rejection).toBeInstanceOf(UserFacingError);
        expect(rejection).toMatchObject({ message: 'El cliente tiene citas asociadas.' });
    });

    it('rechaza la eliminación cuando Inertia devuelve errores de validación', async () => {
        confirmDelete.mockResolvedValue(false);
        router.delete.mockImplementation((_href: string, options: Record<string, unknown>) => {
            const onError = options.onError as (errors: Record<string, string>) => void;
            onError({ message: 'El cliente no se puede eliminar.' });
        });

        render(<DeleteButton href="/app/alfa/customers/1" label="Ana López" resource="cliente" />);
        fireEvent.click(screen.getByRole('button', { name: 'Eliminar cliente Ana López' }));

        const options = confirmDelete.mock.calls[0][0] as { onConfirm: () => Promise<unknown> };
        const rejection = await options.onConfirm().catch((error: unknown) => error);

        expect(rejection).toBeInstanceOf(UserFacingError);
        expect(rejection).toMatchObject({ message: 'El cliente no se puede eliminar.' });
    });

    it('rechaza la eliminación si la petición termina sin éxito ni error', async () => {
        confirmDelete.mockResolvedValue(false);
        router.delete.mockImplementation((_href: string, options: Record<string, unknown>) => {
            const onFinish = options.onFinish as () => void;
            onFinish();
        });

        render(<DeleteButton href="/app/alfa/customers/1" label="Ana López" resource="cliente" />);
        fireEvent.click(screen.getByRole('button', { name: 'Eliminar cliente Ana López' }));

        const options = confirmDelete.mock.calls[0][0] as { onConfirm: () => Promise<unknown> };
        const rejection = await options.onConfirm().catch((error: unknown) => error);

        expect(rejection).toBeInstanceOf(UserFacingError);
        expect(rejection).toMatchObject({ message: 'No se pudo completar la eliminación.' });
    });

    it('muestra el estado de eliminación y bloquea el botón', () => {
        confirmDelete.mockImplementation(() => new Promise(() => undefined));

        render(<DeleteButton href="/app/alfa/customers/1" label="Ana López" resource="cliente" />);
        const button = screen.getByRole('button', { name: 'Eliminar cliente Ana López' });

        fireEvent.click(button);

        expect(button).toBeDisabled();
        expect(button).toHaveTextContent('Eliminando...');
        expect(router.delete).not.toHaveBeenCalled();
    });
});
