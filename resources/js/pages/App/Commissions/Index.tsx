import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import CommissionStatusToggle from '@/components/commissions/CommissionStatusToggle';
import AppLayout from '@/layouts/AppLayout';
import type { CommissionsIndexProps, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';

export default function CommissionsIndex({
    rules,
    filters,
    summary,
    available,
}: CommissionsIndexProps) {
    const page = usePage<SharedProps>();
    const { tenant, permissions, flash } = page.props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/commissions`;

    const [search, setSearch] = useState(filters.q);
    const [status, setStatus] = useState(filters.status);
    const [type, setType] = useState(filters.type);
    const [perPage, setPerPage] = useState(filters.per_page);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setSearch(filters.q);
        setStatus(filters.status);
        setType(filters.type);
        setPerPage(filters.per_page);
    }, [filters.q, filters.status, filters.type, filters.per_page]);

    const canManage = permissions.includes('tenant.update');
    const hasFilters = filters.q !== '' || filters.status !== '' || filters.type !== '';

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
            { q: search, status, type, per_page: perPage, page: 1 },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setStatus('');
        setType('');
        setPerPage(15);
        setLoading(true);
        router.get(
            base,
            { q: '', status: '', type: '', per_page: 15, page: 1 },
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
        if (filters.status !== '') params.set('status', filters.status);
        if (filters.type !== '') params.set('type', filters.type);
        if (filters.per_page !== 15) params.set('per_page', String(filters.per_page));

        return `${base}?${params.toString()}`;
    };

    if (!available) {
        return (
            <AppLayout>
                <Head title="Comisiones" />
                <PageHeader
                    eyebrow="Configuración"
                    title="Comisiones"
                    description="Administración de reglas de comisión por barbero o por servicio."
                />
                <div className="tail-card mt-6 overflow-hidden">
                    <EmptyState
                        title="Módulo no disponible"
                        description="El módulo de comisiones no está disponible hasta aplicar la migración correspondiente en un entorno autorizado."
                    />
                </div>
            </AppLayout>
        );
    }

    const metrics = [
        {
            label: 'Total de reglas',
            value: summary.total,
            tone: 'text-gray-800 dark:text-white/90',
        },
        {
            label: 'Activas',
            value: summary.active,
            tone: 'text-emerald-600 dark:text-emerald-400',
        },
        {
            label: 'Inactivas',
            value: summary.inactive,
            tone: 'text-amber-600 dark:text-amber-400',
        },
    ];

    return (
        <AppLayout>
            <Head title="Comisiones" />

            <PageHeader
                eyebrow="Configuración"
                title="Comisiones"
                description="Configura reglas fijas o porcentuales por barbero o servicio. El cálculo, la prioridad y la liquidación siguen pendientes de decisión; aquí solo se administra la regla."
                actions={canManage && <ButtonLink href={`${base}/create`}>Nueva regla</ButtonLink>}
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
                    className="grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_160px_160px_120px_auto]"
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
                            placeholder="Barbero o servicio"
                            maxLength={120}
                        />
                    </label>

                    <label className="block">
                        <span className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Aplicación
                        </span>
                        <select
                            className="input"
                            value={type}
                            onChange={(event) => setType(event.target.value)}
                        >
                            <option value="">Todas</option>
                            <option value="barber">Barberos</option>
                            <option value="service">Servicios</option>
                        </select>
                    </label>

                    <label className="block">
                        <span className="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Estado
                        </span>
                        <select
                            className="input"
                            value={status}
                            onChange={(event) => setStatus(event.target.value)}
                        >
                            <option value="">Todos</option>
                            <option value="active">Activas</option>
                            <option value="inactive">Inactivas</option>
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
                                Reglas configuradas
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {rules.total} {rules.total === 1 ? 'resultado' : 'resultados'}
                                {hasFilters ? ' con los filtros aplicados' : ''}
                            </p>
                        </div>
                        {loading && (
                            <span className="text-sm text-gray-500 dark:text-gray-400">
                                Actualizando…
                            </span>
                        )}
                    </div>

                    {rules.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title={hasFilters ? 'Sin resultados' : 'No hay reglas'}
                                description={
                                    hasFilters
                                        ? 'Ajusta la búsqueda o limpia los filtros para ver las reglas configuradas.'
                                        : 'Crea la primera regla de comisión para esta organización.'
                                }
                                action={
                                    canManage && !hasFilters ? (
                                        <ButtonLink href={`${base}/create`}>Crear regla</ButtonLink>
                                    ) : undefined
                                }
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[880px]">
                                    <caption className="sr-only">
                                        Listado de reglas de comisión
                                    </caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Regla
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Aplicación
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Configuración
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
                                        {rules.data.map((rule) => (
                                            <tr className="table-row" key={rule.public_id}>
                                                <td className="table-cell">
                                                    <Link
                                                        href={`${base}/${rule.public_id}`}
                                                        className="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90 dark:hover:text-brand-400"
                                                    >
                                                        {rule.target_label}
                                                    </Link>
                                                    <span className="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                                        {rule.target_type === 'barber'
                                                            ? 'Por barbero'
                                                            : 'Por servicio'}
                                                    </span>
                                                </td>
                                                <td className="table-cell">
                                                    {rule.barber?.full_name ??
                                                        rule.service?.name ??
                                                        rule.target_label}
                                                </td>
                                                <td className="table-cell">
                                                    <span className="block">
                                                        {rule.calculation_type === 'fixed'
                                                            ? 'Fija'
                                                            : 'Porcentual'}
                                                    </span>
                                                    <span className="mt-0.5 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                                        {rule.value_display}
                                                    </span>
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge active={rule.is_active} />
                                                </td>
                                                <td className="table-cell text-sm whitespace-nowrap text-gray-500 dark:text-gray-400">
                                                    {formatDate(rule.updated_at ?? rule.created_at)}
                                                </td>
                                                <td className="table-cell text-right">
                                                    {canManage && (
                                                        <div className="flex flex-wrap justify-end gap-2">
                                                            <Link
                                                                href={`${base}/${rule.public_id}`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Ver
                                                            </Link>
                                                            <Link
                                                                href={`${base}/${rule.public_id}/edit`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Editar
                                                            </Link>
                                                            <CommissionStatusToggle
                                                                href={`${base}/${rule.public_id}/toggle`}
                                                                label={rule.target_label}
                                                                isActive={rule.is_active}
                                                            />
                                                            <DeleteButton
                                                                href={`${base}/${rule.public_id}`}
                                                                label={rule.target_label}
                                                                resource="regla de comisión"
                                                                gender="feminine"
                                                            />
                                                        </div>
                                                    )}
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
                    current_page={rules.current_page}
                    last_page={rules.last_page}
                    from={rules.from}
                    to={rules.to}
                    total={rules.total}
                    urlFor={urlFor}
                />
            </div>
        </AppLayout>
    );
}

function formatDate(value: string | null): string {
    if (!value) return '—';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('es-MX', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
    }).format(date);
}
