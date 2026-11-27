import type { NavIconName } from '@/components/app/NavIcon';

export interface PlatformNavItem {
    label: string;
    href: string;
    permission: string;
    icon: NavIconName;
    exact?: boolean;
}

export interface PlatformBreadcrumbItem {
    label: string;
    href?: string;
}

export const platformNavItems: PlatformNavItem[] = [
    {
        label: 'Resumen',
        href: '/sistema/panel',
        permission: 'platform.dashboard.view',
        icon: 'overview',
        exact: true,
    },
    {
        label: 'Organizaciones',
        href: '/sistema/organizaciones',
        permission: 'platform.organizations.view',
        icon: 'branches',
    },
    {
        label: 'Planes',
        href: '/sistema/planes',
        permission: 'platform.plans.view',
        icon: 'services',
    },
    {
        label: 'Auditoría',
        href: '/sistema/auditoria',
        permission: 'platform.audit.view',
        icon: 'audit',
    },
    {
        label: 'Administradores',
        href: '/sistema/administradores',
        permission: 'platform.admins.view',
        icon: 'settings',
    },
];

export function hasPlatformPermission(permissions: string[], permission: string): boolean {
    return permissions.includes(permission);
}

export function isPlatformNavItemActive(item: PlatformNavItem, current: string): boolean {
    if (item.exact) {
        return current === item.href || current === `${item.href}/`;
    }

    return current === item.href || current.startsWith(`${item.href}/`);
}

export function platformNavLabel(current: string): string {
    return (
        platformNavItems.find((item) => isPlatformNavItemActive(item, current))?.label ??
        'Plataforma'
    );
}

export function platformRootBreadcrumb(
    permissions: string[],
    label = 'Plataforma',
): PlatformBreadcrumbItem {
    return hasPlatformPermission(permissions, 'platform.dashboard.view')
        ? { label, href: '/sistema/panel' }
        : { label };
}
