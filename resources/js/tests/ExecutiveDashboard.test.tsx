import ExecutiveDashboard from '@/pages/App/Executive/Dashboard';
import type { ExecutiveDashboardProps } from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { routerGet } = vi.hoisted(() => ({ routerGet: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { get: routerGet },
    usePage: () => ({
        props: {
            tenant: { slug: 'acme' },
            flash: {},
        },
    }),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children?: ReactNode }) => <div>{children}</div>,
}));

const props = {
    available: true,
    filters: {
        date_from: '2026-11-01',
        date_to: '2026-11-30',
        branch: 'all',
        barber: 'all',
        service: 'all',
        status: 'all',
        per_page: 15,
        report: 'summary',
    },
    period: {
        current: { from: '2026-11-01', to: '2026-11-30' },
        previous: { from: '2026-10-02', to: '2026-10-31' },
        timezone: 'America/Mexico_City',
        granularity: 'day',
    },
    access: {
        scope: 'tenant',
        branch_restrictions: 'none_configured',
        restrictions_note: 'No existe una regla de acceso por sucursal en el sistema actual.',
    },
    kpis: {
        appointments: 12,
        completed: 8,
        cancelled: 2,
        no_shows: 1,
        services_reserved: 15,
        new_customers: 3,
        recurring_customers: 2,
        customers_with_completed: 5,
    },
    comparison: [
        { label: 'Citas en periodo', current: 12, previous: 10, delta: 2 },
        { label: 'Citas completadas', current: 8, previous: 7, delta: 1 },
    ],
    series: {
        granularity: 'day',
        points: [
            {
                key: '2026-11-01',
                label: '1 nov',
                appointments: 5,
                completed: 3,
                cancelled: 1,
                no_shows: 0,
            },
            {
                key: '2026-11-20',
                label: '20 nov',
                appointments: 7,
                completed: 5,
                cancelled: 1,
                no_shows: 1,
            },
        ],
    },
    distributions: {
        statuses: [
            {
                label: 'Completada',
                value: 8,
                detail: 'Citas con este estado en el periodo',
                tone: 'success',
            },
        ],
        barbers: [{ label: 'Ana Barbero', value: 5, public_id: 'barber-01' }],
        branches: [{ label: 'Sucursal Centro', value: 12, public_id: 'branch-01' }],
        services: [{ label: 'Corte', value: 9, public_id: 'service-01' }],
    },
    unavailable_metrics: [
        {
            label: 'Ventas e ingresos por periodo',
            reason: 'No existe un módulo de ventas con comprobantes reales.',
        },
        {
            label: 'Comisiones y ledger de comisiones',
            reason: 'D-04 mantiene pendiente el cálculo y registro contable.',
        },
    ],
    options: {
        branches: [{ value: 'branch-01', label: 'Sucursal Centro' }],
        barbers: [{ value: 'barber-01', label: 'Ana Barbero' }],
        services: [{ value: 'service-01', label: 'Corte' }],
        statuses: [
            { value: 'all', label: 'Todos los estados' },
            { value: 'completed', label: 'Completada' },
        ],
        per_page: [15, 25, 50],
        reports: [{ value: 'summary', label: 'Resumen operativo', description: 'Resumen' }],
    },
    notice: 'Indicadores operativos de solo lectura.',
} as unknown as ExecutiveDashboardProps;

describe('dashboard ejecutivo', () => {
    beforeEach(() => {
        routerGet.mockReset();
        window.history.pushState({}, '', '/app/acme/ejecutivo');
    });

    it('muestra métricas operativas reales y excluye métricas contables no disponibles', () => {
        render(<ExecutiveDashboard {...props} />);

        expect(screen.getByText('Dashboard ejecutivo')).toBeTruthy();
        expect(screen.getAllByText('Citas en periodo').length).toBeGreaterThan(0);
        expect(screen.getByText('Servicios reservados')).toBeTruthy();
        expect(screen.getByText('Clientes recurrentes')).toBeTruthy();
        expect(screen.getByText('Ventas e ingresos por periodo')).toBeTruthy();
        expect(screen.getByText(/No existe una regla de acceso por sucursal/)).toBeTruthy();
        expect(screen.queryByText('Resumen de ventas')).toBeNull();
    });

    it('envía filtros combinados al backend', () => {
        render(<ExecutiveDashboard {...props} />);

        fireEvent.change(screen.getByLabelText('Fecha inicial'), {
            target: { value: '2026-11-05' },
        });
        fireEvent.change(screen.getByLabelText('Sucursal'), {
            target: { value: 'branch-01' },
        });
        fireEvent.change(screen.getByLabelText('Estado de cita'), {
            target: { value: 'completed' },
        });
        fireEvent.click(screen.getByRole('button', { name: 'Aplicar' }));

        const url = String(routerGet.mock.calls[0]?.[0] ?? '');
        expect(url).toContain('date_from=2026-11-05');
        expect(url).toContain('branch=branch-01');
        expect(url).toContain('status=completed');
    });

    it('muestra estado vacío cuando no hay actividad', () => {
        render(
            <ExecutiveDashboard
                {...props}
                kpis={{ ...props.kpis, appointments: 0, completed: 0, services_reserved: 0 }}
                comparison={[]}
                series={{ granularity: 'day', points: [] }}
                distributions={{ statuses: [], barbers: [], branches: [], services: [] }}
            />,
        );

        expect(screen.getByText('Sin citas en el periodo')).toBeTruthy();
        expect(screen.getByText('Sin citas por barbero')).toBeTruthy();
        expect(screen.getByText('Sin servicios reservados')).toBeTruthy();
    });
});
