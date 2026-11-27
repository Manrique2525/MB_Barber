import PlatformPlanVersionCompare from '@/pages/Platform/Plans/Versions/Compare';
import type { PlatformPlanVersionCompareProps } from '@/types';
import { render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { on: vi.fn(() => vi.fn()) },
}));

vi.mock('@/layouts/PlatformLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@/components/platform/PlatformBreadcrumbs', () => ({
    default: () => <nav aria-label="Ruta de navegación" />,
}));

const props = {
    appName: 'MB Barber',
    url: '/sistema/planes/plan-1/versiones/comparar',
    csrfToken: 'token',
    platformAuth: {
        name: 'Ana',
        email: 'ana@example.com',
        role: 'super_admin',
        permissions: ['platform.plans.view'],
    },
    flash: {},
    errors: {},
    plan: {
        public_id: 'plan-1',
        key: 'profesional',
        name: 'Plan Profesional',
        description: 'Plan de prueba.',
        status: 'active',
        status_label: 'Con versión publicada',
        versions_count: 2,
        published_version: null,
        created_at: '2026-11-26T10:00:00.000Z',
        updated_at: '2026-11-26T10:00:00.000Z',
    },
    comparison: {
        from: {
            public_id: 'version-1',
            version: 1,
            label: 'v1',
            summary: 'Versión inicial',
            status_label: 'Borrador',
            published_at: null,
            scope_label: null,
        },
        to: {
            public_id: 'version-2',
            version: 2,
            label: 'v2',
            summary: 'Versión posterior',
            status_label: 'Borrador',
            published_at: null,
            scope_label: null,
        },
        summary: {
            added: 1,
            removed: 1,
            modified: 2,
            unchanged: 1,
            total_changes: 4,
        },
        field_groups: [
            {
                label: 'Datos comerciales inmutables',
                rows: [
                    {
                        label: 'Precio mensual',
                        from: 'MXN 199.00',
                        to: 'MXN 249.00',
                        from_display: 'MXN 199.00',
                        to_display: 'MXN 249.00',
                        format: 'text',
                        change: 'modified',
                        change_label: 'Modificado',
                    },
                    {
                        label: 'Fecha de publicación',
                        from: null,
                        to: null,
                        from_display: 'Sin información disponible',
                        to_display: 'Sin información disponible',
                        format: 'date',
                        change: 'unchanged',
                        change_label: 'Sin cambios',
                    },
                ],
            },
        ],
        limit_changes: [
            {
                feature_key: 'active_users',
                label: 'Usuarios activos',
                from: null,
                to: '10 usuarios activos · Hard',
                from_display: 'Sin información disponible',
                to_display: '10 usuarios activos · Hard',
                format: 'text',
                change: 'added',
                change_label: 'Agregado',
            },
            {
                feature_key: 'monthly_appointments',
                label: 'Citas mensuales',
                from: '500 citas por mes · Soft',
                to: null,
                from_display: '500 citas por mes · Soft',
                to_display: 'Sin información disponible',
                format: 'text',
                change: 'removed',
                change_label: 'Eliminado',
            },
        ],
    },
} as PlatformPlanVersionCompareProps;

describe('PlatformPlanVersionCompare', () => {
    it('muestra diferencias, ausencias explícitas y cambios de límites por clave', () => {
        render(<PlatformPlanVersionCompare {...props} />);

        expect(screen.getByText('Comparar versiones de Plan Profesional')).toBeInTheDocument();
        expect(screen.getByText('Origen: v1')).toBeInTheDocument();
        expect(screen.getByText('Destino: v2')).toBeInTheDocument();
        expect(screen.getByText('MXN 199.00')).toBeInTheDocument();
        expect(screen.getByText('MXN 249.00')).toBeInTheDocument();
        expect(screen.getByText('Usuarios activos')).toBeInTheDocument();
        expect(screen.getByText('Citas mensuales')).toBeInTheDocument();
        expect(screen.getByText('Agregado')).toBeInTheDocument();
        expect(screen.getByText('Eliminado')).toBeInTheDocument();
        expect(screen.getAllByText('Modificado').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Sin información disponible').length).toBeGreaterThan(0);
        expect(screen.queryByText('Total changes')).not.toBeInTheDocument();
    });
});
