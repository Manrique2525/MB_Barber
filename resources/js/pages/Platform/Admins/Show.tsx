import EmptyState from '@/components/app/EmptyState';
import StatusBadge from '@/components/app/StatusBadge';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformAdminShowProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const base = '/sistema/administradores';
const timeZone = 'America/Mexico_City';

const statusTones = {
    active: 'success',
    suspended: 'warning',
    revoked: 'danger',
} as const;

function formatDate(value: string | null): string {
    if (value === null) {
        return 'Sin información disponible';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Sin información disponible'
        : new Intl.DateTimeFormat('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
              timeZone,
          }).format(date);
}

export default function PlatformAdminShow({
    admin,
    errors,
    flash,
    platformAuth,
}: PlatformAdminShowProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.admins.view')
            ? [{ label: 'Administradores', href: base }]
            : []),
        { label: 'Detalle' },
    ];
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    const errorMessage = flash.error ?? Object.values(errors)[0] ?? null;

    return (
        <PlatformLayout>
            <Head title={`Administrador: ${admin.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Cargando información del administrador…
                </div>
            )}

            {errorMessage && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    {errorMessage}
                </div>
            )}

            <section className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div className="min-w-0">
                    <h2 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                        {admin.name}
                    </h2>
                    <p className="mt-1 font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                        {admin.reference}
                    </p>
                </div>
                <StatusBadge
                    tone={statusTones[admin.status as keyof typeof statusTones] ?? 'neutral'}
                >
                    {admin.status_label}
                </StatusBadge>
            </section>

            <div className="grid grid-cols-12 gap-4 md:gap-6">
                <section className="tail-card col-span-12 overflow-hidden lg:col-span-5">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Información general
                        </h3>
                    </div>
                    <div className="card-body">
                        <dl className="space-y-4">
                            <div>
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Correo
                                </dt>
                                <dd className="mt-1 text-sm break-all text-gray-800 dark:text-white/90">
                                    {admin.email}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Rol
                                </dt>
                                <dd className="mt-1 font-mono text-sm text-gray-800 dark:text-white/90">
                                    {admin.role}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Estado real
                                </dt>
                                <dd className="mt-1 font-mono text-sm text-gray-800 dark:text-white/90">
                                    {admin.status}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Fecha de creación
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {formatDate(admin.created_at)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Última actualización
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {formatDate(admin.updated_at)}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section className="tail-card col-span-12 overflow-hidden lg:col-span-7">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Permisos asignados
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Nombre y descripción tomados del catálogo de plataforma.
                            </p>
                        </div>
                    </div>
                    <div className="card-body">
                        {admin.permissions.length === 0 ? (
                            <EmptyState
                                compact
                                title="Sin permisos asignados"
                                description="La cuenta administrativa no tiene permisos registrados en el catálogo vigente."
                            />
                        ) : (
                            <ul className="space-y-3">
                                {admin.permissions.map((permission) => (
                                    <li
                                        className="rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                                        key={permission.slug}
                                    >
                                        <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                            {permission.name}
                                        </p>
                                        <p className="mt-0.5 font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                                            {permission.slug}
                                        </p>
                                        <p className="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-400">
                                            {permission.description}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </section>
            </div>

            <div className="mt-6">
                <Link href={base} className="btn-secondary">
                    Volver al directorio
                </Link>
            </div>
        </PlatformLayout>
    );
}
