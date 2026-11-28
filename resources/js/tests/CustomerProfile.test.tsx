import CustomerProfile from '@/pages/App/Customers/Profile';
import type { CustomerProfileProps } from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const usePageMock = vi.hoisted(() => vi.fn());

type LinkProps = AnchorHTMLAttributes<HTMLAnchorElement> & {
    preserveScroll?: boolean;
    preserveState?: boolean;
    onStart?: () => void;
    onFinish?: () => void;
    onError?: () => void;
};

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({
        href,
        children,
        preserveScroll: _preserveScroll,
        preserveState: _preserveState,
        onStart: _onStart,
        onFinish: _onFinish,
        onError: _onError,
        ...props
    }: LinkProps) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    usePage: () => usePageMock(),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const props = {
    appName: 'MB Barber',
    url: '/app/acme/customers/customer-1',
    auth: null,
    customerAuth: null,
    own_barber: null,
    tenant: {
        public_id: 'tenant-1',
        name: 'Acme',
        slug: 'acme',
        currency_code: 'MXN',
        currency_scale: 2,
    },
    role: null,
    permissions: ['customers.view', 'customers.update', 'customers.delete', 'audit.view'],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
    profile: {
        customer: {
            public_id: 'customer-1',
            full_name: 'Ana Pérez',
            email: 'ana@example.com',
            phone: '5512345678',
            notes: null,
            is_active: true,
            created_at: '2026-11-01',
            user: null,
            merged_profile_count: 0,
            has_loyalty_card: false,
        },
        access: {
            base_permission: 'customers.view',
            loyalty_permission: 'audit.view',
            loyalty_visible: true,
            branch_restrictions: 'none_configured',
            data_scope: 'tenant',
            timezone: 'America/Mexico_City',
        },
        visits: {
            total_appointments: 1,
            completed: 1,
            pending: 0,
            confirmed: 0,
            checked_in: 0,
            in_service: 0,
            cancelled: 0,
            no_show: 0,
            last_visit: {
                label: 'Visita completada',
                date: '2026-11-20',
                time: '12:00',
                branch: 'Central',
                timezone: 'America/Mexico_City',
            },
            next_appointment: null,
            average_days_between_visits: null,
            frequency: 'Datos insuficientes',
            recency_days: 8,
            favorite_barber: {
                name: 'Luis Gómez',
                public_id: 'barber-1',
                count: 1,
                ambiguous: false,
            },
            most_visited_branch: {
                name: 'Central',
                public_id: 'branch-1',
                count: 1,
                ambiguous: false,
            },
            most_requested_services: [{ name: 'Corte', count: 1 }],
        },
        services: {
            data: [
                {
                    key: 'servicio-cita-1-1',
                    date: '2026-11-20',
                    time: '12:00',
                    service: 'Corte',
                    branch: 'Central',
                    barber: 'Luis Gómez',
                    catalog_price: 'MXN 250.00',
                    price_notice:
                        'Precio de catálogo registrado en la cita; no es un comprobante de cobro.',
                },
            ],
            current_page: 1,
            last_page: 1,
            per_page: 10,
            from: 1,
            to: 1,
            total: 1,
        },
        commercial: {
            available: false,
            currency: { code: 'MXN', scale: 2 },
            notice: 'El historial comercial no está disponible con la información registrada actualmente.',
            metrics: {
                completed_sales: null,
                sales_total: null,
                average_ticket: null,
                last_purchases: [],
                discounts: null,
                refunds: null,
            },
            unavailable_metrics: [
                {
                    key: 'completed_sales',
                    label: 'Ventas completadas',
                    reason: 'El sistema no registra ventas, pagos, descuentos ni reembolsos.',
                },
            ],
        },
        loyalty: {
            available: false,
            status: 'no_card',
            program: null,
            summary: null,
            history: {
                data: [],
                current_page: 1,
                last_page: 1,
                per_page: 8,
                from: null,
                to: null,
                total: 0,
            },
            notice: 'Esta barbería aún no ha emitido una tarjeta de lealtad.',
        },
        timeline: {
            data: [
                {
                    key: 'cita-abc',
                    type: 'cita',
                    date: '2026-11-20',
                    time: '12:00',
                    description: 'Cita registrada en Central',
                    status: 'Completada',
                    points: null,
                },
            ],
            current_page: 1,
            last_page: 1,
            per_page: 10,
            from: 1,
            to: 1,
            total: 1,
        },
        filters: {
            branch: null,
            page: 1,
            services_page: 1,
            events_page: 1,
            loyalty_page: 1,
        },
        operations: {
            customer_public_id: 'customer-1',
            branch_filter: null,
            data_scope: 'tenant',
            actions: [
                {
                    key: 'edit_customer',
                    group: 'Cliente',
                    label: 'Editar datos del cliente',
                    description: 'Actualizar datos de contacto y estado.',
                    kind: 'link',
                    href: '/app/acme/customers/customer-1/edit',
                    tab: null,
                    method: 'GET',
                    enabled: true,
                    reason: null,
                },
                {
                    key: 'services_history',
                    group: 'Historial',
                    label: 'Abrir historial de servicios',
                    description: 'Mostrar las intervenciones ya registradas en este perfil.',
                    kind: 'tab',
                    href: null,
                    tab: 'visitas',
                    method: 'GET',
                    enabled: true,
                    reason: null,
                },
                {
                    key: 'appointments',
                    group: 'Pendiente',
                    label: 'Gestionar citas',
                    description: 'Consultar y operar las citas del cliente.',
                    kind: 'unavailable',
                    href: null,
                    tab: null,
                    method: null,
                    enabled: false,
                    reason: 'El sistema no expone rutas operativas de citas para este perfil.',
                },
            ],
        },
    },
} as CustomerProfileProps;

describe('CustomerProfile', () => {
    beforeEach(() => {
        usePageMock.mockReturnValue({
            props: {
                tenant: props.tenant,
                permissions: props.permissions,
            },
        });
    });

    it('muestra la ficha y permite revisar las secciones sin inventar datos comerciales', () => {
        render(<CustomerProfile {...props} />);

        expect(screen.getByText('Perfil de Ana Pérez')).toBeTruthy();
        expect(screen.getByText('1 visitas completadas')).toBeTruthy();
        expect(screen.getAllByText('No disponible').length).toBeGreaterThan(0);

        fireEvent.click(screen.getByRole('tab', { name: 'Compras' }));
        expect(screen.getByText(/El historial comercial no está disponible/)).toBeTruthy();

        fireEvent.click(screen.getByRole('tab', { name: 'Cronología' }));
        expect(screen.getByText('Cita registrada en Central')).toBeTruthy();
    });

    it('ofrece continuidad operativa sin simular módulos no implementados', () => {
        render(<CustomerProfile {...props} />);

        expect(screen.getByText('Continuidad operativa')).toBeTruthy();
        expect(screen.getByRole('link', { name: /Editar datos del cliente/ })).toBeTruthy();
        expect(
            screen.getByRole('link', { name: /Editar datos del cliente/ }).getAttribute('href'),
        ).toBe('/app/acme/customers/customer-1/edit');

        const unavailable = screen.getByText('Gestionar citas').closest('[aria-disabled="true"]');
        expect(unavailable).not.toBeNull();

        fireEvent.click(screen.getByRole('button', { name: /Abrir historial de servicios/ }));
        expect(screen.getByText('Servicios realizados')).toBeTruthy();
    });
});
