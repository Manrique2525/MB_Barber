import NavIcon from '@/components/app/NavIcon';
import type { NavIconName } from '@/components/app/NavIcon';
import FlashMessages from '@/components/app/FlashMessages';
import ThemeSelect from '@/components/ui/ThemeSelect';
import Wordmark from '@/components/ui/Wordmark';
import type { SharedProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { PropsWithChildren } from 'react';

interface NavItem {
    label: string;
    href: string;
    icon: NavIconName;
    permission?: string;
    anyPermissions?: string[];
    allPermissions?: string[];
    exact?: boolean;
}

interface NavGroup {
    label: string;
    items: NavItem[];
}

interface SidebarNavProps {
    groups: NavGroup[];
    current: string;
    collapsed: boolean;
    onNavigate?: () => void;
}

function isItemActive(item: NavItem, current: string) {
    if (item.exact) {
        return current === item.href || current === `${item.href}/`;
    }
    return current === item.href || current.startsWith(`${item.href}/`);
}

interface OwnSpacePreparation {
    label: string;
    status: string;
}

function resolveOwnSpacePreparation({
    auth,
    tenant,
    role,
    permissions,
    own_barber,
}: SharedProps): OwnSpacePreparation | null {
    const isAdministrativeRole = role?.slug === 'owner' || role?.slug === 'admin';
    const hasGlobalView =
        permissions.includes('appointments.view') ||
        permissions.includes('appointments.view_all_barbers') ||
        permissions.includes('barbers.view');

    if (
        auth === null ||
        tenant === null ||
        isAdministrativeRole ||
        hasGlobalView ||
        own_barber?.available !== true ||
        !permissions.includes('appointments.view_own')
    ) {
        return null;
    }

    return { label: 'Mi espacio', status: 'Próximamente' };
}

function SidebarNav({ groups, current, collapsed, onNavigate }: SidebarNavProps) {
    return (
        <div className="flex flex-col gap-6">
            {groups.map((group) => (
                <section key={group.label}>
                    {!collapsed && <p className="nav-section-label">{group.label}</p>}
                    <nav className="flex flex-col gap-1" aria-label={group.label}>
                        {group.items.map((item) => {
                            const active = isItemActive(item, current);
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    onClick={onNavigate}
                                    aria-current={active ? 'page' : undefined}
                                    title={collapsed ? item.label : undefined}
                                    className={`group/menu-item nav-item ${active ? 'nav-item-active' : ''} ${collapsed ? 'justify-center px-2' : ''}`}
                                >
                                    <NavIcon name={item.icon} className="nav-icon" />
                                    {!collapsed && <span className="truncate">{item.label}</span>}
                                </Link>
                            );
                        })}
                    </nav>
                </section>
            ))}
        </div>
    );
}

