import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ServiceStatusToggle from '@/components/services/ServiceStatusToggle';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { ServiceFilters, ServicesIndexProps, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';

export default function ServicesIndex({ services, filters, summary }: ServicesIndexProps) {
    const page = usePage<SharedProps>();
    const { tenant, permissions, flash } = page.props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/services`;

    const [search, setSearch] = useState(filters.q);
    const [status, setStatus] = useState<ServiceFilters['status']>(filters.status);
    const [perPage, setPerPage] = useState(filters.per_page);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setSearch(filters.q);
        setStatus(filters.status);
        setPerPage(filters.per_page);
    }, [filters.q, filters.status, filters.per_page]);

    const canCreate = permissions.includes('services.create');
    const canUpdate = permissions.includes('services.update');
    const canDelete = permissions.includes('services.delete');
    const canView = permissions.includes('services.view');
    const hasFilters = filters.q !== '' || filters.status !== 'all';

    const errorMessage = useMemo(() => {
        if (flash?.error) return flash.error;
        const errors = page.props.errors as Record<string, string> | undefined;
        return errors ? Object.values(errors)[0] : undefined;
    }, [flash?.error, page.props.errors]);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setLoading(true);
        router.get(
            base,
            { q: search, status, per_page: perPage, page: 1 },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('all');
        setPerPage(15);
        setLoading(true);
        router.get(
            base,
            { q: '', status: 'all', per_page: 15, page: 1 },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const urlFor = (pageNumber: number) => {
        const params = new URLSearchParams({ page: String(pageNumber) });

        if (filters.q !== '') params.set('q', filters.q);
        if (filters.status !== 'all') params.set('status', filters.status);
        if (filters.per_page !== 15) params.set('per_page', String(filters.per_page));

        return `${base}?${params.toString()}`;
    };

    const metrics = [
        {
            label: 'Total de servicios',
            value: summary.total,
            tone: 'text-gray-800 dark:text-white/90',
        },
        { label: 'Activos', value: summary.active, tone: 'text-emerald-600 dark:text-emerald-400' },
        { label: 'Inactivos', value: summary.inactive, tone: 'text-amber-600 dark:text-amber-400' },
    ];

    return (
        <AppLayout>
            <Head title="Servicios" />

            <PageHeader
                eyebrow="Catálogo"
                title="Servicios"
                description="Administra duración, precios, buffers e impuestos de los servicios de esta organización. Los precios se guardan en unidades menores de la moneda configurada."
                actions={
                    canCreate && <ButtonLink href={`${base}/create`}>Nuevo servicio</ButtonLink>
                }
            />

            <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                {metrics.map((metric) => (
                    <section className="tail-card p-5" key={metric.label}>
                        <p className="text-xs font-medium tracking-[0.04em] text-gray-500 uppercase dark:text-gray-400">
                            {metric.label}
                        </p>
                        <p className={`mt-2 text-2xl font-semibold tabular-nums ${metric.tone}`}>
                            {metric.value}
                        </p>
                    </section>
                ))}
            </div>

            <section className="tail-card mt-6 p-5 sm:p-6">
                <form
                    onSubmit={applyFilters}
                    className="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_160px_120px_auto]"
                    aria-busy={loading}
                >
                    <label className="block">
                        <span className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Buscar
                        </span>
                        <input
                            type="search"
                            className="input"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Nombre o descripción"
                            maxLength={120}
                        />
                    </label>

                    <label className="block">
                        <span className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Estado
                        </span>
                        <select
                            className="input"
                            value={status}
                            onChange={(event) =>
                                setStatus(event.target.value as ServiceFilters['status'])
                            }
                        >
                            <option value="all">Todos</option>
                            <option value="active">Activos</option>
                            <option value="inactive">Inactivos</option>
                        </select>
                    </label>

                    <label className="block">
                        <span className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Por página
                        </span>
                        <select
                            className="input"
                            value={perPage}
                            onChange={(event) => setPerPage(Number(event.target.value))}
                        >
                            <option value={10}>10</option>
                            <option value={15}>15</option>
                            <option value={25}>25</option>
                            <option value={50}>50</option>
                        </select>
                    </label>

                    <div className="flex items-end gap-2">
                        <button type="submit" className="btn-primary" disabled={loading}>
                            {loading ? 'Filtrando…' : 'Filtrar'}
                        </button>
                        <button
                            type="button"
                            className="btn-secondary"
                            onClick={resetFilters}
                            disabled={loading || !hasFilters}
                        >
                            Limpiar
                        </button>
                    </div>
                </form>

                {errorMessage && (
                    <p
                        className="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300"
                        role="alert"
                    >
                        {errorMessage}
                    </p>
                )}
            </section>

            <div className="mt-6">
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Catálogo de servicios
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {services.total} {services.total === 1 ? 'resultado' : 'resultados'}
                                {hasFilters ? ' con los filtros aplicados' : ''}
                            </p>
                        </div>
                        {loading && (
                            <span className="text-sm text-gray-500 dark:text-gray-400">
                                Actualizando…
                            </span>
                        )}
                    </div>

                    {services.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title={hasFilters ? 'Sin resultados' : 'Aún no hay servicios'}
                                description={
                                    hasFilters
                                        ? 'Ajusta la búsqueda o limpia los filtros para ver el catálogo completo.'
                                        : 'Crea el catálogo base de esta organización.'
                                }
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[980px]">
                                    <caption className="sr-only">Listado de servicios</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Servicio
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Duración
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Precio
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Impuesto
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Estado
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Actualizado
                                            </th>
                                            <th className="px-5 py-4 text-right">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {services.data.map((service) => (
                                            <tr className="table-row" key={service.public_id}>
                                                <td className="table-cell">
                                                    <span className="block font-medium text-gray-800 dark:text-white/90">
                                                        {service.name}
                                                    </span>
                                                    {service.description && (
                                                        <span className="mt-0.5 block max-w-xs text-sm text-gray-500 dark:text-gray-400">
                                                            {service.description}
                                                        </span>
                                                    )}
                                                    <span className="mt-1 block font-mono text-xs text-gray-400 dark:text-gray-500">
                                                        {service.public_id}
                                                    </span>
                                                </td>
                                                <td className="table-cell whitespace-nowrap">
                                                    {formatDuration(service.duration_minutes)}
                                                </td>
                                                <td className="table-cell font-medium text-gray-800 tabular-nums dark:text-white/90">
                                                    {service.price_display}
                                                </td>
                                                <td className="table-cell">
                                                    {service.tax_included
                                                        ? 'Incluido'
                                                        : 'No incluido'}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge active={service.is_active} />
                                                </td>
                                                <td className="table-cell text-sm whitespace-nowrap text-gray-500 dark:text-gray-400">
                                                    {formatDate(
                                                        service.updated_at ?? service.created_at,
                                                    )}
                                                </td>
                                                <td className="table-cell text-right">
                                                    <div className="flex flex-wrap justify-end gap-2">
                                                        {canView && (
                                                            <Link
                                                                href={`${base}/${service.public_id}`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Ver
                                                            </Link>
                                                        )}
                                                        {canUpdate && (
                                                            <>
                                                                <Link
                                                                    href={`${base}/${service.public_id}/edit`}
                                                                    className="btn-secondary px-3 py-1.5 text-xs"
                                                                >
                                                                    Editar
                                                                </Link>
                                                                <ServiceStatusToggle
                                                                    href={`${base}/${service.public_id}/toggle`}
                                                                    name={service.name}
                                                                    isActive={service.is_active}
                                                                />
                                                            </>
                                                        )}
                                                        {canDelete && (
                                                            <DeleteButton
                                                                href={`${base}/${service.public_id}`}
                                                                label={service.name}
                                                                resource="servicio"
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
                    current_page={services.current_page}
                    last_page={services.last_page}
                    from={services.from}
                    to={services.to}
                    total={services.total}
                    urlFor={urlFor}
                />
            </div>
        </AppLayout>
    );
}

function formatDuration(minutes: number): string {
    if (minutes < 60) return `${minutes} min`;

    const hours = Math.floor(minutes / 60);
    const remaining = minutes % 60;

    return remaining === 0 ? `${hours} h` : `${hours} h ${remaining} min`;
}

function formatDate(value: string | null): string {
    if (!value) return '—';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('es-MX', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}
