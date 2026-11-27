import Dashboard from '@/pages/App/Dashboard';
import type { DashboardProps } from '@/types';
import { render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const { usePageMock } = vi.hoisted(() => ({ usePageMock: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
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
    url: '/app/acme',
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
    role: { name: 'Propietario', slug: 'owner' },
    permissions: [],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
    cards: [
        {
            key: 'sales',
            label: 'Resumen de ventas',
            status: 'pending_module',
            value: null,
            description: 'El módulo de ventas aún no está disponible en esta etapa.',
            empty_title: 'Sin ventas registradas',
            empty_description:
                'Cuando el módulo de ventas esté activo, aquí verás el resumen del periodo.',
            action: null,
        },
        {
            key: 'customers',
            label: 'Clientes',
            status: 'empty',
            value: 0,
            description: 'Aún no hay clientes registrados.',
            empty_title: 'Sin clientes',
            empty_description:
                'Agrega tus primeros clientes para comenzar a construir el historial del negocio.',
            action: null,
        },
        {
            key: 'services',
            label: 'Servicios',
            status: 'ready',
            value: 2,
            description: 'Servicios disponibles en el catálogo.',
            empty_title: 'Sin servicios',
            empty_description:
                'Crea tu catálogo de servicios con duración y precio para operar con claridad.',
            action: null,
        },
    ],
    highlights: { branches: 1, active_members: 2 },
    recent_activity: [],
    recent_activity_status: 'empty',
    can_view_audit: true,
} as DashboardProps;

describe('Dashboard operativo', () => {
    it('muestra títulos y descripciones de estados vacíos sin inventar datos', () => {
        usePageMock.mockReturnValue({ props });

        render(<Dashboard {...props} />);

        expect(screen.getByText('Sin ventas registradas')).toBeInTheDocument();
        expect(
            screen.getByText(
                'Cuando el módulo de ventas esté activo, aquí verás el resumen del periodo.',
            ),
        ).toBeInTheDocument();
        expect(screen.getByText('Sin clientes')).toBeInTheDocument();
        expect(
            screen.getByText(
                'Agrega tus primeros clientes para comenzar a construir el historial del negocio.',
            ),
        ).toBeInTheDocument();
        expect(screen.getAllByText('Servicios disponibles en el catálogo.').length).toBeGreaterThan(
            0,
        );
    });
});
