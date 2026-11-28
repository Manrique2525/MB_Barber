import LoyaltyAnalyticsIndex from '@/pages/App/LoyaltyAnalytics/Index';
import type { LoyaltyAnalyticsProps } from '@/types';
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
        program: 'all',
        movement: 'all',
        status: 'all',
        per_page: 15,
    },
    kpis: {
        accounts: 2,
        accounts_with_activity: 1,
        accounts_without_activity: 1,
        available_points: 250,
        earned_points: 300,
        expired_points: 50,
        reverted_points: 0,
        expiring_points: 100,
        expiring_accounts: 1,
        pending_points: null,
        pending_points_status: 'not_available',
    },
    point_comparison: [
        { label: 'Disponibles', value: 250, available: true },
        { label: 'Vencidos en el periodo', value: 50, available: true },
        { label: 'Pendientes', value: null, available: false },
    ],
    series: {
        granularity: 'day',
        points: [
            {
                key: '2026-11-01',
                label: '1 nov',
                movements: 2,
                active_customers: 1,
                earned_points: 300,
                expired_points: 0,
            },
            {
                key: '2026-11-20',
                label: '20 nov',
                movements: 1,
                active_customers: 1,
                earned_points: 0,
                expired_points: 50,
            },
        ],
    },
    movement_types: [
        {
            value: 'sale.earn',
            label: 'Acumulaciones',
            description: 'Puntos contabilizados por ventas elegibles.',
            movements: 2,
            credited_points: 300,
            debited_points: 0,
            net_points: 300,
        },
        {
            value: 'lot.expire',
            label: 'Vencimientos',
            description: 'Puntos vencidos del ledger.',
            movements: 1,
            credited_points: 0,
            debited_points: 50,
            net_points: -50,
        },
    ],
    programs: [
        {
            public_id: 'program-01',
            name: 'Programa premium',
            active: true,
            accounts: 2,
            accounts_with_activity: 1,
            available_points: 250,
        },
    ],
    movements: {
        current_page: 1,
        data: [
            {
                public_id: 'entry-01',
                date: '2026-11-01',
                type: 'sale.earn',
                type_label: 'Acumulaciones',
                customer_public_id: 'customer-01',
                customer_name: 'Ana Lealtad',
                program_name: 'Programa premium',
                credited_points: 300,
                debited_points: 0,
                net_points: 300,
            },
        ],
        from: 1,
        last_page: 1,
        per_page: 15,
        to: 1,
        total: 1,
    },
    options: {
        programs: [{ value: 'all', label: 'Todos los programas' }],
        movements: [
            { value: 'all', label: 'Todos los movimientos' },
            { value: 'earn', label: 'Acumulaciones' },
        ],
        statuses: [{ value: 'all', label: 'Todos los estados' }],
        per_page: [15, 25, 50],
    },
    notice: 'Reporte de solo lectura.',
} as unknown as LoyaltyAnalyticsProps;

describe('analítica de lealtad', () => {
    beforeEach(() => {
        routerGet.mockReset();
        window.history.pushState({}, '', '/app/acme/loyalty/analytics');
    });

    it('muestra indicadores, gráficas y movimientos reales', () => {
        render(<LoyaltyAnalyticsIndex {...props} />);

        expect(screen.getByText('Analítica de lealtad')).toBeTruthy();
        expect(screen.getByText('Cuentas con actividad')).toBeTruthy();
        expect(screen.getAllByText('250 pts')).toHaveLength(2);
        expect(screen.getByText('Ana Lealtad')).toBeTruthy();
        expect(screen.getByText(/D-05 pendiente/)).toBeTruthy();
        expect(screen.queryByText(/Canjear|Redimir|Ajustar|Exportar/)).toBeNull();
    });

    it('muestra estados vacíos cuando no hay datos en el periodo', () => {
        render(
            <LoyaltyAnalyticsIndex
                {...props}
                series={{ granularity: 'day', points: [] }}
                movement_types={[]}
                programs={[]}
                movements={{ ...props.movements, data: [], total: 0, from: null, to: null }}
            />,
        );

        expect(screen.getByText('Sin movimientos en el periodo')).toBeTruthy();
        expect(screen.getByText('Sin tipos de movimiento')).toBeTruthy();
        expect(screen.getByText('Sin programas con cuentas')).toBeTruthy();
        expect(screen.getByText('Sin movimientos')).toBeTruthy();
    });

    it('envía los filtros combinados al backend', () => {
        render(<LoyaltyAnalyticsIndex {...props} />);

        fireEvent.change(screen.getByLabelText('Fecha inicial'), {
            target: { value: '2026-11-05' },
        });
        fireEvent.change(screen.getByLabelText('Tipo de movimiento'), {
            target: { value: 'earn' },
        });
        fireEvent.click(screen.getByRole('button', { name: 'Aplicar' }));

        expect(routerGet).toHaveBeenCalledWith(
            '/app/acme/loyalty/analytics?date_from=2026-11-05&date_to=2026-11-30&program=all&movement=earn&status=all&per_page=15',
            {},
            expect.objectContaining({ preserveState: true }),
        );
    });
});