export default function AppLayout({ children }: PropsWithChildren) {
    const page = usePage<SharedProps>();
    const { auth, tenant, role, permissions } = page.props;
    const ownSpacePreparation = resolveOwnSpacePreparation(page.props);
    const [mobileOpen, setMobileOpen] = useState(false);
    const [collapsed, setCollapsed] = useState(false);
    const mobileMenuButtonRef = useRef<HTMLButtonElement>(null);
    const mobileDrawerRef = useRef<HTMLElement>(null);
    const base = tenant === null ? '' : `/app/${tenant.slug}`;
    const current = (page.url ?? '').split('?')[0];

    function openMobileNav() {
        setMobileOpen(true);
        requestAnimationFrame(() => {
            const focusTarget =
                mobileDrawerRef.current?.querySelector<HTMLElement>('button:not([disabled])') ??
                mobileDrawerRef.current?.querySelector<HTMLElement>('a[href]');
            focusTarget?.focus();
        });
    }

    function closeMobileNav(restoreFocus = false) {
        setMobileOpen(false);
        if (restoreFocus) {
            mobileMenuButtonRef.current?.focus();
        }
    }

    useEffect(() => {
        setCollapsed(localStorage.getItem('mb-sidebar-collapsed') === 'true');
    }, []);

    useEffect(() => {
        localStorage.setItem('mb-sidebar-collapsed', String(collapsed));
    }, [collapsed]);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'b') {
                event.preventDefault();
                setCollapsed((value) => !value);
            }
        };
        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, []);

    useEffect(() => {
        setMobileOpen(false);
    }, [page.url]);

    useEffect(() => {
        document.body.style.overflow = mobileOpen ? 'hidden' : '';
        return () => {
            document.body.style.overflow = '';
        };
    }, [mobileOpen]);

    useEffect(() => {
        if (!mobileOpen) return;

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeMobileNav(true);
                return;
            }

            if (event.key !== 'Tab') return;

            const focusable = Array.from(
                mobileDrawerRef.current?.querySelectorAll<HTMLElement>(
                    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
                ) ?? [],
            );
            if (focusable.length === 0) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', handleKeyDown);
        return () => document.removeEventListener('keydown', handleKeyDown);
    }, [mobileOpen]);

    const groups: NavGroup[] = [
        {
            label: 'Espacio de trabajo',
            items: [
                { label: 'Resumen', href: base, icon: 'overview', exact: true },
                {
                    label: 'Sucursales',
                    href: `${base}/branches`,
                    icon: 'branches',
                    permission: 'branches.view',
                },
                {
                    label: 'Clientes',
                    href: `${base}/customers`,
                    icon: 'customers',
                    permission: 'customers.view',
                },
                {
                    label: 'Barberos',
                    href: `${base}/barbers`,
                    icon: 'barbers',
                    permission: 'barbers.view',
                },
                {
                    label: 'Servicios',
                    href: `${base}/services`,
                    icon: 'services',
                    permission: 'services.view',
                },
            ],
        },
        {
            label: 'Operación',
            items: [
                {
                    label: 'Control de citas',
                    href: `${base}/control-citas`,
                    icon: 'control',
                    anyPermissions: [
                        'appointments.view',
                        'appointments.view_own',
                        'appointments.view_all_barbers',
                    ],
                },
                {
                    label: 'Atención de citas',
                    href: `${base}/atencion-citas`,
                    icon: 'availability',
                    anyPermissions: [
                        'appointments.view',
                        'appointments.view_own',
                        'appointments.view_all_barbers',
                    ],
                },
                {
                    label: 'Centro de actividad',
                    href: `${base}/actividad`,
                    icon: 'availability',
                    anyPermissions: [
                        'appointments.view',
                        'appointments.view_own',
                        'appointments.view_all_barbers',
                    ],
                },
                {
                    label: 'Disponibilidad',
                    href: `${base}/availability`,
                    icon: 'availability',
                    anyPermissions: [
                        'appointments.view',
                        'appointments.view_own',
                        'appointments.view_all_barbers',
                    ],
                },
                {
                    label: 'Dashboard ejecutivo',
                    href: `${base}/ejecutivo`,
                    icon: 'overview',
                    allPermissions: [
                        'audit.view',
                        'customers.view',
                        'branches.view',
                        'barbers.view',
                        'services.view',
                    ],
                },
                {
                    label: 'Reportes generales',
                    href: `${base}/ejecutivo/reportes`,
                    icon: 'audit',
                    allPermissions: [
                        'audit.view',
                        'customers.view',
                        'branches.view',
                        'barbers.view',
                        'services.view',
                    ],
                },
                {
                    label: 'Analítica de lealtad',
                    href: `${base}/loyalty/analytics`,
                    icon: 'loyalty',
                    allPermissions: ['audit.view', 'customers.view'],
                },
                {
                    label: 'Lealtad',
                    href: `${base}/loyalty/operations`,
                    icon: 'loyalty',
                    allPermissions: ['audit.view', 'customers.view'],
                },
                {
                    label: 'Auditoría',
                    href: `${base}/audit`,
                    icon: 'audit',
                    permission: 'audit.view',
                },
            ],
        },
        {
            label: 'Configuración',
            items: [
                {
                    label: 'Reservaciones',
                    href: `${base}/booking-settings`,
                    icon: 'booking',
                    permission: 'booking_settings.view',
                },
                {
                    label: 'Comisiones',
                    href: `${base}/commissions`,
                    icon: 'commissions',
                    permission: 'tenant.update',
                },
                {
                    label: 'Programas de lealtad',
                    href: `${base}/loyalty-programs`,
                    icon: 'loyalty',
                    permission: 'tenant.update',
                },
                {
                    label: 'General',
                    href: `${base}/settings`,
                    icon: 'settings',
                    permission: 'tenant.view',
                },
            ],
        },
    ];

    const visibleGroups = groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => {
                if (item.permission) return permissions.includes(item.permission);
                if (item.allPermissions?.length) {
                    return item.allPermissions.every((permission) =>
                        permissions.includes(permission),
                    );
                }
                if (item.anyPermissions?.length) {
                    return item.anyPermissions.some((permission) =>
                        permissions.includes(permission),
                    );
                }
                return true;
            }),
        }))
        .filter((group) => group.items.length > 0);

    const allVisibleItems = visibleGroups.flatMap((group) => group.items);
    const currentItem =
        allVisibleItems.find((item) => isItemActive(item, current)) ?? allVisibleItems[0];
    const currentLabel = currentItem?.label ?? 'Panel';
    const initials = auth?.name?.charAt(0)?.toUpperCase() ?? 'U';

    const renderSidebar = (isMobile = false, onClose?: () => void) => {
        const hiddenLabels = !isMobile && collapsed;

        return (
            <div className="flex h-full flex-col bg-surface">
                <div className="main-sidebar-brand">
                    <div className="flex min-w-0 items-center gap-3">
                        <Wordmark
                            href={base || '/'}
                            variant={hiddenLabels ? 'compact' : 'sidebar'}
                            ariaLabel="Ir al resumen"
                            className="shrink-0"
                        />
                        {!hiddenLabels && (
                            <span className="min-w-0 truncate text-xs text-foreground-muted">
                                Plataforma SaaS
                            </span>
                        )}
                    </div>
                    {onClose && (
                        <button
                            type="button"
                            className="btn-icon ml-auto"
                            onClick={onClose}
                            aria-label="Cerrar navegación"
                        >
                            <svg
                                viewBox="0 0 20 20"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.6"
                                strokeLinecap="round"
                                className="size-4"
                                aria-hidden="true"
                            >
                                <path d="m5 5 10 10M15 5 5 15" />
                            </svg>
                        </button>
                    )}
                </div>

                <div className="flex-1 overflow-y-auto px-3 py-5">
                    <SidebarNav
                        groups={visibleGroups}
                        current={current}
                        collapsed={hiddenLabels}
                        onNavigate={onClose}
                    />
                    {ownSpacePreparation && (
                        <section className="mt-5" data-testid="own-space-preparation">
                            {!hiddenLabels && (
                                <p className="nav-section-label">{ownSpacePreparation.label}</p>
                            )}
                            <div
                                className={`nav-item pointer-events-none opacity-60 ${hiddenLabels ? 'justify-center px-2' : ''}`}
                                aria-disabled="true"
                                aria-label={`${ownSpacePreparation.label}: ${ownSpacePreparation.status}`}
                                title={hiddenLabels ? ownSpacePreparation.label : undefined}
                            >
                                <NavIcon name="availability" className="nav-icon" />
                                {hiddenLabels ? (
                                    <span className="sr-only">
                                        {ownSpacePreparation.label}: {ownSpacePreparation.status}
                                    </span>
                                ) : (
                                    <span className="truncate">{ownSpacePreparation.status}</span>
                                )}
                            </div>
                        </section>
                    )}
                </div>

                <div className="border-t border-border p-4">
                    <div className="flex items-center gap-3">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                            {tenant?.name?.charAt(0)?.toUpperCase() ?? 'M'}
                        </span>
                        {!hiddenLabels && (
                            <span className="min-w-0">
                                <span className="block truncate text-sm font-medium text-foreground">
                                    {tenant?.name ?? 'MB Barber'}
                                </span>
                                <span className="block truncate text-xs text-foreground-muted">
                                    {role?.name ?? 'Sin rol'}
                                </span>
                            </span>
                        )}
                    </div>
                </div>
            </div>
        );
    };

    return (
        <div className="page-surface min-h-screen">
            <a href="#contenido" className="skip-link">
                Saltar al contenido principal
            </a>

            <aside className={`main-sidebar ${collapsed ? 'main-sidebar-collapsed' : ''}`}>
                {renderSidebar()}
            </aside>

            <div
                className={`min-h-screen transition-[padding] duration-200 ease-linear ${collapsed ? 'xl:pl-[5.625rem]' : 'xl:pl-[18.125rem]'}`}
            >
                <header className="main-navbar">
                    <div className="main-navbar-inner">
                        <div className="flex min-w-0 items-center gap-3">
                            <button
                                ref={mobileMenuButtonRef}
                                type="button"
                                className="btn-icon xl:hidden"
                                onClick={openMobileNav}
                                aria-label="Abrir navegación"
                                aria-expanded={mobileOpen}
                                aria-controls="mobile-navigation"
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    className="size-5"
                                    fill="currentColor"
                                    aria-hidden="true"
                                >
                                    <path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                className="btn-icon hidden xl:inline-flex"
                                onClick={() => setCollapsed((value) => !value)}
                                aria-label={
                                    collapsed ? 'Expandir navegación' : 'Colapsar navegación'
                                }
                                aria-pressed={collapsed}
                            >
                                <svg
                                    viewBox="0 0 24 24"
                                    className="size-5"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    aria-hidden="true"
                                >
                                    <path d="M4 6h16M4 12h10M4 18h16" />
                                </svg>
                            </button>
                            <nav
                                className="hidden items-center gap-2 text-sm text-gray-500 sm:flex dark:text-gray-400"
                                aria-label="Ruta de navegación"
                            >
                                <span>MB Barber</span>
                                <span aria-hidden="true">/</span>
                                <span className="font-medium text-gray-800 dark:text-white/90">
                                    {currentLabel}
                                </span>
                            </nav>
                            <span className="truncate text-sm font-medium text-foreground sm:hidden">
                                {currentLabel}
                            </span>
                        </div>

                        <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                            <ThemeSelect />
                            <details className="relative">
                                <summary className="flex cursor-pointer list-none items-center gap-2 rounded-lg p-1 transition hover:bg-gray-100 dark:hover:bg-white/5 [&::-webkit-details-marker]:hidden">
                                    <span className="flex size-10 items-center justify-center rounded-full bg-gray-200 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                        {initials}
                                    </span>
                                    <span className="hidden text-sm whitespace-nowrap text-gray-700 lg:block dark:text-gray-300">
                                        {auth?.name ?? 'Usuario'}
                                    </span>
                                    <svg
                                        viewBox="0 0 24 24"
                                        className="hidden size-4 text-gray-500 lg:block dark:text-gray-400"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path d="M7 10l5 5 5-5z" />
                                    </svg>
                                </summary>
                                <div className="popover-surface absolute top-12 right-0 w-60">
                                    <div className="border-b border-border px-3 py-2">
                                        <p className="truncate text-sm font-medium text-foreground">
                                            {auth?.name ?? 'Usuario'}
                                        </p>
                                        <p className="mt-0.5 truncate text-xs text-foreground-muted">
                                            {auth?.email ?? ''}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        className="btn-tertiary mt-1 w-full justify-start"
                                        onClick={() => router.post('/logout')}
                                    >
                                        Cerrar sesión
                                    </button>
                                </div>
                            </details>
                        </div>
                    </div>
                </header>

                <main
                    id="contenido"
                    tabIndex={-1}
                    className="main-content mx-auto w-full max-w-[92rem]"
                >
                    <div className="mb-6">
                        <FlashMessages />
                    </div>
                    {children}
                </main>
            </div>

            {mobileOpen && (
                <div className="fixed inset-0 z-[1070] xl:hidden">
                    <button
                        type="button"
                        className="absolute inset-0 h-full w-full bg-black/50 backdrop-blur-xs"
                        onClick={() => closeMobileNav(true)}
                        aria-label="Cerrar navegación"
                    />
                    <aside
                        ref={mobileDrawerRef}
                        id="mobile-navigation"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Navegación principal"
                        className="absolute inset-y-0 left-0 flex w-[18.125rem] max-w-full flex-col bg-surface shadow-theme-xl"
                    >
                        {renderSidebar(true, () => setMobileOpen(false))}
                    </aside>
                </div>
            )}
        </div>
    );
}
