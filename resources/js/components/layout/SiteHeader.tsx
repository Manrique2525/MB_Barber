import ThemeSelect from '@/components/ui/ThemeSelect';
import Wordmark from '@/components/ui/Wordmark';
import type { SharedProps } from '@/types';

import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const landingLinks = [
    { href: '#funcionalidades', label: 'Funcionalidades' },
    { href: '#beneficios', label: 'Beneficios' },
    { href: '#planes', label: 'Planes' },
    { href: '#faq', label: 'Preguntas frecuentes' },
];

export default function SiteHeader() {
    const page = usePage<SharedProps>();
    const { canViewSystemStatus } = page.props;
    const url = page.url ?? '';
    const isHome = url === '/' || url === '';
    const [mobileOpen, setMobileOpen] = useState(false);

    useEffect(() => {
        document.body.style.overflow = mobileOpen ? 'hidden' : '';
        return () => {
            document.body.style.overflow = '';
        };
    }, [mobileOpen]);

    useEffect(() => {
        setMobileOpen(false);
    }, [url]);

    const close = () => setMobileOpen(false);

    const linkClass = 'btn-tertiary justify-start px-2.5 py-2 text-sm';

    return (
        <header className="sticky top-0 z-30 border-b border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/3">
            <div className="site-container flex h-16 items-center justify-between gap-4">
                <Wordmark />

                <nav aria-label="Navegación principal" className="hidden items-center lg:flex">
                    <div className="flex items-center gap-1">
                        {isHome ? (
                            landingLinks.map((item) => (
                                <a key={item.href} href={item.href} className={linkClass}>
                                    {item.label}
                                </a>
                            ))
                        ) : (
                            <Link href="/" className={linkClass}>
                                Inicio
                            </Link>
                        )}
                        {canViewSystemStatus && (
                            <Link
                                href="/sistema"
                                className={`${linkClass} ${
                                    url?.startsWith('/sistema')
                                        ? 'text-brand-600 dark:text-brand-400'
                                        : ''
                                }`}
                            >
                                Sistema
                            </Link>
                        )}
                    </div>
                </nav>

                <div className="flex items-center gap-2">
                    <div className="hidden sm:block">
                        <ThemeSelect />
                    </div>
                    <Link
                        href="/login"
                        className="btn-secondary hidden px-3 py-2 text-sm lg:inline-flex"
                    >
                        Iniciar sesión
                    </Link>
                    {isHome && (
                        <a
                            href="#funcionalidades"
                            className="btn-primary hidden px-3 py-2 text-sm lg:inline-flex"
                        >
                            Conocer la plataforma
                        </a>
                    )}
                    <button
                        type="button"
                        className="btn-icon lg:hidden"
                        aria-label={mobileOpen ? 'Cerrar menú' : 'Abrir menú'}
                        aria-expanded={mobileOpen}
                        onClick={() => setMobileOpen((value) => !value)}
                    >
                        <svg
                            viewBox="0 0 20 20"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.6"
                            strokeLinecap="round"
                            className="h-5 w-5"
                            aria-hidden="true"
                        >
                            {mobileOpen ? (
                                <path d="m5 5 10 10M15 5 5 15" />
                            ) : (
                                <path d="M3 6h14M3 10h14M3 14h14" />
                            )}
                        </svg>
                    </button>
                </div>
            </div>

            {mobileOpen && (
                <div className="border-t border-gray-200 bg-white px-4 py-4 lg:hidden dark:border-gray-800 dark:bg-white/3">
                    <nav aria-label="Navegación móvil" className="flex flex-col gap-1">
                        {isHome ? (
                            landingLinks.map((item) => (
                                <a
                                    key={item.href}
                                    href={item.href}
                                    className={linkClass}
                                    onClick={close}
                                >
                                    {item.label}
                                </a>
                            ))
                        ) : (
                            <Link href="/" className={linkClass} onClick={close}>
                                Inicio
                            </Link>
                        )}
                        {canViewSystemStatus && (
                            <Link href="/sistema" className={linkClass} onClick={close}>
                                Sistema
                            </Link>
                        )}
                        <div className="mt-3 flex flex-col gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                            <div className="sm:hidden">
                                <ThemeSelect />
                            </div>
                            <Link
                                href="/login"
                                className="btn-secondary justify-center"
                                onClick={close}
                            >
                                Iniciar sesión
                            </Link>
                            {isHome && (
                                <a
                                    href="#funcionalidades"
                                    className="btn-primary justify-center"
                                    onClick={close}
                                >
                                    Conocer la plataforma
                                </a>
                            )}
                        </div>
                    </nav>
                </div>
            )}
        </header>
    );
}
