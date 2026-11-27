import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import StatusBadge from '@/components/app/StatusBadge';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type {
    PlatformOrganizationSort,
    PlatformOrganizationStatus,
    PlatformOrganizationsProps,
} from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

const base = '/sistema/organizaciones';

export default function PlatformOrganizationsIndex({
    organizations,
    filters,
    options,
    errors,
    flash,
    platformAuth,
}: PlatformOrganizationsProps) {
    const [search, setSearch] = useState(filters.q);
    const [status, setStatus] = useState<PlatformOrganizationStatus>(filters.status);
    const [sort, setSort] = useState<PlatformOrganizationSort>(filters.sort);
    const [direction, setDirection] = useState<'asc' | 'desc'>(filters.direction);
    const [perPage, setPerPage] = useState(filters.per_page);
    const [processing, setProcessing] = useState(false);

    const errorMessage = flash.error ?? Object.values(errors)[0] ?? null;
    const successMessage = flash.success ?? null;
    const permissions = platformAuth?.permissions ?? [];
    const canCreate = permissions.includes('platform.organizations.manage');
    const hasFilters = filters.q !== '' || filters.status !== 'all';
    const breadcrumbItems = [platformRootBreadcrumb(permissions), { label: 'Organizaciones' }];

    const queryParams = (page?: number): URLSearchParams => {
        const params = new URLSearchParams();

        if (search !== '') {
            params.set('q', search);
        }
        params.set('status', status);
        params.set('sort', sort);
        params.set('direction', direction);
        params.set('per_page', String(perPage));

        if (page !== undefined) {
            params.set('page', String(page));
        }

        return params;
    };

    const requestParams = (): Record<string, string> => {
        const params: Record<string, string> = {};
        queryParams().forEach((value, key) => {
            params[key] = value;
        });

        return params;
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (processing) return;

        setProcessing(true);
        router.get(base, requestParams(), {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setProcessing(false),
        });
    };

    const urlForPage = (page: number): string => `${base}?${queryParams(page).toString()}`;

    const clearFilters = () => {
        if (processing) return;

        setSearch('');
        setStatus('all');
        setSort('created_at');
        setDirection('desc');
        setPerPage(15);
        setProcessing(true);
        router.get(
            base,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <PlatformLayout>
            <Head title="Organizaciones" />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                        Organizaciones
                    </h2>
                    <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                        Directorio central de barberías. La consulta no expone datos operativos ni
                        estados comerciales no aprobados.
                    </p>
                </div>
                {canCreate && (
                    <Link href={`${base}/crear`} className="btn-primary shrink-0">
                        Nueva organización
                    </Link>
                )}
            </section>

            {successMessage && (
                <div
                    className="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-400"
                    role="status"
                >
                    {successMessage}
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

            <form onSubmit={submit} className="tail-card overflow-hidden" aria-busy={processing}>
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Filtros
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Busca por nombre, slug o identificador público.
                        </p>
                    </div>
                </div>
                <div className="card-body">
                    <div className="grid grid-cols-12 gap-4 md:gap-6">
                        <label className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <span className="label">Organización</span>
                            <input
                                className="input"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Nombre, slug o ID público"
                                aria-label="Buscar organizaciones"
                            />
                        </label>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <AdvancedSelect<PlatformOrganizationStatus>
                                label="Estado"
                                placeholder="Todos"
                                options={options.statuses}
                                value={status}
                                onChange={(value) => setStatus(value ?? 'all')}
                                hint="Activo e Inactivo reflejan is_active."
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <AdvancedSelect<PlatformOrganizationSort>
                                label="Ordenar por"
                                options={options.sorts}
                                value={sort}
                                onChange={(value) => setSort(value ?? 'created_at')}
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <AdvancedSelect<'asc' | 'desc'>
                                label="Dirección"
                                options={[
                                    { value: 'asc', label: 'Ascendente' },
                                    { value: 'desc', label: 'Descendente' },
                                ]}
                                value={direction}
                                onChange={(value) => setDirection(value ?? 'asc')}
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <AdvancedSelect<number>
                                label="Por página"
                                options={options.per_page.map((value) => ({
                                    value,
                                    label: String(value),
                                }))}
                                value={perPage}
                                onChange={(value) => setPerPage(value ?? 15)}
                            />
                        </div>
                    </div>
                </div>
                <div className="card-footer flex flex-wrap gap-3">
                    <button type="submit" className="btn-primary" disabled={processing}>
                        {processing ? 'Consultando...' : 'Aplicar filtros'}
                    </button>
                    <button
                        type="button"
                        className="btn-secondary"
                        onClick={clearFilters}
                        disabled={processing}
                    >
                        Limpiar
                    </button>
                </div>
            </form>

            <div className="mt-6">
                <section className="tail-card overflow-hidden" aria-busy={processing}>
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Organizaciones registradas
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {organizations.total} en total
                            </p>
                        </div>
                    </div>

                    {organizations.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title={
                                    hasFilters
                                        ? 'No encontramos organizaciones'
                                        : 'Todavía no hay organizaciones'
                                }
                                description={
                                    hasFilters
                                        ? 'Ajusta los filtros para ampliar la consulta.'
                                        : 'El directorio central se mostrará aquí cuando exista información real.'
                                }
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[760px]">
                                    <caption className="sr-only">
                                        {processing
                                            ? 'Cargando organizaciones'
                                            : 'Listado de organizaciones'}
                                    </caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Organización
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                ID público
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Estado
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Sucursales
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Alta
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {organizations.data.map((organization) => (
                                            <tr className="table-row" key={organization.public_id}>
                                                <td className="table-cell">
                                                    <Link
                                                        href={`${base}/${organization.public_id}`}
                                                        className="group block"
                                                        aria-label={`Ver detalle de ${organization.name}`}
                                                    >
                                                        <span className="block font-medium text-gray-800 group-hover:text-brand-600 dark:text-white/90 dark:group-hover:text-brand-400">
                                                            {organization.name}
                                                        </span>
                                                        <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                            /{organization.slug}
                                                        </span>
                                                    </Link>
                                                </td>
                                                <td className="table-cell font-mono text-xs text-gray-700 dark:text-gray-300">
                                                    {organization.public_id}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge active={organization.is_active} />
                                                </td>
                                                <td className="table-cell text-gray-700 tabular-nums dark:text-gray-300">
                                                    {organization.branches_count}{' '}
                                                    {organization.branches_count === 1
                                                        ? 'sucursal'
                                                        : 'sucursales'}
                                                </td>
                                                <td className="table-cell text-gray-500 tabular-nums dark:text-gray-400">
                                                    {organization.created_at?.slice(0, 10) ?? '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    <Pagination
                        current_page={organizations.current_page}
                        last_page={organizations.last_page}
                        from={organizations.from}
                        to={organizations.to}
                        total={organizations.total}
                        urlFor={urlForPage}
                    />
                </section>
            </div>
        </PlatformLayout>
    );
}
