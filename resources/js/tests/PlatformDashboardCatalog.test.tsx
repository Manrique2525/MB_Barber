import PlatformDashboard from '@/pages/Platform/Dashboard';
import { ThemeProvider } from '@/theme/ThemeProvider';
import type { PlatformDashboardMetrics, PlatformDashboardProps } from '@/types';
import { render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const { usePageMock, routerOnMock, routerPostMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    routerOnMock: vi.fn(() => vi.fn()),
    routerPostMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { on: routerOnMock, post: routerPostMock },
    usePage: () => usePageMock(),
}));

function dashboardMetrics(): PlatformDashboardMetrics {
    return {
        time_zone: 'America/Mexico_City',
        generated_at: '2026-11-26T12:00:00.000Z',
        metrics: [],
        catalog: {
            metrics: [
                {
                    key: 'plans_total',
                    label: 'Planes registrados',
                    value: 8,
                    description: 'Total de planes en el catálogo de la plataforma.',
                },
                {
                    key: 'plans_available',
                    label: 'Planes disponibles',
                    value: 3,
                    description: 'Planes activos con al menos una versión publicada vigente.',
                },
                {
                    key: 'plans_discontinued',
                    label: 'Planes descontinuados',
                    value: 1,
                    description: 'Planes cuyo estado registrado es descontinuado.',
                },
                {
                    key: 'plan_versions_published',
                    label: 'Versiones publicadas',
                    value: 4,
                    description: 'Versiones con estado publicado; el historial se conserva.',
                },
                {
                    key: 'plan_versions_discontinued',
                    label: 'Versiones descontinuadas',
                    value: 2,
                    description:
                        'Versiones con estado descontinuado; no están disponibles para nuevas operaciones.',
                },
            ],
            billing_periods: [
                { key: 'monthly', label: 'Mensual', value: 3 },
                { key: 'annual', label: 'Anual', value: 1 },
                { key: 'unknown', label: 'Sin periodicidad válida', value: 0 },
            ],
            pricing: { free: 1, paid: 2, without_valid_prices: 0 },
            recent_events: [
                {
                    created_at: '2026-11-26T11:00:00.000Z',
                    action: 'platform.plan.version_published',
                    action_label: 'Versión de plan publicada',
                    result: 'success',
                    result_label: 'Correcto',
                    actor_name: 'Ana',
                    actor_role: 'super_admin',
                    entity_type_label: 'Versión de plan',
                },
            ],
        },
        recent_events: [],
        recent_organizations: [],
    };
}

function renderDashboard(overrides: Partial<PlatformDashboardProps> = {}) {
    const props: PlatformDashboardProps = {
        appName: 'MB Barber',
        url: '/sistema/panel',
        csrfToken: 'token',
        platformAuth: {
            name: 'Ana',
            email: 'ana@example.com',
            role: 'Super Admin',
            permissions: [
                'platform.dashboard.view',
                'platform.organizations.view',
                'platform.audit.view',
                'platform.admins.view',
                'platform.plans.view',
            ],
        },
        platform: {
            role: 'super_admin',
            permissions: ['platform.dashboard.view', 'platform.plans.view'],
            request_id: 'request-1',
        },
        flash: {},
        errors: {},
        metrics: dashboardMetrics(),
        ...overrides,
    };

    usePageMock.mockReturnValue({ props });

    return render(
        <ThemeProvider>
            <PlatformDashboard {...props} />
        </ThemeProvider>,
    );
}

describe('PlatformDashboard catálogo S2', () => {
    it('muestra métricas reales, periodicidad, precios y actividad del catálogo', () => {
        renderDashboard();

        expect(screen.getByRole('heading', { name: 'Catálogo de planes' })).toBeInTheDocument();
        expect(screen.getByText('Planes registrados')).toBeInTheDocument();
        expect(screen.getByText('Planes disponibles')).toBeInTheDocument();
        expect(screen.getByText('Versiones publicadas')).toBeInTheDocument();
        expect(screen.getByText('Mensual')).toBeInTheDocument();
        expect(screen.getByText('Anual')).toBeInTheDocument();
        expect(screen.getByText('Gratuitos')).toBeInTheDocument();
        expect(screen.getByText('De pago')).toBeInTheDocument();
        expect(screen.getByText('Versión de plan publicada')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Ver catálogo' })).toHaveAttribute(
            'href',
            '/sistema/planes',
        );
    });

    it('muestra estados vacíos cuando el catálogo no tiene información', () => {
        const metrics = dashboardMetrics();
        metrics.catalog = {
            metrics: metrics.catalog?.metrics.map((metric) => ({ ...metric, value: 0 })) ?? [],
            billing_periods: [
                { key: 'monthly', label: 'Mensual', value: 0 },
                { key: 'annual', label: 'Anual', value: 0 },
                { key: 'unknown', label: 'Sin periodicidad válida', value: 0 },
            ],
            pricing: { free: 0, paid: 0, without_valid_prices: 0 },
            recent_events: [],
        };

        renderDashboard({ metrics });

        expect(screen.getByText('Sin versiones publicadas')).toBeInTheDocument();
        expect(screen.getByText('Sin eventos del catálogo')).toBeInTheDocument();
    });

    it('muestra el error global del panel', () => {
        renderDashboard({ flash: { error: 'No se pudo cargar el catálogo.' } });

        expect(screen.getByRole('alert')).toHaveTextContent('No se pudo cargar el catálogo.');
    });
});
