import PlatformAuditIndex from '@/pages/Platform/Audit/Index';
import type { PlatformAuditProps } from '@/types';
import { render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const { routerGetMock } = vi.hoisted(() => ({
    routerGetMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    router: { get: routerGetMock, on: vi.fn(() => vi.fn()) },
}));

vi.mock('@/layouts/PlatformLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@/components/platform/PlatformBreadcrumbs', () => ({
    default: () => <nav aria-label="Ruta de navegación" />,
}));

vi.mock('@/components/app/Pagination', () => ({
    default: () => <div>Paginación</div>,
}));

vi.mock('@/components/forms/AdvancedSelect', () => ({
    default: ({
        label,
        options,
        value,
    }: {
        label: string;
        options: Array<{ value: string | number; label: string }>;
        value: string | number;
    }) => (
        <label>
            {label}
            <select value={value}>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </label>
    ),
}));

const props = {
    appName: 'MB Barber',
    url: '/sistema/auditoria',
    csrfToken: 'token',
    platformAuth: {
        name: 'Ana',
        email: 'ana@example.com',
        role: 'super_admin',
        permissions: ['platform.audit.view'],
    },
    flash: {},
    errors: {},
    filters: {
        action: 'tenant.settings.updated',
        module: 'all',
        result: 'all',
        actor: 'all',
        entity_type: 'all',
        organization: '',
        date_from: null,
        date_to: null,
        per_page: 15,
    },
    options: {
        actions: [
            { value: 'all', label: 'Todos' },
            {
                value: 'tenant.settings.updated',
                label: 'Configuración de organización actualizada',
            },
        ],
        modules: [{ value: 'tenant', label: 'Configuración de organización' }],
        results: [{ value: 'success', label: 'Correcto' }],
        actors: [{ value: 'all', label: 'Todos los actores' }],
        resources: [{ value: 'tenant', label: 'Organización' }],
        per_page: [10, 15, 25, 50],
    },
    events: {
        data: [
            {
                created_at: '2026-11-26T11:00:00.000Z',
                action: 'tenant.settings.updated',
                action_label: 'Configuración de organización actualizada',
                module: 'tenant',
                module_label: 'Configuración de organización',
                result: 'success',
                result_label: 'Correcto',
                actor: { name: 'Ana', role: 'Miembro del espacio' },
                entity_type: 'tenant',
                entity_type_label: 'Organización',
                entity_id: '01JZZZZZZZZZZZZZZZZZZZZZZZ',
                details: [
                    {
                        label: 'Campos modificados',
                        value: 'timezone',
                        source: 'Contexto',
                    },
                    {
                        label: 'Zona horaria',
                        value: 'America/Mexico_City',
                        source: 'Estado anterior',
                    },
                    {
                        label: 'Zona horaria',
                        value: 'America/Bogota',
                        source: 'Estado posterior',
                    },
                ],
            },
        ],
        current_page: 1,
        last_page: 1,
        per_page: 15,
        from: 1,
        to: 1,
        total: 1,
    },
} as PlatformAuditProps;

describe('PlatformAuditIndex tenant.settings.updated', () => {
    it('muestra el evento, el filtro disponible y el contexto seguro de zona horaria', () => {
        render(<PlatformAuditIndex {...props} />);

        expect(
            screen.getByRole('option', {
                name: 'Configuración de organización actualizada',
            }),
        ).toBeInTheDocument();
        expect(
            screen.getAllByText('Configuración de organización actualizada').length,
        ).toBeGreaterThan(0);
        expect(screen.getByText('01JZZZZZZZZZZZZZZZZZZZZZZZ')).toBeInTheDocument();
        expect(screen.getByText('Campos modificados (Contexto):')).toBeInTheDocument();
        expect(screen.getByText('timezone')).toBeInTheDocument();
        expect(screen.getByText('America/Mexico_City')).toBeInTheDocument();
        expect(screen.getByText('America/Bogota')).toBeInTheDocument();
        expect(screen.getByText('Paginación')).toBeInTheDocument();
    });
});
