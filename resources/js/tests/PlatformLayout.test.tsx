import PlatformLayout from '@/layouts/PlatformLayout';
import { ThemeProvider } from '@/theme/ThemeProvider';
import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { AnchorHTMLAttributes } from 'react';
import { describe, expect, it, vi } from 'vitest';

const { usePageMock, routerPostMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    routerPostMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { post: routerPostMock },
    usePage: () => usePageMock(),
}));

const allPermissions = [
    'platform.dashboard.view',
    'platform.organizations.view',
    'platform.audit.view',
    'platform.admins.view',
];

interface RenderLayoutOptions {
    url?: string;
    permissions?: string[];
}

function renderLayout({
    url = '/sistema/panel',
    permissions = allPermissions,
}: RenderLayoutOptions = {}) {
    usePageMock.mockReturnValue({
        url,
        props: {
            appName: 'MB Barber',
            url,
            csrfToken: 'token',
            platformAuth: {
                name: 'Ana',
                email: 'ana@example.com',
                role: 'Super Admin',
                permissions,
            },
            flash: {},
            errors: {},
        },
    });

    return render(
        <ThemeProvider>
            <PlatformLayout>
                <p>Contenido principal</p>
            </PlatformLayout>
        </ThemeProvider>,
    );
}

describe('PlatformLayout', () => {
    it('expone un enlace para saltar al contenido principal', () => {
        renderLayout();

        expect(screen.getByRole('link', { name: 'Saltar al contenido principal' })).toHaveAttribute(
            'href',
            '#contenido',
        );
        expect(document.getElementById('contenido')).toBeInTheDocument();
        expect(screen.getByText('Contenido principal')).toBeInTheDocument();
    });

    it('muestra solo módulos permitidos y marca la sección activa', () => {
        renderLayout({
            url: '/sistema/auditoria',
            permissions: [
                'platform.dashboard.view',
                'platform.organizations.view',
                'platform.audit.view',
            ],
        });

        const sidebar = screen.getByRole('complementary', {
            name: 'Navegación de plataforma',
        });
        const nav = within(sidebar).getByRole('navigation', {
            name: 'Módulos de plataforma',
        });

        expect(within(nav).getByRole('link', { name: 'Resumen' })).not.toHaveAttribute(
            'aria-current',
        );
        expect(within(nav).getByRole('link', { name: 'Auditoría' })).toHaveAttribute(
            'aria-current',
            'page',
        );
        expect(
            within(nav).queryByRole('link', { name: 'Administradores' }),
        ).not.toBeInTheDocument();
        expect(screen.getByRole('navigation', { name: 'Ruta de navegación' })).toHaveTextContent(
            'Auditoría',
        );
    });

    it('muestra un estado vacío cuando no hay módulos autorizados', () => {
        renderLayout({ permissions: [] });

        const sidebar = screen.getByRole('complementary', {
            name: 'Navegación de plataforma',
        });

        expect(
            within(sidebar).getByText('Sin módulos disponibles para tu cuenta.'),
        ).toBeInTheDocument();
        expect(within(sidebar).queryByRole('link', { name: 'Resumen' })).not.toBeInTheDocument();
    });

    it('abre el cajón móvil con foco inicial y devuelve el foco con Escape', async () => {
        const user = userEvent.setup();
        renderLayout();

        const opener = screen.getByRole('button', {
            name: 'Abrir navegación de plataforma',
        });
        expect(opener).toHaveAttribute('aria-controls', 'platform-mobile-navigation');

        await user.click(opener);

        const drawer = await screen.findByRole('dialog', {
            name: 'Navegación de plataforma',
        });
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

    it('cierra la sesión de plataforma en el endpoint dedicado', async () => {
        const user = userEvent.setup();
        renderLayout();

        await user.click(screen.getByRole('button', { name: 'Cerrar sesión' }));

        expect(routerPostMock).toHaveBeenCalledWith('/sistema/salida');
    });
});
