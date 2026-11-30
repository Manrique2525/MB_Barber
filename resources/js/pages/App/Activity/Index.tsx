import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import Pagination from '@/components/app/Pagination';
import StatCard from '@/components/app/StatCard';
import AppLayout from '@/layouts/AppLayout';
import type {
    OperationalActivityFilters,
    OperationalActivityItem,
    OperationalActivityPageProps,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const sectionOrder = ['attention', 'upcoming', 'completed', 'cancelled', 'no_show'];

const priorityClass: Record<OperationalActivityItem['priority'], string> = {
    high: 'status-badge status-danger',
    medium: 'status-badge status-info',
    low: 'status-badge status-neutral',
};

const formatNumber = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function OperationalActivityIndex({ activity }: OperationalActivityPageProps) {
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
    } = activity;
    const { tenant, flash, errors } = usePage<SharedProps & { errors?: Record<string, string> }>()
        .props;
    const base = `/app/${tenant?.slug ?? ''}/actividad`;
    const [current, setCurrent] = useState<OperationalActivityFilters>(filters);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setCurrent(filters);
    }, [
        filters.date,
        filters.branch,
        filters.barber,
        filters.section,
        filters.per_page,
        filters.page,
        filters.appointment,
    ]);

    const queryFor = (page = current.page) => {
        const params = new URLSearchParams({
            date: current.date,
            branch: current.branch,
            barber: current.barber,
            section: current.section,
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

    const change = <K extends keyof OperationalActivityFilters>(
        key: K,
        value: OperationalActivityFilters[K],
    ) => {
        setCurrent((previous) => ({
            ...previous,
            [key]: value,
            page: 1,
            appointment: '',
        }));
    };

    const errorMessage = flash.error ?? Object.values(errors ?? {})[0] ?? null;
    const visibleGroups = sectionOrder.filter(
        (section) => current.section === 'all' || current.section === section,
    );
    const countFor = (section: string) =>
        summary.find((entry) => entry.key === section)?.count ?? 0;

    return (
        <AppLayout>
            <Head title="Centro de actividad operativa" />

            <PageHeader
                eyebrow="Operación · Jornada"
                title="Centro de actividad"
                description="Actividades reales derivadas de citas y sus estados registrados. Sin eventos simulados ni acciones automáticas."
                actions={
                    <span className="text-sm text-gray-500 tabular-nums dark:text-gray-400">
                        Actualizado {generated_at.date} {generated_at.time} · {timezone}
                    </span>
                }
            />

            <Card
                title="Filtros de la jornada"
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
                    className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5"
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
                        <span className="hint-text mt-1 block">
                            {date} · {timezone}
                        </span>
                    </label>

                    <label className="block">
                        <span className="label">Tipo de actividad</span>
                        <select
                            className="input mt-1.5"
                            value={current.section}
                            onChange={(event) => change('section', event.target.value)}
                        >
                            {options.sections.map((option) => (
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

                    <div className="flex items-end sm:col-span-2 xl:col-span-5">
                        <button type="submit" className="btn-primary" disabled={loading}>
                            {loading ? 'Actualizando…' : 'Aplicar filtros'}
                        </button>
                    </div>
                </form>
            </Card>

            {!available ? (
                <Card title="Centro no disponible" bodyClassName="p-5 sm:p-6">
                    <EmptyState title="Sin acceso a la actividad" description={notice} />
                </Card>
            ) : (
                <>
                    <p className="mb-4 text-sm text-gray-500 dark:text-gray-400">{notice}</p>

                    <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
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

                    {unavailable.length > 0 && (
                        <Card
                            title="Fuera de este centro"
                            bodyClassName="p-5 sm:p-6"
                            className="mb-6"
                        >
                            <ul className="grid grid-cols-1 gap-3 md:grid-cols-3">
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
                        <Card title="Actividad del día" bodyClassName="p-5 sm:p-6">
                            <EmptyState
                                title="No hay actividades para estos filtros"
                                description="Ajusta la fecha, la sucursal, el barbero o el tipo de actividad para consultar otros registros reales."
                            />
                        </Card>
                    ) : (
                        <>
                            {visibleGroups.map((section) => {
                                const rows = items.data.filter((item) => item.section === section);

                                if (rows.length === 0) {
                                    return null;
                                }

                                return (
                                    <Card
                                        key={section}
                                        title={`${section === 'attention' ? 'Requiere atención' : section === 'upcoming' ? 'Próximas' : section === 'completed' ? 'Completadas' : section === 'cancelled' ? 'Canceladas' : 'No asistió'} · ${countFor(section)}`}
                                        bodyClassName="p-0"
                                        className="mb-6"
                                    >
                                        <div className="table-wrap">
                                            <table className="w-full min-w-[760px]">
                                                <caption className="sr-only">
                                                    Actividades reales del día por tipo
                                                </caption>
                                                <thead className="table-head">
                                                    <tr>
                                                        <th
                                                            scope="col"
                                                            className="px-5 py-4 text-left"
                                                        >
                                                            Prioridad
                                                        </th>
                                                        <th
                                                            scope="col"
                                                            className="px-5 py-4 text-left"
                                                        >
                                                            Cita
                                                        </th>
                                                        <th
                                                            scope="col"
                                                            className="px-5 py-4 text-left"
                                                        >
                                                            Cliente y servicios
                                                        </th>
                                                        <th
                                                            scope="col"
                                                            className="px-5 py-4 text-left"
                                                        >
                                                            Acciones
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {rows.map((item) => (
                                                        <tr
                                                            key={item.public_id}
                                                            className="table-row align-top"
                                                        >
                                                            <td className="table-cell">
                                                                <span
                                                                    className={
                                                                        priorityClass[item.priority]
                                                                    }
                                                                >
                                                                    {item.priority_label}
                                                                </span>
                                                                <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                                    {item.reason}
                                                                </p>
                                                            </td>
                                                            <td className="table-cell">
                                                                <p className="font-medium text-gray-900 dark:text-white">
                                                                    {item.date} {item.time}–
                                                                    {item.end_time}
                                                                </p>
                                                                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                                    {item.section_label} ·{' '}
                                                                    {item.status_label} ·{' '}
                                                                    {item.timezone}
                                                                </p>
                                                                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                                    {item.branch?.name ??
                                                                        'Sin sucursal'}{' '}
                                                                    ·{' '}
                                                                    {item.barber?.name ??
                                                                        'Sin barbero'}
                                                                </p>
                                                                {item.event.date !== null && (
                                                                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                                        {item.event.label}:{' '}
                                                                        {item.event.date}{' '}
                                                                        {item.event.time}
                                                                    </p>
                                                                )}
                                                            </td>
                                                            <td className="table-cell">
                                                                <p className="text-sm text-gray-800 dark:text-gray-100">
                                                                    {item.customer?.display_name ??
                                                                        'Sin cliente'}
                                                                </p>
                                                                {item.customer?.is_active ===
                                                                    false && (
                                                                    <p className="mt-1 text-xs text-amber-600 dark:text-amber-400">
                                                                        Cliente inactivo
                                                                    </p>
                                                                )}
                                                                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                                    {(item.pending_services.length >
                                                                    0
                                                                        ? item.pending_services
                                                                        : item.services.map(
                                                                              (service) =>
                                                                                  service.name,
                                                                          )
                                                                    ).join(', ') ||
                                                                        'Sin servicios registrados'}
                                                                </p>
                                                            </td>
                                                            <td className="table-cell">
                                                                <div className="flex flex-col gap-2">
                                                                    {item.actions.map((action) =>
                                                                        action.enabled &&
                                                                        action.href ? (
                                                                            <Link
                                                                                key={action.key}
                                                                                href={action.href}
                                                                                className="btn-tertiary justify-start px-2 py-1 text-xs"
                                                                                preserveScroll
                                                                            >
                                                                                {action.label}
                                                                            </Link>
                                                                        ) : (
                                                                            <span
                                                                                key={action.key}
                                                                                className="text-xs text-gray-400 dark:text-gray-500"
                                                                                aria-disabled="true"
                                                                                title={
                                                                                    action.reason ??
                                                                                    'Acción no disponible'
                                                                                }
                                                                            >
                                                                                {action.label}:{' '}
                                                                                {action.reason}
                                                                            </span>
                                                                        ),
                                                                    )}
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </Card>
                                );
                            })}

                            <Card bodyClassName="p-5 sm:p-6">
                                <Pagination
                                    current_page={items.current_page}
                                    last_page={items.last_page}
                                    from={items.from}
                                    to={items.to}
                                    total={items.total}
                                    urlFor={(page) => `${base}?${queryFor(page)}`}
                                />
                            </Card>
                        </>
                    )}
                </>
            )}
        </AppLayout>
    );
}
