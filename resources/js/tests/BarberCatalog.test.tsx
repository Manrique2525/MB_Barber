import BarberServices from '@/pages/App/Barbers/Services';
import BarbersIndex from '@/pages/App/Barbers/Index';
import BarberShow from '@/pages/App/Barbers/Show';
import ServicesShow from '@/pages/App/Services/Show';
import type {
    BarberRecord,
    BarberServicesProps,
    BarberShowProps,
    BarbersIndexProps,
    ServiceShowProps,
} from '@/types';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { usePageMock, routerGetMock, routerPatchMock, confirmActionMock, useFormMock, putMock } =
    vi.hoisted(() => ({
        usePageMock: vi.fn(),
        routerGetMock: vi.fn(),
        routerPatchMock: vi.fn(),
        confirmActionMock: vi.fn(),
        useFormMock: vi.fn(),
        putMock: vi.fn(),
    }));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({
        href,
        children,
        ...props
    }: AnchorHTMLAttributes<HTMLAnchorElement> & Record<string, unknown>) => {
        const domProps = { ...props } as Record<string, unknown>;
        delete domProps.preserveScroll;
        delete domProps.preserveState;
        delete domProps.only;

        return (
            <a href={href} {...(domProps as AnchorHTMLAttributes<HTMLAnchorElement>)}>
                {children}
            </a>
        );
    },
    router: {
        get: routerGetMock,
        patch: routerPatchMock,
        delete: vi.fn(),
        on: vi.fn(() => vi.fn()),
    },
    useForm: (initial: Record<string, unknown>) => useFormMock(initial),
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

const shared = {
    appName: 'MB Barber',
    url: '/app/acme/barbers',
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
    permissions: [
        'barbers.view',
        'barbers.create',
        'barbers.update',
        'barbers.delete',
        'services.view',
        'services.update',
        'barber_schedules.manage',
        'barber_time_offs.manage',
    ],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
};

const barber: BarberRecord = {
    public_id: 'barber-1',
    first_name: 'Ana',
    last_name: 'López',
    full_name: 'Ana López',
    email: 'ana@example.com',
    phone: '5512345678',
    avatar_path: null,
    is_active: true,
    user_id: 7,
    user: { id: 7, name: 'Ana López', email: 'ana@example.com' },
    created_at: '2026-11-20T10:00:00.000000Z',
    updated_at: '2026-11-26T10:00:00.000000Z',
};

const indexProps = {
    ...shared,
    barbers: {
        data: [barber],
        current_page: 1,
        last_page: 2,
        per_page: 15,
        from: 1,
        to: 1,
        total: 12,
    },
    filters: { q: '', status: '', per_page: 15 },
    summary: { total: 12, active: 10, inactive: 2 },
    available: true,
} as BarbersIndexProps;

const showProps = {
    ...shared,
    barber,
    services: [
        { public_id: 'service-1', name: 'Corte clásico', is_active: true },
        { public_id: 'service-2', name: 'Barba premium', is_active: false },
    ],
} as BarberShowProps;

const servicesProps = {
    ...shared,
    barber: {
        public_id: 'barber-1',
        full_name: 'Ana López',
        is_active: true,
    },
    services: [
        {
            public_id: 'service-1',
            name: 'Corte clásico',
            is_active: true,
            price_display: 'MXN 350.50',
        },
        {
            public_id: 'service-2',
            name: 'Barba premium',
            is_active: false,
            price_display: 'MXN 125.50',
        },
    ],
    assigned_service_ids: ['service-1'],
} as BarberServicesProps;

