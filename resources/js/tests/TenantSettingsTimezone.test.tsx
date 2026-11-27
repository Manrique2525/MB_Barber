import TenantSettings from '@/pages/App/Tenant/Settings';
import type { TenantSettingsProps } from '@/types';
import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const { usePageMock, useFormMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    useFormMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    usePage: () => usePageMock(),
    useForm: (initial: Record<string, unknown>) => useFormMock(initial),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const props = {
    appName: 'MB Barber',
    url: '/app/acme/settings',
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
    permissions: ['tenant.view', 'tenant.update'],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
    settings: {
        public_id: 'tenant-1',
        name: 'Acme',
        slug: 'acme',
        currency_code: 'MXN',
        currency_scale: 2,
        timezone: 'America/Mexico_City',
    },
    slugs: [],
} as TenantSettingsProps;

describe('TenantSettings zona horaria de la organización', () => {
    it('muestra valor actual, explicación de herencia, advertencia, vista previa y errores', () => {
        usePageMock.mockReturnValue({ props });
        useFormMock
            .mockReturnValueOnce({
                data: { name: 'Acme', slug: 'acme' },
                errors: {},
                processing: false,
                recentlySuccessful: false,
                setData: vi.fn(),
                put: vi.fn(),
            })
            .mockReturnValueOnce({
                data: { timezone: 'America/Mexico_City' },
                errors: {
                    timezone: 'La zona horaria debe ser un identificador IANA válido.',
                },
                processing: false,
                recentlySuccessful: false,
                setData: vi.fn(),
                put: vi.fn(),
            });

        render(<TenantSettings {...props} />);

        expect(
            screen.getByRole('heading', { name: 'Zona horaria de la organización' }),
        ).toBeInTheDocument();
        expect(screen.getAllByText('America/Mexico_City').length).toBeGreaterThan(0);
        expect(screen.getByRole('combobox')).toHaveValue('America/Mexico_City');
        expect(screen.getByText(/heredan este valor automáticamente/i)).toBeInTheDocument();
        expect(screen.getByText(/conservan su zona horaria/i)).toBeInTheDocument();
        expect(screen.getByText('Vista previa')).toBeInTheDocument();
        expect(
            screen.getByText('La zona horaria debe ser un identificador IANA válido.'),
        ).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Guardar zona horaria' })).toBeInTheDocument();
    });
});
