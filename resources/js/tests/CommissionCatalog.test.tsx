import CommissionsIndex from '@/pages/App/Commissions/Index';
import CommissionsShow from '@/pages/App/Commissions/Show';
import type { CommissionsIndexProps, CommissionShowProps } from '@/types';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { usePageMock, routerGetMock, routerPatchMock, confirmActionMock, confirmDeleteMock } =
    vi.hoisted(() => ({
        usePageMock: vi.fn(),
        routerGetMock: vi.fn(),
        routerPatchMock: vi.fn(),
        confirmActionMock: vi.fn(),
        confirmDeleteMock: vi.fn(),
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
    confirmDelete: confirmDeleteMock,
    UserFacingError: class UserFacingError extends Error {},
}));

const rule = {
    public_id: 'rule-1',
    target_type: 'barber' as const,
    target_label: 'Ana López',
    calculation_type: 'fixed' as const,
    rate_bps: null,
    value: '45.50',
    value_display: 'MXN 45.50',
    barber: { public_id: 'barber-1', full_name: 'Ana López', is_active: true },
    service: null,
    is_active: true,
    created_at: '2026-11-20T10:00:00.000000Z',
    updated_at: '2026-11-26T10:00:00.000000Z',
};

const baseProps = {
    appName: 'MB Barber',
    url: '/app/acme/commissions',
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
    permissions: ['tenant.update'],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
    rules: {
        data: [rule],
        current_page: 1,
        last_page: 1,
        per_page: 15,
        from: 1,
        to: 1,
        total: 1,
    },
    filters: { q: '', status: '', type: '', per_page: 15 },
    summary: { total: 1, active: 1, inactive: 0 },
    available: true,
} as CommissionsIndexProps;

describe('CommissionsIndex', () => {
    beforeEach(() => {
        usePageMock.mockReset();
        routerGetMock.mockReset();
        routerPatchMock.mockReset();
        confirmActionMock.mockReset();
        confirmDeleteMock.mockReset();
        confirmActionMock.mockResolvedValue(false);
        routerGetMock.mockImplementation((_url, _data, options) => options?.onFinish?.());
        routerPatchMock.mockImplementation((_url, _data, options) => options?.onSuccess?.({}));
        usePageMock.mockReturnValue({ props: baseProps });
    });

    it('muestra reglas, métricas y acciones de configuración', () => {
        render(<CommissionsIndex {...baseProps} />);

        expect(screen.getByText('Total de reglas')).toBeInTheDocument();
        expect(screen.getAllByText('Ana López')).toHaveLength(2);
        expect(screen.getByText('MXN 45.50')).toBeInTheDocument();
        expect(screen.getByText('Por barbero')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Nueva regla' })).toHaveAttribute(
            'href',
            '/app/acme/commissions/create',
        );
        expect(screen.getByRole('link', { name: 'Editar' })).toHaveAttribute(
            'href',
            '/app/acme/commissions/rule-1/edit',
        );
    });

    it('aplica búsqueda, aplicación, estado y tamaño de página', () => {
        render(<CommissionsIndex {...baseProps} />);

        fireEvent.change(screen.getByPlaceholderText('Barbero o servicio'), {
            target: { value: 'Ana' },
        });
        fireEvent.change(screen.getByLabelText('Aplicación'), {
            target: { value: 'barber' },
        });
        fireEvent.change(screen.getByLabelText('Estado'), { target: { value: 'active' } });
        fireEvent.change(screen.getByLabelText('Por página'), { target: { value: '10' } });
        fireEvent.submit(screen.getByRole('button', { name: 'Filtrar' }).closest('form')!);

        expect(routerGetMock).toHaveBeenCalledWith(
            '/app/acme/commissions',
            { q: 'Ana', status: 'active', type: 'barber', per_page: 10, page: 1 },
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        );
    });

    it('pide confirmación antes de cambiar el estado', async () => {
        confirmActionMock.mockImplementation(async (options) => {
            await options.onConfirm();
            return true;
        });

        render(<CommissionsIndex {...baseProps} />);

        fireEvent.click(screen.getByRole('button', { name: 'Desactivar Ana López' }));

        await waitFor(() => {
            expect(confirmActionMock).toHaveBeenCalledWith(
                expect.objectContaining({ title: '¿Desactivar esta regla?' }),
            );
        });
        expect(routerPatchMock).toHaveBeenCalledWith(
            '/app/acme/commissions/rule-1/toggle',
            {},
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('muestra el historial de auditoría en el detalle', () => {
        const showProps = {
            ...baseProps,
            rule,
            history: [
                {
                    action: 'commission_rule.created',
                    action_label: 'Regla creada',
                    result: 'success',
                    user: 'Propietario',
                    created_at: '2026-11-20 10:00:00',
                },
            ],
            can_update: true,
        } as CommissionShowProps;

        render(<CommissionsShow {...showProps} />);

        expect(screen.getByText('Regla creada')).toBeInTheDocument();
        expect(screen.getByText('Propietario')).toBeInTheDocument();
        expect(screen.getByText('2026-11-20 10:00:00')).toBeInTheDocument();
    });
});
