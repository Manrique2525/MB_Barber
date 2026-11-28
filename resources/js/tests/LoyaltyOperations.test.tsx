import LoyaltyOperationsIndex from '@/pages/App/LoyaltyOperations/Index';
import LoyaltyOperationsShow from '@/pages/App/LoyaltyOperations/Show';
import type { LoyaltyOperationsIndexProps, LoyaltyOperationsShowProps } from '@/types';
import { render, screen } from '@testing-library/react';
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

const pagination = {
    current_page: 1,
    data: [],
    from: null,
    last_page: 1,
    per_page: 15,
    to: null,
    total: 0,
};

const indexProps = {
    available: true,
    filters: { q: '', program: 'all', status: 'all', per_page: 15 },
    summary: {
        cards: 2,
        accounts: 1,
        cards_without_account: 1,
        programs: 1,
        active_programs: 1,
        accounts_with_points: 1,
        unavailable_accounts: 0,
        available_points: 250,
        expiring_points: 150,
        lots_upcoming: 1,
        lots_expired: 0,
    },
    accounts: {
        ...pagination,
        data: [
            {
                account_public_id: 'account-01',
                card_public_id: 'card-01',
                customer_public_id: 'customer-01',
                customer_name: 'Ana Loyalty',
                customer_active: true,
                token_hint: 'ABCD',
                program: { name: 'Programa operativo', active: true },
                status: 'active',
                status_label: 'Activo',
                summary: {
                    available_points: 250,
                    expiring_points: 150,
                    nearest_expiration_date: '2026-12-31',
                    historical_points: 250,
                    expired_points: 0,
                    reverted_points: 0,
                },
                consistent: true,
            },
        ],
        from: 1,
        to: 1,
        total: 1,
    },
    options: {
        programs: [{ value: 'program-01', label: 'Programa operativo · Activo' }],
        statuses: [
            { value: 'all', label: 'Todos' },
            { value: 'active', label: 'Activos' },
        ],
        per_page: [15, 25, 50],
    },
    notice: 'Consulta de solo lectura.',
} as unknown as LoyaltyOperationsIndexProps;

const showProps = {
    available: true,
    filters: {
        movement: 'all',
        lot: 'all',
        date_from: null,
        date_to: null,
        per_page: 15,
    },
    account: {
        public_id: 'account-01',
        customer_public_id: 'customer-01',
        customer_name: 'Ana Loyalty',
        customer_active: true,
        token_hint: 'ABCD',
        program: {
            name: 'Programa operativo',
            code: 'PTS-01',
            active: true,
        },
        status: 'active',
        status_label: 'Activo',
        consistent: true,
    },
    summary: {
        available_points: 150,
        expiring_points: 150,
        nearest_expiration_date: '2026-12-31',
        historical_points: 250,
        expired_points: 100,
        reverted_points: 0,
    },
    history: {
        ...pagination,
        data: [
            {
                date: '2026-11-28',
                type: 'Vencimiento',
                description: 'Los puntos vencieron y dejaron de estar disponibles.',
                credited_points: 0,
                debited_points: 100,
                status: 'confirmado',
            },
        ],
        from: 1,
        to: 1,
        total: 1,
    },
    lots: {
        ...pagination,
        data: [
            {
                status: 'expired',
                status_label: 'Vencido',
                expiry_state: 'expired',
                expiry_label: 'Vencido',
                original_points: 100,
                remaining_points: 0,
                earned_at: '2026-10-01',
                expires_at: '2026-11-01',
                closed_at: '2026-11-28',
            },
        ],
        from: 1,
        to: 1,
        total: 1,
    },
    options: {
        programs: [],
        statuses: [],
        per_page: [15, 25, 50],
        movements: [
            { value: 'all', label: 'Todos' },
            { value: 'earn', label: 'Acumulaciones' },
        ],
        lot_states: [
            { value: 'all', label: 'Todos' },
            { value: 'expired', label: 'Vencidos' },
        ],
    },
    notice: 'Trazabilidad contable de solo lectura.',
} as unknown as LoyaltyOperationsShowProps;

describe('panel operativo de lealtad', () => {
    beforeEach(() => {
        routerGet.mockReset();
        window.history.pushState({}, '', '/app/acme/loyalty/operations');
    });

    it('muestra resumen, cuentas reales y acceso de solo lectura', () => {
        render(<LoyaltyOperationsIndex {...indexProps} />);

        expect(screen.getByText('Panel operativo de lealtad')).toBeTruthy();
        expect(screen.getByText('Ana Loyalty')).toBeTruthy();
        expect(screen.getByText(/150 por vencer/)).toBeTruthy();
        expect(screen.getByText('Ver detalle').getAttribute('href')).toBe(
            '/app/acme/loyalty/accounts/account-01',
        );
        expect(screen.queryByText(/Crear|Editar|Canjear|Ajustar/)).toBeNull();
    });

    it('muestra estado vacío cuando el módulo no está disponible', () => {
        render(
            <LoyaltyOperationsIndex
                {...indexProps}
                available={false}
                accounts={{ ...pagination, data: [] }}
            />,
        );

        expect(screen.getByText('Módulo no disponible')).toBeTruthy();
    });

    it('muestra trazabilidad con lotes vencidos y movimientos de cargo', () => {
        render(<LoyaltyOperationsShow {...showProps} />);

        expect(screen.getByText('Cuenta seleccionada')).toBeTruthy();
        expect(screen.getAllByText('Vencido').length).toBeGreaterThan(0);
        expect(screen.getAllByText('100').length).toBeGreaterThan(0);
        expect(screen.getByText('Volver al panel').getAttribute('href')).toBe(
            '/app/acme/loyalty/operations',
        );
        expect(screen.queryByText(/Pendiente/)).toBeNull();
    });
});
