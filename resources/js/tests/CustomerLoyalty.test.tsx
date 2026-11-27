import CustomerLoyalty from '@/components/customer/CustomerLoyalty';
import type { CustomerLoyaltyPayload } from '@/types';
import { render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
}));

const history = {
    current_page: 1,
    data: [
        {
            date: '2026-11-27',
            type: 'Acumulación',
            description: 'Puntos obtenidos por un servicio realizado.',
            credited_points: 250,
            debited_points: 0,
            status: 'confirmado',
        },
    ],
    from: 1,
    last_page: 1,
    per_page: 8,
    to: 1,
    total: 1,
};

function payload(overrides: Partial<CustomerLoyaltyPayload> = {}): CustomerLoyaltyPayload {
    return {
        status: 'ready',
        program: { name: 'Programa prize', active: true },
        summary: {
            available_points: 250,
            expiring_points: 150,
            nearest_expiration_date: '2026-12-27',
            historical_points: 250,
            expired_points: 0,
            reverted_points: 0,
        },
        history,
        notice: 'Consulta en solo lectura.',
        ...overrides,
    };
}

describe('CustomerLoyalty', () => {
    beforeEach(() => {
        window.history.pushState({}, '', '/mi-cuenta/tiendas/acme');
    });

    it('muestra saldo, vencimientos e historial sin datos pendientes', () => {
        render(<CustomerLoyalty loyalty={payload()} />);

        expect(screen.getByText('Saldo disponible')).toBeTruthy();
        expect(screen.getAllByText('250').length).toBeGreaterThan(0);
        expect(screen.getByText('Próximos a vencer')).toBeTruthy();
        expect(screen.getByText('Fecha más próxima: 2026-12-27')).toBeTruthy();
        expect(screen.getByText('Historial de movimientos')).toBeTruthy();
        expect(screen.queryByText(/pendiente/i)).toBeNull();
    });

    it('muestra el estado de cliente sin tarjeta', () => {
        render(
            <CustomerLoyalty
                loyalty={payload({
                    status: 'no_card',
                    program: null,
                    summary: null,
                    history: { ...history, data: [], total: 0 },
                    notice: 'Esta barbería aún no te ha emitido una tarjeta de lealtad.',
                })}
            />,
        );

        expect(screen.getByText('Aún no tienes tarjeta de lealtad')).toBeTruthy();
        expect(screen.queryByText('Saldo disponible')).toBeNull();
    });

    it('muestra historial vacío cuando no hay movimientos', () => {
        render(
            <CustomerLoyalty
                loyalty={payload({
                    summary: { ...payload().summary!, available_points: 0, expiring_points: 0 },
                    history: { ...history, data: [], total: 0, from: null, to: null },
                })}
            />,
        );

        expect(screen.getByText('Todavía no hay movimientos')).toBeTruthy();
        expect(screen.getByText('Sin saldo disponible')).toBeTruthy();
    });

    it('identifica un programa desactivado', () => {
        render(
            <CustomerLoyalty
                loyalty={payload({
                    status: 'program_inactive',
                    program: { name: 'Programa prize', active: false },
                })}
            />,
        );

        expect(screen.getByText('Programa desactivado')).toBeTruthy();
    });

    it('construye la paginación sobre la ruta actual', () => {
        render(
            <CustomerLoyalty
                loyalty={payload({
                    history: { ...history, current_page: 1, last_page: 3 },
                })}
            />,
        );

        const next = screen.getByLabelText('Página siguiente');
        expect(next.getAttribute('href')).toBe('/mi-cuenta/tiendas/acme?page=2');
    });
});
