import EmptyState from '@/components/app/EmptyState';
import StatusBadge from '@/components/app/StatusBadge';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformOrganizationShowProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const base = '/sistema/organizaciones';

function formatDate(value: string | null): string {
    if (value === null) {
        return 'Sin información disponible';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Sin información disponible'
        : new Intl.DateTimeFormat('es-MX', {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          }).format(date);
}

export default function PlatformOrganizationShow({
    organization,
    errors,
    flash,
    platformAuth,
}: PlatformOrganizationShowProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.organizations.view')
            ? [{ label: 'Organizaciones', href: base }]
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
            <Head title={`Organización: ${organization.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Cargando información de la organización…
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
                        {organization.name}
                    </h2>
                    <p className="mt-1 font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                        {organization.public_id}
                    </p>
                </div>
                <StatusBadge active={organization.is_active} />
            </section>

            <div className="grid grid-cols-12 gap-4 md:gap-6">
                <section className="tail-card col-span-12 overflow-hidden lg:col-span-7">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Información general
                        </h3>
                    </div>
                    <div className="card-body">
                        <dl className="grid grid-cols-12 gap-4 md:gap-6">
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Identificador
                                </dt>
                                <dd className="mt-1 font-mono text-sm break-all text-gray-800 dark:text-white/90">
                                    {organization.slug}
                                </dd>
                            </div>
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Estado técnico
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {organization.is_active ? 'Activo' : 'Inactivo'}
                                </dd>
                            </div>
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Fecha de creación
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {formatDate(organization.created_at)}
                                </dd>
                            </div>
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Última actualización
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {formatDate(organization.updated_at)}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section className="tail-card col-span-12 overflow-hidden lg:col-span-5">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Propietario
                        </h3>
                    </div>
                    <div className="card-body">
                        {organization.owner.available ? (
                            <dl className="space-y-4">
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Nombre
                                    </dt>
                                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                        {organization.owner.name ?? 'Sin información disponible'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Correo
                                    </dt>
                                    <dd className="mt-1 text-sm break-all text-gray-800 dark:text-white/90">
                                        {organization.owner.email ?? 'Sin información disponible'}
                                    </dd>
                                </div>
                            </dl>
                        ) : (
                            <EmptyState
                                compact
                                title="Información no disponible"
                                description={
                                    organization.owner.reason ??
                                    'No hay información de propietario que se pueda mostrar.'
                                }
                            />
                        )}
                    </div>
                </section>

                <section className="tail-card col-span-12 overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Actividad y relaciones disponibles
                        </h3>
                    </div>
                    <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                        <div className="col-span-12 sm:col-span-6">
                            <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                Sucursales
                            </p>
                            <p className="mt-1 text-2xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                {organization.branches_count}
                            </p>
                        </div>
                        <div className="col-span-12 sm:col-span-6">
                            <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                Miembros activos
                            </p>
                            <p className="mt-1 text-2xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                {organization.members_count}
                            </p>
                        </div>
                    </div>
                </section>

                {organization.branches.length > 0 && (
                    <section className="tail-card col-span-12 overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Sucursales
                            </h3>
                        </div>
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[640px]">
                                    <caption className="sr-only">
                                        Sucursales registradas de la organización
                                    </caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Nombre
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                ID público
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Estado
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {organization.branches.map((branch) => (
                                            <tr className="table-row" key={branch.public_id}>
                                                <td className="table-cell font-medium text-gray-800 dark:text-white/90">
                                                    {branch.name}
                                                </td>
                                                <td className="table-cell font-mono text-xs text-gray-700 dark:text-gray-300">
                                                    {branch.public_id}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge active={branch.is_active} />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                )}
            </div>

            <div className="mt-6">
                <Link href={base} className="btn-secondary">
                    Volver al directorio
                </Link>
            </div>
        </PlatformLayout>
    );
}