const serviceShowProps = {
    ...shared,
    service: {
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
    barbers: [{ public_id: 'barber-1', full_name: 'Ana López', is_active: true }],
    can_view_barbers: true,
} as ServiceShowProps;

describe('Gestión de barberos', () => {
    beforeEach(() => {
        usePageMock.mockReset();
        routerGetMock.mockReset();
        routerPatchMock.mockReset();
        confirmActionMock.mockReset();
        useFormMock.mockReset();
        putMock.mockReset();

        confirmActionMock.mockResolvedValue(false);
        routerGetMock.mockImplementation((_url, _data, options) => options?.onFinish?.());
        routerPatchMock.mockImplementation((_url, _data, options) => options?.onSuccess?.({}));
        usePageMock.mockReturnValue({ props: indexProps });
        useFormMock.mockImplementation((initial) => {
            const form = {
                data: { ...initial, services: [...(initial.services ?? [])] },
                errors: {},
                processing: false,
                setData: vi.fn((key: string, value: unknown) => {
                    form.data[key] = value;
                }),
                put: putMock,
                post: vi.fn(),
            };

            return form;
        });
    });

    it('muestra métricas, filtros y acciones del catálogo de barberos', () => {
        render(<BarbersIndex {...indexProps} />);

        expect(screen.getByText('Total de barberos').parentElement).toHaveTextContent('12');
        expect(screen.getByText('Activos', { selector: 'p' }).parentElement).toHaveTextContent(
            '10',
        );
        expect(screen.getByText('Inactivos', { selector: 'p' }).parentElement).toHaveTextContent(
            '2',
        );
        expect(screen.getByPlaceholderText('Nombre, correo o teléfono')).toBeInTheDocument();
        expect(screen.getAllByText('Ana López').length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'Nuevo barbero' })).toHaveAttribute(
            'href',
            '/app/acme/barbers/create',
        );
        expect(screen.getByRole('link', { name: 'Servicios' })).toHaveAttribute(
            'href',
            '/app/acme/barbers/barber-1/services',
        );
        expect(screen.getByRole('button', { name: 'Desactivar Ana López' })).toBeInTheDocument();
    });

    it('aplica búsqueda, estado y tamaño de página', () => {
        render(<BarbersIndex {...indexProps} />);

        fireEvent.change(screen.getByPlaceholderText('Nombre, correo o teléfono'), {
            target: { value: 'Ana' },
        });
        fireEvent.change(screen.getByLabelText('Estado'), { target: { value: 'active' } });
        fireEvent.change(screen.getByLabelText('Por página'), { target: { value: '10' } });
        fireEvent.submit(screen.getByRole('button', { name: 'Filtrar' }).closest('form')!);

        expect(routerGetMock).toHaveBeenCalledWith(
            '/app/acme/barbers',
            { q: 'Ana', status: 'active', per_page: 10, page: 1 },
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        );
    });

    it('conserva los filtros en la paginación', () => {
        const props = {
            ...indexProps,
            filters: { q: 'Ana', status: 'active', per_page: 10 },
        } as BarbersIndexProps;
        usePageMock.mockReturnValue({ props });

        render(<BarbersIndex {...props} />);

        expect(screen.getByRole('link', { name: 'Página siguiente' })).toHaveAttribute(
            'href',
            '/app/acme/barbers?page=2&q=Ana&status=active&per_page=10',
        );
    });

    it('pide confirmación antes de cambiar el estado del barbero', async () => {
        confirmActionMock.mockImplementation(async (options) => {
            await options.onConfirm();
            return true;
        });

        render(<BarbersIndex {...indexProps} />);

        fireEvent.click(screen.getByRole('button', { name: 'Desactivar Ana López' }));

        await waitFor(() => {
            expect(confirmActionMock).toHaveBeenCalledWith(
                expect.objectContaining({ title: '¿Desactivar este barbero?' }),
            );
        });
        expect(routerPatchMock).toHaveBeenCalledWith(
            '/app/acme/barbers/barber-1/toggle',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('muestra servicios asignados y accesos operativos en el detalle', () => {
        usePageMock.mockReturnValue({ props: showProps });

        render(<BarberShow {...showProps} />);

        expect(screen.getByText('Corte clásico')).toBeInTheDocument();
        expect(screen.getByText('Barba premium')).toBeInTheDocument();
        expect(screen.getByText('Inactivo')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Horarios' })).toHaveAttribute(
            'href',
            '/app/acme/barbers/barber-1/schedules',
        );
        expect(screen.getByRole('link', { name: 'Ausencias' })).toHaveAttribute(
            'href',
            '/app/acme/barbers/barber-1/time-offs',
        );
    });

    it('permite seleccionar todos los servicios y guardar la asignación', () => {
        usePageMock.mockReturnValue({ props: servicesProps });

        render(<BarberServices {...servicesProps} />);

        expect(screen.getByLabelText(/Corte clásico/)).toBeChecked();
        expect(screen.getByLabelText(/Barba premium/)).not.toBeChecked();

        fireEvent.click(screen.getByRole('button', { name: 'Seleccionar todos' }));

        expect(useFormMock).toHaveBeenCalled();
        expect(screen.getByRole('button', { name: 'Guardar asignación' })).toBeInTheDocument();

        fireEvent.submit(
            screen.getByRole('button', { name: 'Guardar asignación' }).closest('form')!,
        );

        expect(putMock).toHaveBeenCalledWith('/app/acme/barbers/barber-1/services', {
            preserveScroll: true,
        });
    });

    it('muestra los barberos que pueden realizar un servicio', () => {
        usePageMock.mockReturnValue({ props: serviceShowProps });

        render(<ServicesShow {...serviceShowProps} />);

        expect(screen.getByText('Barberos asignados')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Ana López' })).toHaveAttribute(
            'href',
            '/app/acme/barbers/barber-1',
        );
    });
});
