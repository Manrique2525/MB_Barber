import ServicesIndex from '@/pages/App/Services/Index';
import type { ServicesIndexProps } from '@/types';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { usePageMock, routerGetMock, routerPatchMock, confirmActionMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    routerGetMock: vi.fn(),
    routerPatchMock: vi.fn(),
    confirmActionMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: {
        get: routerGetMock,
        patch: routerPatchMock,
        delete: vi.fn(),
        on: vi.fn(() => vi.fn()),
    },
    usePage: () => usePageMock(),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@/services/alerts', () => ({
    confirmAction: confirmActionMock,
    confirmDelete: vi.fn(),
    UserFacingError: class UserFacingError extends Error {},
}));

const baseProps = {
    appName: 'MB Barber',
    url: '/app/acme/services',
    auth: null,
    own_barber: null,
    tenant: {
        public_id: 'tenant-1',
        name: 'Acme',
        slug: 'acme',
        currency_code: 'MXN',
        currency_scale: 2,
    },
    role: null,
    permissions: ['services.view', 'services.create', 'services.update', 'services.delete'],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
    services: {
        data: [
            {
                public_id: 'service-1',
                name: 'Corte clásico',
                description: 'Corte con acabado tradicional.',
                duration_minutes: 90,
                buffer_before_minutes: 5,
                buffer_after_minutes: 10,
                price: '350.50',
                price_display: 'MXN 350.50',
                tax_included: true,
                is_active: true,
                created_at: '2026-11-20T10:00:00.000000Z',
                updated_at: '2026-11-26T10:00:00.000000Z',
            },
        ],
        current_page: 1,
        last_page: 2,
        per_page: 15,
        from: 1,
        to: 1,
        total: 21,
    },
    filters: {
        q: '',
        status: 'all',
        per_page: 15,
    },
    summary: {
        total: 21,
        active: 18,
        inactive: 3,
    },
} as ServicesIndexProps;

describe('ServicesIndex catálogo', () => {
    beforeEach(() => {
        usePageMock.mockReset();
        routerGetMock.mockReset();
        routerPatchMock.mockReset();
        confirmActionMock.mockReset();
        confirmActionMock.mockResolvedValue(false);
        routerGetMock.mockImplementation((_url, _data, options) => options?.onFinish?.());
        routerPatchMock.mockImplementation((_url, _data, options) => options?.onSuccess?.({}));
    });

    it('muestra métricas reales, filtros y acciones del catálogo', () => {
        usePageMock.mockReturnValue({ props: baseProps });

        render(<ServicesIndex {...baseProps} />);

        expect(screen.getByText('Total de servicios')).toBeInTheDocument();
        expect(screen.getByText('21')).toBeInTheDocument();
        expect(screen.getByText('18')).toBeInTheDocument();
        expect(screen.getByText('3')).toBeInTheDocument();
        expect(screen.getByPlaceholderText('Nombre o descripción')).toBeInTheDocument();
        expect(screen.getByLabelText('Estado')).toBeInTheDocument();
        expect(screen.getByText('Corte clásico')).toBeInTheDocument();
        expect(screen.getByText('MXN 350.50')).toBeInTheDocument();
        expect(screen.getByText('1 h 30 min')).toBeInTheDocument();
        expect(screen.getByText('service-1')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Nuevo servicio' })).toHaveAttribute(
            'href',
            '/app/acme/services/create',
        );
        expect(screen.getByRole('link', { name: 'Ver' })).toHaveAttribute(
            'href',
            '/app/acme/services/service-1',
        );
        expect(screen.getByRole('link', { name: 'Editar' })).toHaveAttribute(
            'href',
            '/app/acme/services/service-1/edit',
        );
    });

    it('aplica búsqueda, estado y tamaño de página', () => {
        usePageMock.mockReturnValue({ props: baseProps });

        render(<ServicesIndex {...baseProps} />);

        fireEvent.change(screen.getByPlaceholderText('Nombre o descripción'), {
            target: { value: 'Corte' },
        });
        fireEvent.change(screen.getByLabelText('Estado'), { target: { value: 'active' } });
        fireEvent.change(screen.getByLabelText('Por página'), { target: { value: '10' } });
        fireEvent.submit(screen.getByRole('button', { name: 'Filtrar' }).closest('form')!);

        expect(routerGetMock).toHaveBeenCalledWith(
            '/app/acme/services',
            { q: 'Corte', status: 'active', per_page: 10, page: 1 },
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        );
    });

    it('conserva los filtros en la paginación', () => {
        const props = {
            ...baseProps,
            filters: { q: 'Corte', status: 'active', per_page: 10 },
        } as ServicesIndexProps;
        usePageMock.mockReturnValue({ props });

        render(<ServicesIndex {...props} />);

        expect(screen.getByRole('link', { name: 'Página siguiente' })).toHaveAttribute(
            'href',
            '/app/acme/services?page=2&q=Corte&status=active&per_page=10',
        );
    });

    it('muestra errores de carga cuando llegan en el flash', () => {
        const props = {
            ...baseProps,
            flash: { error: 'No se pudo cargar el catálogo.' },
        } as ServicesIndexProps;
        usePageMock.mockReturnValue({ props });

        render(<ServicesIndex {...props} />);

        expect(screen.getByRole('alert')).toHaveTextContent('No se pudo cargar el catálogo.');
    });

    it('pide confirmación antes de cambiar el estado del servicio', async () => {
        confirmActionMock.mockImplementation(async (options) => {
            await options.onConfirm();
            return true;
        });
        usePageMock.mockReturnValue({ props: baseProps });

        render(<ServicesIndex {...baseProps} />);

        fireEvent.click(screen.getByRole('button', { name: 'Desactivar Corte clásico' }));

        await waitFor(() => {
            expect(confirmActionMock).toHaveBeenCalledWith(
                expect.objectContaining({ title: '¿Desactivar este servicio?' }),
            );
        });
        expect(routerPatchMock).toHaveBeenCalledWith(
            '/app/acme/services/service-1/toggle',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });
});
