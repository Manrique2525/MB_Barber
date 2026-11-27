import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import AppLayout from '@/layouts/AppLayout';
import { ThemeProvider } from '@/theme/ThemeProvider';

const { usePageMock } = vi.hoisted(() => ({ usePageMock: vi.fn() }));

vi.mock('@inertiajs/react', () => ({
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { post: vi.fn() },
    usePage: () => usePageMock(),
}));

const basePageProps = {
    auth: { name: 'Ana', email: 'ana@example.com' },
    customerAuth: null,
    tenant: null,
    role: { name: 'Administradora', slug: 'admin' },
    flash: {},
    permissions: ['branches.view', 'customers.view', 'barbers.view', 'services.view'],
    own_barber: null,
    canViewSystemStatus: false,
};

const barberOwnProps = {
    tenant: {
        public_id: 'tenant-1',
        name: 'Barbería',
        slug: 'barberia',
        currency_code: 'USD',
        currency_scale: 2,
    },
    role: { name: 'Barbero', slug: 'barber' },
    permissions: ['appointments.view_own', 'barber_schedules.view', 'barber_time_offs.view'],
    own_barber: { available: true, public_id: 'barber-1', display_name: 'Ana' },
};

function setPageProps(overrides: Record<string, unknown> = {}) {
    usePageMock.mockReturnValue({
        url: '/',
        props: { ...basePageProps, ...overrides },
    });
}

function renderLayout() {
    return render(
        <ThemeProvider>
            <AppLayout>
                <p>Contenido principal</p>
            </AppLayout>
        </ThemeProvider>,
    );
}

describe('AppLayout', () => {
    beforeEach(() => {
        setPageProps();
    });

    it('expone un enlace para saltar al contenido principal', () => {
        renderLayout();

        const skipLink = screen.getByRole('link', { name: 'Saltar al contenido principal' });

        expect(skipLink).toHaveAttribute('href', '#contenido');
        expect(document.getElementById('contenido')).toBeInTheDocument();
        expect(screen.getByText('Contenido principal')).toBeInTheDocument();
    });

    it('abre el cajón móvil con foco inicial y devuelve el foco con Escape', async () => {
        const user = userEvent.setup();
        renderLayout();

        const opener = screen.getByRole('button', { name: 'Abrir navegación' });
        expect(opener).toHaveAttribute('aria-controls', 'mobile-navigation');

        await user.click(opener);

        const drawer = await screen.findByRole('dialog', { name: 'Navegación principal' });
        expect(drawer).toHaveAttribute('aria-modal', 'true');
        expect(document.activeElement).toBe(
            within(drawer).getByRole('button', { name: 'Cerrar navegación' }),
        );

        await user.keyboard('{Escape}');

        await waitFor(() => {
            expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
        });
        expect(document.activeElement).toBe(opener);
    });
});

describe('AppLayout preparación de Mi espacio', () => {
    beforeEach(() => {
        setPageProps();
    });

    it('muestra una preparación deshabilitada para el barbero en modo propio', () => {
        setPageProps(barberOwnProps);
        renderLayout();

        expect(screen.getByTestId('own-space-preparation')).toBeInTheDocument();
        expect(screen.getByText('Mi espacio')).toBeInTheDocument();
        expect(screen.getByText('Próximamente')).toBeInTheDocument();
        expect(
            screen.queryByRole('link', { name: /Mi espacio|Próximamente/ }),
        ).not.toBeInTheDocument();
        expect(
            screen.queryByRole('button', { name: /Mi espacio|Próximamente/ }),
        ).not.toBeInTheDocument();
    });

    it('oculta la preparación cuando no hay perfil propio disponible', () => {
        setPageProps({ ...barberOwnProps, own_barber: null });
        renderLayout();

        expect(screen.queryByTestId('own-space-preparation')).not.toBeInTheDocument();
    });

    it('oculta la preparación cuando el perfil propio no está disponible', () => {
        setPageProps({
            ...barberOwnProps,
            own_barber: { available: false, display_name: 'Ana' },
        });
        renderLayout();

        expect(screen.queryByTestId('own-space-preparation')).not.toBeInTheDocument();
    });

    it('oculta la preparación para admin aunque tenga perfil vinculado', () => {
        setPageProps({
            ...barberOwnProps,
            role: { name: 'Administradora', slug: 'admin' },
            permissions: ['appointments.view', 'appointments.view_all_barbers', 'barbers.view'],
        });
        renderLayout();

        expect(screen.queryByTestId('own-space-preparation')).not.toBeInTheDocument();
    });

    it('oculta la preparación para owner aunque tenga perfil vinculado', () => {
        setPageProps({
            ...barberOwnProps,
            role: { name: 'Propietario', slug: 'owner' },
            permissions: ['appointments.view', 'appointments.view_all_barbers', 'barbers.view'],
        });
        renderLayout();

        expect(screen.queryByTestId('own-space-preparation')).not.toBeInTheDocument();
    });

    it('oculta la preparación si existe una capacidad global de agenda', () => {
        setPageProps({
            ...barberOwnProps,
            permissions: [...barberOwnProps.permissions, 'appointments.view'],
        });
        renderLayout();

        expect(screen.queryByTestId('own-space-preparation')).not.toBeInTheDocument();
    });

    it('oculta la preparación para un invitado', () => {
        setPageProps({ ...barberOwnProps, auth: null });
        renderLayout();

        expect(screen.queryByTestId('own-space-preparation')).not.toBeInTheDocument();
    });

    it('muestra la misma preparación en el cajón móvil', async () => {
        const user = userEvent.setup();
        setPageProps(barberOwnProps);
        renderLayout();

        await user.click(screen.getByRole('button', { name: 'Abrir navegación' }));

        const drawer = await screen.findByRole('dialog', { name: 'Navegación principal' });
        expect(within(drawer).getByTestId('own-space-preparation')).toBeInTheDocument();
        expect(within(drawer).getByText('Próximamente')).toBeInTheDocument();
    });
});
