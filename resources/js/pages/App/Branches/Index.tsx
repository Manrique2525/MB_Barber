import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { BranchesIndexProps, SharedProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

export default function BranchesIndex({ branches }: BranchesIndexProps) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/branches`;
    const canCreate = permissions.includes('branches.create');
    const canUpdate = permissions.includes('branches.update');
    const canDelete = permissions.includes('branches.delete');

    return (
        <AppLayout>
            <Head title="Sucursales" />

            <PageHeader
                eyebrow="Operación"
                title="Sucursales"
                description="Administra los puntos de atención de este tenant. Los nombres son únicos dentro de la barbería."
                actions={
                    canCreate && <ButtonLink href={`${base}/create`}>Nueva sucursal</ButtonLink>
                }
            />

            <div className="mt-6">
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Sucursales registradas
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {branches.total} en total
                            </p>
                        </div>
                    </div>
                    {branches.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title="Aún no hay sucursales"
                                description="Crea la primera para organizar la operación del tenant."
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[1040px]">
                                    <caption className="sr-only">Listado de sucursales</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Nombre
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Organización
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Zona horaria efectiva
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Dirección
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Teléfono
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Estado
                                            </th>
                                            <th className="px-5 py-4 text-right">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {branches.data.map((branch) => (
                                            <tr className="table-row" key={branch.public_id}>
                                                <td className="table-cell font-medium text-gray-800 dark:text-white/90">
                                                    {branch.name}
                                                </td>
                                                <td className="table-cell">
                                                    {branch.organization.name ?? '—'}
                                                </td>
                                                <td className="table-cell">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="font-mono text-xs text-gray-700 dark:text-gray-300">
                                                            {branch.timezone_effective ??
                                                                'Sin zona disponible'}
                                                        </span>
                                                        <span
                                                            className={`inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ${
                                                                branch.timezone_status === 'valid'
                                                                    ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-300'
                                                                    : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'
                                                            }`}
                                                        >
                                                            {branch.timezone_origin_label}
                                                        </span>
                                                    </div>
                                                    {branch.timezone_message !== null && (
                                                        <p className="mt-1 text-xs text-amber-700 dark:text-amber-300">
                                                            {branch.timezone_message}
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="table-cell">
                                                    {branch.address ?? '—'}
                                                </td>
                                                <td className="table-cell">
                                                    {branch.phone ?? '—'}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge active={branch.is_active} />
                                                </td>
                                                <td className="table-cell text-right">
                                                    <div className="flex flex-wrap justify-end gap-2">
                                                        {canUpdate && (
                                                            <Link
                                                                href={`${base}/${branch.public_id}/edit`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Editar
                                                            </Link>
                                                        )}
                                                        {canDelete && (
                                                            <DeleteButton
                                                                href={`${base}/${branch.public_id}`}
                                                                label={branch.name}
                                                                resource="sucursal"
                                                                gender="feminine"
                                                            />
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </section>

                <Pagination
                    current_page={branches.current_page}
                    last_page={branches.last_page}
                    from={branches.from}
                    to={branches.to}
                    total={branches.total}
                    urlFor={(page) => `${base}?page=${page}`}
                />
            </div>
        </AppLayout>
    );
}
