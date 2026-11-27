import Wordmark from '@/components/ui/Wordmark';
import type { SharedProps } from '@/types';
import { Link, usePage } from '@inertiajs/react';

export default function SiteFooter() {
    const year = new Date().getFullYear();
    const { canViewSystemStatus } = usePage<SharedProps>().props;

    const linkClass =
        'text-sm leading-6 text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400';

    return (
        <footer className="border-t border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
            <div className="site-container py-8 sm:py-10">
                <div className="grid grid-cols-12 gap-6 md:gap-6">
                    <div className="col-span-12 md:col-span-5">
                        <Wordmark variant="footer" />
                        <p className="mt-2 max-w-sm text-sm leading-6 text-gray-500 dark:text-gray-400">
                            Plataforma SaaS para la administración integral de barberías: operación,
                            equipo, clientes y experiencia en un solo lugar.
                        </p>
                        <p className="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">
                            Producto en evolución activa. Las capacidades se comunican con
                            transparencia según su estado de implementación y validación.
                        </p>
                    </div>

                    <div className="col-span-12 sm:col-span-6 md:col-span-3">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-gray-500 uppercase dark:text-gray-400">
                            Navegación
                        </p>
                        <ul className="mt-3 space-y-2">
                            <li>
                                <a href="/#funcionalidades" className={linkClass}>
                                    Funcionalidades
                                </a>
                            </li>
                            <li>
                                <a href="/#beneficios" className={linkClass}>
                                    Beneficios
                                </a>
                            </li>
                            <li>
                                <a href="/#planes" className={linkClass}>
                                    Planes
                                </a>
                            </li>
                            <li>
                                <a href="/#faq" className={linkClass}>
                                    Preguntas frecuentes
                                </a>
                            </li>
                            <li>
                                <Link href="/login" className={linkClass}>
                                    Iniciar sesión
                                </Link>
                            </li>
                            {canViewSystemStatus && (
                                <li>
                                    <Link href="/sistema" className={linkClass}>
                                        Estado técnico
                                    </Link>
                                </li>
                            )}
                        </ul>
                    </div>

                    <div className="col-span-12 sm:col-span-6 md:col-span-4">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-gray-500 uppercase dark:text-gray-400">
                            Contacto
                        </p>
                        <ul className="mt-3 space-y-2">
                            <li className={linkClass}>Acceso por credenciales autorizadas</li>
                            <li className={linkClass}>
                                Soporte a través del administrador de tu barbería
                            </li>
                            <li>
                                <a href="mailto:contacto@mbbarber.local" className={linkClass}>
                                    contacto@mbbarber.local
                                </a>
                            </li>
                        </ul>
                        <p className="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">
                            Canal de contacto provisional. Actualizar con datos oficiales antes de
                            publicación comercial.
                        </p>
                    </div>
                </div>

                <div className="mt-8 flex flex-col gap-2 border-t border-gray-200 pt-5 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800 dark:text-gray-400">
                    <p>© {year} MB Barber. Todos los derechos reservados.</p>
                    <p>Información sujeta a evolución del producto.</p>
                </div>
            </div>
        </footer>
    );
}
