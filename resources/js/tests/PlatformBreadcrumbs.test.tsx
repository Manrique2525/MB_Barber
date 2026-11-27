import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { render, screen, within } from '@testing-library/react';
import type { AnchorHTMLAttributes } from 'react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/react', () => ({
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
}));

describe('PlatformBreadcrumbs', () => {
    it('muestra enlaces navegables y marca la ruta actual', () => {
        render(
            <PlatformBreadcrumbs
                items={[
                    { label: 'Plataforma', href: '/sistema/panel' },
                    { label: 'Organizaciones', href: '/sistema/organizaciones' },
                    { label: 'Detalle' },
                ]}
            />,
        );

        const nav = screen.getByRole('navigation', { name: 'Ruta de navegación' });

        expect(within(nav).getByRole('link', { name: 'Plataforma' })).toHaveAttribute(
            'href',
            '/sistema/panel',
        );
        expect(within(nav).getByRole('link', { name: 'Organizaciones' })).toHaveAttribute(
            'href',
            '/sistema/organizaciones',
        );
        expect(within(nav).queryByRole('link', { name: 'Detalle' })).not.toBeInTheDocument();
        expect(within(nav).getByText('Detalle')).toHaveAttribute('aria-current', 'page');
    });

    it('no genera enlaces cuando no hay destinos permitidos', () => {
        render(<PlatformBreadcrumbs items={[{ label: 'Plataforma' }, { label: 'Auditoría' }]} />);

        const nav = screen.getByRole('navigation', { name: 'Ruta de navegación' });

        expect(within(nav).queryByRole('link')).not.toBeInTheDocument();
        expect(within(nav).getByText('Auditoría')).toHaveAttribute('aria-current', 'page');
    });
});
