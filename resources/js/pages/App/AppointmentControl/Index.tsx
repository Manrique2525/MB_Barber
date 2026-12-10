import AppointmentLifecycleCard from '@/components/app/appointments/AppointmentLifecycleCard';
import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import Pagination from '@/components/app/Pagination';
import StatCard from '@/components/app/StatCard';
import AppLayout from '@/layouts/AppLayout';
import type {
    AppointmentCareFilters,
    AppointmentControlCenterPageProps,
    OperationalActivityLiveAlert,
    OperationalActivityWorkloadRow,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const alertToneClass: Record<OperationalActivityLiveAlert['tone'], string> = {
    danger: 'border-red-200 bg-red-50 text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200',
    warning:
        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200',
    info: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200',
    success:
        'border-green-200 bg-green-50 text-green-800 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200',
};

const formatNumber = (value: number) => new Intl.NumberFormat('es-ES').format(value);

function WorkloadRows({
    title,
    rows,
    empty,
}: {
    title: string;
    rows: OperationalActivityWorkloadRow[];
    empty: string;
}) {
    return (
        <section>
            <h3 className="text-sm font-semibold text-gray-900 dark:text-white">{title}</h3>
            {rows.length === 0 ? (
                <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">{empty}</p>
            ) : (
                <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
                    {rows.slice(0, 6).map((row) => (
                        <li
                            key={row.key}
                            className="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0"
                        >
                            <div className="min-w-0">
                                <p className="truncate text-sm font-medium text-gray-900 dark:text-white">
                                    {row.name || 'Sin asignar'}
                                </p>
                                <p className="mt-1 text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                    {formatNumber(row.appointment_count)} citas ·{' '}
                                    {formatNumber(row.active_count)} activas ·{' '}
                                    {formatNumber(row.booked_minutes)} min
                                </p>
                                {row.attention_count > 0 && (
                                    <p className="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">
                                        {formatNumber(row.attention_count)} requieren atención
                                    </p>
                                )}
                            </div>
                            {row.href && (
                                <Link
                                    href={row.href}
                                    className="btn-tertiary shrink-0 px-2 py-1 text-xs"
                                    preserveScroll
                                >
                                    Ver
                                </Link>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

export default function AppointmentControlCenterIndex({
    control,
}: AppointmentControlCenterPageProps) {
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
        live,
        workload,
        incidents,
        timeline,
        unavailable,
        notice,
        context_links,
    } = control;
    const { tenant, flash, errors } = usePage<SharedProps & { errors?: Record<string, string> }>()
        .props;
    const base = `/app/${tenant?.slug ?? ''}/control-citas`;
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
            <Head title="Centro de control de citas" />

            <PageHeader
                eyebrow="Operación · Control"
                title="Centro de control de citas"
                description="Vista de mando de la jornada: citas, seguimiento de estados, pulso, carga e incidencias en una sola superficie, con acceso al detalle donde corresponde."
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
                title="Filtros del centro de control"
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
                <Card title="Centro no disponible">
                    <p className="text-sm text-gray-600 dark:text-gray-300">{notice}</p>
                    {unavailable.length > 0 && (
                        <ul className="mt-4 space-y-2 text-sm text-gray-500 dark:text-gray-400">
                            {unavailable.map((entry) => (
                                <li key={entry.key}>
                                    <span className="font-medium text-gray-700 dark:text-gray-200">
                                        {entry.label}:
                                    </span>{' '}
                                    {entry.reason}
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            ) : (
                <>
                    <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {summary.map((entry) => (
                            <StatCard
                                key={entry.key}
                                label={entry.label}
                                value={formatNumber(entry.count)}
                                tone={entry.tone}
                                meta="Registros reales del día"
                            />
                        ))}
                    </div>

                    <div className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <Card
                            title="Pulso operativo"
                            actions={
                                <span className="text-xs text-gray-500 dark:text-gray-400">
                                    Se actualiza cada {live.refresh_interval_seconds}s
                                </span>
                            }
                        >
                            <div className="grid grid-cols-2 gap-3">
                                {[
                                    ['En servicio', live.in_service],
                                    ['Con check-in', live.checked_in],
                                    ['Inician pronto', live.starting_soon],
                                    ['Atrasadas', live.overdue],
                                ].map(([label, value]) => (
                                    <div
                                        key={label}
                                        className="rounded-lg border border-gray-100 px-4 py-3 dark:border-gray-800"
                                    >
                                        <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                            {label}
                                        </p>
                                        <p className="mt-1 text-xl font-semibold text-gray-900 tabular-nums dark:text-white">
                                            {formatNumber(Number(value))}
                                        </p>
                                    </div>
                                ))}
                            </div>

                            <div className="mt-4">
                                {live.alerts.length === 0 ? (
                                    <p className="text-sm text-gray-500 dark:text-gray-400">
                                        Sin alertas operativas en este momento.
                                    </p>
                                ) : (
                                    <ul className="grid grid-cols-1 gap-3">
                                        {live.alerts.map((alert) => (
                                            <li
                                                key={alert.key}
                                                className={`rounded-lg border px-4 py-3 ${alertToneClass[alert.tone]}`}
                                            >
                                                <p className="text-sm font-semibold">
                                                    {alert.label}
                                                </p>
                                                <p className="mt-1 text-xs opacity-80">
                                                    {alert.description}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>
                        </Card>

                        <Card title="Carga de trabajo">
                            <div className="grid grid-cols-1 gap-6">
                                <WorkloadRows
                                    title="Por barbero"
                                    rows={workload.by_barber}
                                    empty="Sin carga asignada a barberos para la selección actual."
                                />
                                <WorkloadRows
                                    title="Por sucursal"
                                    rows={workload.by_branch}
                                    empty="Sin carga registrada por sucursal para la selección actual."
                                />
                            </div>
                        </Card>
                    </div>

                    <div className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <Card
                            title="Incidencias abiertas"
                            actions={
                                <span className="text-xs text-gray-500 dark:text-gray-400">
                                    {incidents.open.length} abiertas · {incidents.history.length}{' '}
                                    cierres recientes
                                </span>
                            }
                        >
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                {incidents.notice}
                            </p>
                            {incidents.open.length === 0 ? (
                                <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">
                                    No hay incidencias abiertas para la selección actual.
                                </p>
                            ) : (
                                <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
                                    {incidents.open.slice(0, 5).map((incident) => (
                                        <li
                                            key={incident.public_id}
                                            className="py-3 first:pt-0 last:pb-0"
                                        >
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="status-badge status-warning">
                                                    {incident.status_label}
                                                </span>
                                                <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                    {incident.type_label}
                                                </p>
                                            </div>
                                            <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                                {incident.description}
                                            </p>
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {incident.appointment.date} ·{' '}
                                                {incident.appointment.time} ·{' '}
                                                {incident.appointment.customer ??
                                                    'Cliente no registrado'}
                                            </p>
                                            <Link
                                                href={incident.appointment.href}
                                                className="btn-tertiary mt-2 px-2 py-1 text-xs"
                                                preserveScroll
                                            >
                                                Ver cita
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Card>

                        <Card title="Accesos operativos">
                            <ul className="grid grid-cols-1 gap-3">
                                {context_links.map((link) => (
                                    <li
                                        key={link.key}
                                        className="rounded-lg border border-gray-100 px-4 py-3 dark:border-gray-800"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                                {link.label}
                                            </p>
                                            <Link
                                                href={link.href}
                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                preserveScroll
                                            >
                                                Abrir
                                            </Link>
                                        </div>
                                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {link.description}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    </div>

                    <Card
                        title="Últimas transiciones de estado"
                        className="mb-6"
                        actions={
                            <span className="text-xs text-gray-500 dark:text-gray-400">
                                {timeline.length} registros recientes
                            </span>
                        }
                    >
                        {timeline.length === 0 ? (
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                No hay transiciones de estado registradas para la selección actual.
                            </p>
                        ) : (
                            <ol className="divide-y divide-gray-100 dark:divide-gray-800">
                                {timeline.slice(0, 8).map((entry) => (
                                    <li
                                        key={entry.key}
                                        className="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                {entry.label}
                                            </p>
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {entry.date} {entry.time} · {entry.timezone}
                                                {entry.barber ? ` · ${entry.barber}` : ''}
                                            </p>
                                        </div>
                                        <Link
                                            href={entry.appointment.href}
                                            className="btn-tertiary shrink-0 px-2 py-1 text-xs"
                                            preserveScroll
                                        >
                                            Ver cita
                                        </Link>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </Card>

                    <Card
                        title="Citas de la jornada"
                        actions={
                            <span className="text-xs text-gray-500 dark:text-gray-400">
                                {items.total} citas ·{' '}
                                {scope === 'own_barber' ? 'tu agenda' : branchLabel}
                            </span>
                        }
                    >
                        {items.data.length === 0 ? (
                            <EmptyState
                                title="Sin citas para la selección actual"
                                description="Ajusta la fecha, el estado, el horario o los filtros de sucursal y barbero para revisar otra parte de la jornada."
                            />
                        ) : (
                            <>
                                <ul className="space-y-4">
                                    {items.data.map((item) => (
                                        <AppointmentLifecycleCard
                                            key={item.public_id}
                                            item={item}
                                        />
                                    ))}
                                </ul>
                                <Pagination
                                    current_page={items.current_page}
                                    last_page={items.last_page}
                                    from={items.from}
                                    to={items.to}
                                    total={items.total}
                                    urlFor={(page) => `${base}?${queryFor(page)}`}
                                />
                            </>
                        )}
                    </Card>
                </>
            )}
        </AppLayout>
    );
}
