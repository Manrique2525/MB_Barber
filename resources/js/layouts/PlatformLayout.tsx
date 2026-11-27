import PlatformNav from '@/components/platform/PlatformNav';
import {
    hasPlatformPermission,
    platformNavItems,
    platformNavLabel,
} from '@/components/platform/platformNavigation';
import ThemeSelect from '@/components/ui/ThemeSelect';
import Wordmark from '@/components/ui/Wordmark';
import type { PlatformSharedProps } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { PropsWithChildren } from 'react';

export default function PlatformLayout({ children }: PropsWithChildren) {
    const page = usePage<PlatformSharedProps>();
    const platformAuth = page.props.platformAuth;
    const permissions = platformAuth?.permissions ?? [];
    const current = (page.url ?? '').split('?')[0];
    const [mobileOpen, setMobileOpen] = useState(false);
    const mobileMenuButtonRef = useRef<HTMLButtonElement>(null);
    const mobileDrawerRef = useRef<HTMLElement>(null);

    const visibleItems = platformNavItems.filter((item) =>
        hasPlatformPermission(permissions, item.permission),
    );
    const currentLabel = platformNavLabel(current);
    const wordmarkHref = visibleItems[0]?.href ?? '/sistema';
    const initials = platformAuth?.name?.charAt(0)?.toUpperCase() ?? 'U';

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
            requestAnimationFrame(() => mobileMenuButtonRef.current?.focus());
        }
    }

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

    function renderSidebar(isMobile = false, onClose?: () => void) {
        return (
            <div className="flex h-full flex-col bg-surface">
                <div className="main-sidebar-brand">
                    <div className="flex min-w-0 items-center gap-3">
                        <Wordmark
                            href={wordmarkHref}
                            variant={isMobile ? 'header' : 'sidebar'}
                            ariaLabel="Ir al resumen de plataforma"
                            className="shrink-0"
                        />
                        {!isMobile && (
                            <span className="min-w-0 truncate text-xs text-foreground-muted">
                                Panel de plataforma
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
                    <p className="nav-section-label">Navegación</p>
                    {visibleItems.length > 0 ? (
                        <PlatformNav
                            items={visibleItems}
                            current={current}
                            label={
                                isMobile ? 'Módulos de plataforma móvil' : 'Módulos de plataforma'
                            }
                            onNavigate={onClose}
                        />
                    ) : (
                        <p className="px-3 text-sm leading-6 text-gray-500 dark:text-gray-400">
                            Sin módulos disponibles para tu cuenta.
                        </p>
                    )}
                </div>

                <div className="border-t border-border p-4">
                    <div className="flex min-w-0 items-center gap-3">
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                            {initials}
                        </span>
                        <span className="min-w-0">
                            <span className="block truncate text-sm font-medium text-foreground">
                                {platformAuth?.name ?? 'Usuario'}
                            </span>
                            <span className="block truncate text-xs text-foreground-muted">
                                {platformAuth?.role ?? 'Acceso de plataforma'}
                            </span>
                        </span>
                    </div>
                </div>
            </div>
        );
    }

    return (
        <div className="page-surface min-h-screen">
            <a href="#contenido" className="skip-link">
                Saltar al contenido principal
            </a>

            <aside aria-label="Navegación de plataforma" className="main-sidebar">
                {renderSidebar()}
            </aside>

            <div className="min-h-screen xl:pl-[18.125rem]">
                <header className="main-navbar">
                    <div className="main-navbar-inner">
                        <div className="flex min-w-0 items-center gap-3">
                            <button
                                ref={mobileMenuButtonRef}
                                type="button"
                                className="btn-icon xl:hidden"
                                onClick={openMobileNav}
                                aria-label="Abrir navegación de plataforma"
                                aria-expanded={mobileOpen}
                                aria-controls="platform-mobile-navigation"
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
                            <nav
                                aria-label="Ruta de navegación"
                                className="hidden min-w-0 items-center gap-2 text-sm text-gray-500 sm:flex dark:text-gray-400"
                            >
                                <span>Plataforma</span>
                                <span aria-hidden="true">/</span>
                                <span className="truncate font-medium text-gray-800 dark:text-white/90">
                                    {currentLabel}
                                </span>
                            </nav>
                            <span className="truncate text-sm font-medium text-foreground sm:hidden">
                                {currentLabel}
                            </span>
                        </div>

                        <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                            <ThemeSelect />
                            <button
                                type="button"
                                className="btn-tertiary"
                                onClick={() => router.post('/sistema/salida')}
                            >
                                Cerrar sesión
                            </button>
                        </div>
                    </div>
                </header>

                <main id="contenido" tabIndex={-1} className="site-container py-8">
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
                        id="platform-mobile-navigation"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Navegación de plataforma"
                        className="absolute inset-y-0 left-0 flex w-[18.125rem] max-w-full flex-col bg-surface shadow-theme-xl"
                    >
                        {renderSidebar(true, () => setMobileOpen(false))}
                    </aside>
                </div>
            )}
        </div>
    );
}
