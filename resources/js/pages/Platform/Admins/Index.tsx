import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import StatusBadge from '@/components/app/StatusBadge';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformAdminSort, PlatformAdminStatus, PlatformAdminsProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const base = '/sistema/administradores';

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
              timeZone: 'America/Mexico_City',
          }).format(date);
}

export default function PlatformAdminsIndex({
    admins,
    filters,
    options,
    errors,
    flash,
    platformAuth,
}: PlatformAdminsProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [platformRootBreadcrumb(permissions), { label: 'Administradores' }];
    const [search, setSearch] = useState(filters.q);
    const [status, setStatus] = useState<PlatformAdminStatus>(filters.status);
    const [role, setRole] = useState(filters.role);
    const [sort, setSort] = useState<PlatformAdminSort>(filters.sort);
    const [direction, setDirection] = useState<'asc' | 'desc'>(filters.direction);
    const [perPage, setPerPage] = useState(filters.per_page);
    const [processing, setProcessing] = useState(false);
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

    const queryParams = (page?: number): URLSearchParams => {
        const params = new URLSearchParams();

        if (search !== '') {
            params.set('q', search);
        }
        params.set('status', status);
        params.set('role', role);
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

    const clearFilters = () => {
        if (processing) return;

        setSearch('');
        setStatus('all');
        setRole('all');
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

    const urlForPage = (page: number): string => `${base}?${queryParams(page).toString()}`;

    return (
        <PlatformLayout>
            <Head title="Administradores de plataforma" />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                    Administradores de plataforma
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Consulta de cuentas administrativas. Esta vista es de solo lectura y no permite
                    modificar identidades, estados ni permisos.
                </p>
            </section>

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Cargando administradores…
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
                            La búsqueda solo considera cuentas administrativas de plataforma.
                        </p>
                    </div>
                </div>
                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    <label className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <span className="label">Administrador</span>
                        <input
                            className="input"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Nombre, correo o rol"
                            aria-label="Buscar administradores"
                        />
                    </label>

                    <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                        <AdvancedSelect<PlatformAdminStatus>
                            label="Estado"
                            placeholder="Todos"
                            options={options.statuses.map((option) => ({
                                value: option.value as PlatformAdminStatus,
                                label: option.label,
                            }))}
                            value={status}
                            onChange={(value) => setStatus(value ?? 'all')}
                        />
                    </div>

                    <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                        <AdvancedSelect<string>
                            label="Rol"
                            placeholder="Todos"
                            options={options.roles}
                            value={role}
                            onChange={(value) => setRole(value ?? 'all')}
                        />
                    </div>

                    <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                        <AdvancedSelect<PlatformAdminSort>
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
                <div className="card-footer flex flex-wrap gap-3">
                    <button type="submit" className="btn-primary" disabled={processing}>
                        Aplicar filtros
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

            <section className="tail-card mt-6 overflow-hidden" aria-busy={processing || loading}>
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Cuentas administrativas
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {admins.total} en total
                        </p>
                    </div>
                </div>

                {admins.data.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title="No hay administradores para mostrar"
                            description="Ajusta los filtros o consulta nuevamente cuando exista actividad administrativa."
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[820px]">
                                <caption className="sr-only">
                                    Directorio paginado de administradores de plataforma
                                </caption>
                                <thead className="table-head">
                                    <tr>
                                        <th scope="col" className="px-5 py-4">
                                            Administrador
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Correo
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Rol
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Estado
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Alta
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {admins.data.map((admin) => (
                                        <tr className="table-row" key={admin.reference}>
                                            <td className="table-cell">
                                                <Link
                                                    href={`${base}/${admin.reference}`}
                                                    className="font-medium text-brand-600 hover:underline dark:text-brand-400"
                                                >
                                                    {admin.name}
                                                </Link>
                                                <span className="mt-0.5 block font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                                                    {admin.reference}
                                                </span>
                                            </td>
                                            <td className="table-cell break-all text-gray-700 dark:text-gray-300">
                                                {admin.email}
                                            </td>
                                            <td className="table-cell font-mono text-xs text-gray-700 dark:text-gray-300">
                                                {admin.role}
                                            </td>
                                            <td className="table-cell">
                                                <StatusBadge
                                                    tone={
                                                        statusTones[
                                                            admin.status as keyof typeof statusTones
                                                        ] ?? 'neutral'
                                                    }
                                                >
                                                    {admin.status_label}
                                                </StatusBadge>
                                            </td>
                                            <td className="table-cell whitespace-nowrap text-gray-500 tabular-nums dark:text-gray-400">
                                                {formatDate(admin.created_at)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}

                <Pagination
                    current_page={admins.current_page}
                    last_page={admins.last_page}
                    from={admins.from}
                    to={admins.to}
                    total={admins.total}
                    urlFor={urlForPage}
                />
            </section>
        </PlatformLayout>
    );
}
