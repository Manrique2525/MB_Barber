import AppointmentLifecycleCard from '@/components/app/appointments/AppointmentLifecycleCard';
import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import Pagination from '@/components/app/Pagination';
import StatCard from '@/components/app/StatCard';
import AppLayout from '@/layouts/AppLayout';
import type { AppointmentCareFilters, AppointmentCarePageProps, SharedProps } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const formatNumber = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function AppointmentCareIndex({ care }: AppointmentCarePageProps) {
    const {
        available,
        generated_at,
        date,
        timezone,
        scope,
        filters,
        options,
        summary,
        items,
        unavailable,
        notice,
    } = care;
    const { tenant, flash, errors } = usePage<SharedProps & { errors?: Record<string, string> }>()
        .props;
    const base = `/app/${tenant?.slug ?? ''}/atencion-citas`;
    const [current, setCurrent] = useState<AppointmentCareFilters>(filters);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setCurrent(filters);
    }, [
        filters.date,
        filters.branch,
        filters.barber,
        filters.status,
        filters.time_window,
        filters.per_page,
        filters.page,
        filters.appointment,
    ]);

    const queryFor = (page = current.page) => {
        const params = new URLSearchParams({
            date: current.date,
            branch: current.branch,
            barber: current.barber,
            status: current.status,
            time_window: current.time_window,
            per_page: String(current.per_page),
            page: String(page),
        });

        if (current.appointment !== '') {
            params.set('appointment', current.appointment);
        }

        return params.toString();
    };

    const reload = (page = current.page) => {
        router.get(
            `${base}?${queryFor(page)}`,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    const apply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        reload(1);
    };

    const change = <K extends keyof AppointmentCareFilters>(
        key: K,
        value: AppointmentCareFilters[K],
    ) => {
        setCurrent((previous) => ({
            ...previous,
            [key]: value,
            page: 1,
            appointment: '',
        }));
    };

    const errorMessage = flash.error ?? Object.values(errors ?? {})[0] ?? null;
    const branchLabel =
        current.branch === 'all'
            ? 'Todas las sucursales'
            : (options.branches.find((option) => option.value === current.branch)?.label ??
              'Sucursal no disponible');

    return (
        <AppLayout>
            <Head title="Centro de atención de citas" />

            <PageHeader
                eyebrow="Operación · Atención"
                title="Centro de atención de citas"
                description="Seguimiento de citas reales del día con su estado, cliente, servicios y contexto de sucursal."
                actions={
                    <div className="text-right text-sm text-gray-500 tabular-nums dark:text-gray-400">
                        <p>
                            {date} · {branchLabel}
                        </p>
                        <p>
                            Actualizado {generated_at.date} {generated_at.time} · {timezone}
                        </p>
                    </div>
                }
            />

            <Card
                title="Filtros de atención"
                bodyClassName="p-5 sm:p-6"
                className="mb-6"
                actions={
                    <span className="text-xs" role="status" aria-live="polite">
                        {loading
                            ? 'Actualizando…'
                            : scope === 'own_barber'
                              ? 'Solo tu agenda'
                              : 'Todo el espacio'}
                    </span>
                }
            >
                {errorMessage && (
                    <div
                        className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                        role="alert"
                    >
                        {errorMessage}
                    </div>
                )}

                <form
                    className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-6"
                    onSubmit={apply}
                    aria-busy={loading}
                >
                    <label className="block">
                        <span className="label">Fecha local</span>
                        <input
                            type="date"
                            className="input mt-1.5"
                            value={current.date}
                            onChange={(event) => change('date', event.target.value)}
                        />
                    </label>

                    <label className="block">
                        <span className="label">Estado</span>
                        <select
                            className="input mt-1.5"
                            value={current.status}
                            onChange={(event) => change('status', event.target.value)}
                        >
                            {options.statuses.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>

                    <label className="block">
                        <span className="label">Horario</span>
                        <select
                            className="input mt-1.5"
                            value={current.time_window}
                            onChange={(event) => change('time_window', event.target.value)}
                        >
                            {options.time_windows.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>

                    {options.branches.length > 0 && (
                        <label className="block">
                            <span className="label">Sucursal</span>
                            <select
                                className="input mt-1.5"
                                value={current.branch}
                                onChange={(event) => change('branch', event.target.value)}
                            >
                                <option value="all">Todas las sucursales</option>
                                {options.branches.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label} · {option.timezone}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}

                    {options.barbers.length > 0 && (
                        <label className="block">
                            <span className="label">Barbero</span>
                            <select
                                className="input mt-1.5"
                                value={current.barber}
                                onChange={(event) => change('barber', event.target.value)}
                            >
                                <option value="all">Todos los barberos</option>
                                {options.barbers.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}

                    <label className="block">
                        <span className="label">Resultados por página</span>
                        <select
                            className="input mt-1.5"
                            value={current.per_page}
                            onChange={(event) => change('per_page', Number(event.target.value))}
                        >
                            {options.per_page.map((value) => (
                                <option key={value} value={value}>
                                    {value}
                                </option>
                            ))}
                        </select>
                    </label>

                    <div className="flex items-end sm:col-span-2 xl:col-span-6">
                        <button type="submit" className="btn-primary" disabled={loading}>
                            {loading ? 'Actualizando…' : 'Aplicar filtros'}
                        </button>
                    </div>
                </form>
            </Card>

            {!available ? (
                <Card title="Centro no disponible" bodyClassName="p-5 sm:p-6">
                    <EmptyState title="Sin acceso a las citas" description={notice} />
                </Card>
            ) : (
                <>
                    <p className="mb-4 text-sm text-gray-500 dark:text-gray-400">{notice}</p>

                    <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 2xl:grid-cols-7">
                        {summary.map((entry) => (
                            <StatCard
                                key={entry.key}
                                label={entry.label}
                                value={formatNumber(entry.count)}
                                tone={entry.tone}
                                meta="Citas reales del día"
                            />
                        ))}
                    </div>

                    {unavailable.length > 0 && (
                        <Card
                            title="Fuera de este centro"
                            bodyClassName="p-5 sm:p-6"
                            className="mb-6"
                        >
                            <ul className="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                                {unavailable.map((entry) => (
                                    <li
                                        key={entry.key}
                                        className="rounded-lg border border-gray-100 px-4 py-3 dark:border-gray-800"
                                    >
                                        <p className="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                            {entry.label}
                                        </p>
                                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {entry.reason}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    {items.data.length === 0 ? (
                        <Card title="Citas del día" bodyClassName="p-5 sm:p-6">
                            <EmptyState
                                title="No hay citas para estos filtros"
                                description="Ajusta la fecha, la sucursal, el barbero, el estado o el horario para consultar otros registros reales."
                            />
                        </Card>
                    ) : (
                        <Card
                            title={`Citas del día (${formatNumber(items.total)})`}
                            bodyClassName="p-5 sm:p-6"
                        >
                            <ul className="space-y-5">
                                {items.data.map((item) => (
                                    <AppointmentLifecycleCard key={item.public_id} item={item} />
                                ))}
                            </ul>

                            <div className="mt-6">
                                <Pagination
                                    current_page={items.current_page}
                                    last_page={items.last_page}
                                    from={items.from}
                                    to={items.to}
                                    total={items.total}
                                    urlFor={(page) => `${base}?${queryFor(page)}`}
                                />
                            </div>
                        </Card>
                    )}
                </>
            )}
        </AppLayout>
    );
}
