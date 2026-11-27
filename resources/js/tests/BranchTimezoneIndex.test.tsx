import BranchesIndex from '@/pages/App/Branches/Index';
import type { BranchesIndexProps } from '@/types';
import { render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const { usePageMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { delete: vi.fn(), on: vi.fn(() => vi.fn()), post: vi.fn() },
    usePage: () => usePageMock(),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const props = {
    appName: 'MB Barber',
    url: '/app/acme/branches',
    csrfToken: 'token',
    platformAuth: null,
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
    permissions: ['branches.create', 'branches.update', 'branches.delete'],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
    branches: {
        data: [
            {
                public_id: 'branch-1',
                name: 'Sucursal heredada',
                address: null,
                phone: null,
                organization: { name: 'Acme', timezone: 'America/Mexico_City' },
                timezone: null,
                timezone_effective: 'America/Mexico_City',
                timezone_origin: 'inherited',
                timezone_origin_label: 'Heredada',
                timezone_status: 'valid',
                timezone_message: null,
                is_active: true,
                created_at: '2026-11-26',
            },
            {
                public_id: 'branch-2',
                name: 'Sucursal propia',
                address: null,
                phone: null,
                organization: { name: 'Acme', timezone: 'America/Mexico_City' },
                timezone: 'America/Cancun',
                timezone_effective: 'America/Cancun',
                timezone_origin: 'own',
                timezone_origin_label: 'Propia',
                timezone_status: 'valid',
                timezone_message: null,
                is_active: true,
                created_at: '2026-11-26',
            },
            {
                public_id: 'branch-3',
                name: 'Sucursal sin zona',
                address: null,
                phone: null,
                organization: { name: 'Acme', timezone: null },
                timezone: null,
                timezone_effective: null,
                timezone_origin: 'unavailable',
                timezone_origin_label: 'Sin zona',
                timezone_status: 'unavailable',
                timezone_message:
                    'La sucursal no tiene zona propia y la organización no tiene una zona horaria válida.',
                is_active: true,
                created_at: '2026-11-26',
            },
        ],
        current_page: 1,
        last_page: 1,
        per_page: 12,
        from: 1,
        to: 3,
        total: 3,
    },
} as BranchesIndexProps;

describe('BranchesIndex zona horaria efectiva', () => {
    it('muestra organización, zona efectiva, origen y caso sin zona', () => {
        usePageMock.mockReturnValue({ props });

        render(<BranchesIndex {...props} />);

        expect(screen.getAllByText('Acme').length).toBeGreaterThan(0);
        expect(screen.getByText('America/Mexico_City')).toBeInTheDocument();
        expect(screen.getByText('Heredada')).toBeInTheDocument();
        expect(screen.getByText('America/Cancun')).toBeInTheDocument();
        expect(screen.getByText('Propia')).toBeInTheDocument();
        expect(screen.getByText('Sin zona disponible')).toBeInTheDocument();
        expect(screen.getByText('Sin zona')).toBeInTheDocument();
        expect(
            screen.getByText(
                'La sucursal no tiene zona propia y la organización no tiene una zona horaria válida.',
            ),
        ).toBeInTheDocument();
    });
});
