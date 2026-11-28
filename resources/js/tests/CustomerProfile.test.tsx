import CustomerProfile from '@/pages/App/Customers/Profile';
import type { CustomerProfileProps } from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const usePageMock = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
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
            favorite_barber: { name: 'Luis Gómez', count: 1, ambiguous: false },
            most_visited_branch: { name: 'Central', count: 1, ambiguous: false },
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
});
