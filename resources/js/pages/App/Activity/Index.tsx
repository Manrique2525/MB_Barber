import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import Pagination from '@/components/app/Pagination';
import StatCard from '@/components/app/StatCard';
import AppLayout from '@/layouts/AppLayout';
import type {
    OperationalActivityFilters,
    OperationalActivityIncident,
    OperationalActivityItem,
    OperationalActivityLiveAlert,
    OperationalActivityPageProps,
    OperationalActivityWorkloadRow,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useCallback, useEffect, useState } from 'react';

const sectionOrder = ['attention', 'upcoming', 'completed', 'cancelled', 'no_show'];

const priorityClass: Record<OperationalActivityItem['priority'], string> = {
    high: 'status-badge status-danger',
    medium: 'status-badge status-info',
    low: 'status-badge status-neutral',
};

const alertToneClass: Record<OperationalActivityLiveAlert['tone'], string> = {
    danger: 'border-red-200 bg-red-50 text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200',
    warning:
        'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200',
    info: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-200',
    success:
        'border-green-200 bg-green-50 text-green-800 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200',
};

const incidentStatusClass: Record<OperationalActivityIncident['status'], string> = {
    open: 'status-badge status-warning',
    resolved: 'status-badge status-success',
};

const formatNumber = (value: number) => new Intl.NumberFormat('es-ES').format(value);

function IncidentList({
    id,
    title,
    empty,
    incidents,
    resolvingId,
    resolutionNote,
    resolutionSubmitting,
    onStartResolve,
    onCancelResolve,
    onResolutionNote,
    onResolve,
}: {
    id: string;
    title: string;
    empty: string;
    incidents: OperationalActivityIncident[];
    resolvingId: string | null;
    resolutionNote: string;
    resolutionSubmitting: boolean;
    onStartResolve: (incident: OperationalActivityIncident) => void;
    onCancelResolve: () => void;
    onResolutionNote: (value: string) => void;
    onResolve: (event: FormEvent<HTMLFormElement>, incident: OperationalActivityIncident) => void;
}) {
    return (
        <section aria-labelledby={id} className="min-w-0">
            <h3 id={id} className="text-sm font-semibold text-gray-900 dark:text-white">
                {title}
            </h3>
            {incidents.length === 0 ? (
                <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">{empty}</p>
            ) : (
                <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
                    {incidents.map((incident) => {
                        const resolving = resolvingId === incident.public_id;

                        return (
                            <li key={incident.public_id} className="py-3 first:pt-0 last:pb-0">
                                <div className="flex flex-col gap-3 xl:flex-row xl:items-start xl:justify-between">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className={incidentStatusClass[incident.status]}>
                                                {incident.status_label}
                                            </span>
                                            <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                {incident.type_label}
                                            </p>
                                        </div>
                                        <p className="mt-1 text-sm text-gray-800 dark:text-gray-100">
                                            {incident.description}
                                        </p>
                                        <p className="mt-1 text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                            Cita {incident.appointment.date}{' '}
                                            {incident.appointment.time}–
                                            {incident.appointment.end_time} ·{' '}
                                            {incident.appointment.branch?.name ?? 'Sin sucursal'} ·{' '}
                                            {incident.appointment.barber ?? 'Sin barbero'} ·{' '}
                                            {incident.appointment.customer ?? 'Sin cliente'}
                                        </p>
                                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            Registrada por{' '}
                                            {incident.reported_by ?? 'usuario no disponible'} ·{' '}
                                            {incident.reported_at.date} {incident.reported_at.time}{' '}
                                            · {incident.reported_at.timezone}
                                        </p>
                                        {incident.resolved_at && (
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                Resuelta por{' '}
                                                {incident.resolved_by ?? 'usuario no disponible'} ·{' '}
                                                {incident.resolved_at.date}{' '}
                                                {incident.resolved_at.time}
                                                {incident.resolution_note
                                                    ? ` · Nota: ${incident.resolution_note}`
                                                    : ''}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex shrink-0 flex-col items-start gap-2">
                                        <Link
                                            href={incident.appointment.href}
                                            className="btn-tertiary justify-start px-2 py-1 text-xs"
                                            preserveScroll
                                        >
                                            Ver cita
                                        </Link>
                                        {incident.can_resolve && !resolving && (
                                            <button
                                                type="button"
                                                className="btn-tertiary justify-start px-2 py-1 text-xs"
                                                onClick={() => onStartResolve(incident)}
                                            >
                                                Resolver
                                            </button>
                                        )}
                                        {resolving && (
                                            <form
                                                className="w-full min-w-64 space-y-2"
                                                onSubmit={(event) => onResolve(event, incident)}
                                            >
                                                <label className="block">
                                                    <span className="label text-xs">
                                                        Nota de resolución (opcional)
                                                    </span>
                                                    <textarea
                                                        className="input mt-1 min-h-20 w-full text-xs"
                                                        maxLength={2000}
                                                        value={resolutionNote}
                                                        onChange={(event) =>
                                                            onResolutionNote(event.target.value)
                                                        }
                                                        placeholder="Detalle breve del cierre"
                                                    />
                                                </label>
                                                <div className="flex flex-wrap gap-2">
                                                    <button
                                                        type="submit"
                                                        className="btn-primary px-2 py-1 text-xs"
                                                        disabled={resolutionSubmitting}
                                                    >
                                                        {resolutionSubmitting
                                                            ? 'Guardando…'
                                                            : 'Confirmar'}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="btn-tertiary px-2 py-1 text-xs"
                                                        onClick={onCancelResolve}
                                                        disabled={resolutionSubmitting}
                                                    >
                                                        Cancelar
                                                    </button>
                                                </div>
                                            </form>
                                        )}
                                    </div>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}

function WorkloadList({
    id,
    title,
    empty,
    rows,
}: {
    id: string;
    title: string;
    empty: string;
    rows: OperationalActivityWorkloadRow[];
}) {
    return (
        <section aria-labelledby={id} className="min-w-0">
            <h3 id={id} className="text-sm font-semibold text-gray-900 dark:text-white">
                {title}
            </h3>
            {rows.length === 0 ? (
                <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">{empty}</p>
            ) : (
                <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
                    {rows.map((row) => (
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
                                    {formatNumber(row.booked_minutes)} min reservados
                                </p>
                                {row.attention_count > 0 && (
                                    <p className="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">
                                        {formatNumber(row.attention_count)}{' '}
                                        {row.attention_count === 1 ? 'requiere' : 'requieren'}{' '}
                                        atención
                                    </p>
                                )}
                            </div>
                            {row.href && (
                                <Link
                                    href={row.href}
                                    className="btn-tertiary shrink-0 px-2 py-1 text-xs"
                                    preserveScroll
                                    aria-label={`Ver actividad de ${row.name || 'sin asignar'}`}
                                >
                                    Ver actividad
                                </Link>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

export default function OperationalActivityIndex({ activity }: OperationalActivityPageProps) {
    const {
        available,
        generated_at,
        date,
        timezone,
        scope,
        filters,
        options,
        live,
        summary,
        workload,
        incidents,
        timeline,
        items,
        unavailable,
        notice,
    } = activity;
    const { tenant, flash, errors } = usePage<SharedProps & { errors?: Record<string, string> }>()
        .props;
    const base = `/app/${tenant?.slug ?? ''}/actividad`;
    const [current, setCurrent] = useState<OperationalActivityFilters>(filters);
    const [loading, setLoading] = useState(false);
    const [autoRefresh, setAutoRefresh] = useState(true);
    const [incidentTarget, setIncidentTarget] = useState<OperationalActivityItem | null>(null);
    const [incidentType, setIncidentType] = useState(incidents.types[0]?.value ?? '');
    const [incidentDescription, setIncidentDescription] = useState('');
    const [incidentSubmitting, setIncidentSubmitting] = useState(false);
    const [resolvingIncident, setResolvingIncident] = useState<string | null>(null);
    const [resolutionNote, setResolutionNote] = useState('');
    const [resolutionSubmitting, setResolutionSubmitting] = useState(false);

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

    const appliedQuery = (() => {
        const params = new URLSearchParams({
            date: filters.date,
            branch: filters.branch,
            barber: filters.barber,
            section: filters.section,
            per_page: String(filters.per_page),
            page: String(filters.page),
        });

        if (filters.appointment !== '') {
            params.set('appointment', filters.appointment);
        }

        return params.toString();
    })();

    const requestOptions = {
        preserveState: true,
        preserveScroll: true,
        onStart: () => setLoading(true),
        onFinish: () => setLoading(false),
    } as const;

    const reload = (page = current.page) => {
        router.get(`${base}?${queryFor(page)}`, {}, { ...requestOptions, only: ['activity'] });
    };

    const refresh = useCallback(() => {
        router.get(`${base}?${appliedQuery}`, {}, { ...requestOptions, only: ['activity'] });
    }, [appliedQuery, base]);

    useEffect(() => {
        if (!autoRefresh || loading) {
            return undefined;
        }

        const interval = window.setInterval(
            () => {
                if (document.visibilityState === 'visible') {
                    refresh();
                }
            },
            Math.max(10, live.refresh_interval_seconds) * 1000,
        );

        return () => window.clearInterval(interval);
    }, [autoRefresh, live.refresh_interval_seconds, loading, refresh]);

    const apply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setIncidentTarget(null);
        setResolvingIncident(null);
        reload(1);
    };

    const selectIncidentAppointment = (item: OperationalActivityItem) => {
        setIncidentTarget(item);
        setIncidentType(incidents.types[0]?.value ?? '');
        setIncidentDescription('');
        setResolvingIncident(null);

        window.requestAnimationFrame(() => {
            document
                .getElementById('incident-composer')
                ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    };

    const submitIncident = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (incidentTarget === null) {
            return;
        }

        router.post(
            `${base}/incidencias`,
            {
                appointment: incidentTarget.public_id,
                type: incidentType,
                description: incidentDescription,
            },
            {
                preserveScroll: true,
                onStart: () => setIncidentSubmitting(true),
                onFinish: () => setIncidentSubmitting(false),
                onSuccess: () => {
                    setIncidentTarget(null);
                    setIncidentDescription('');
                },
            },
        );
    };

    const startResolve = (incident: OperationalActivityIncident) => {
        setResolvingIncident(incident.public_id);
        setResolutionNote('');
    };

    const cancelResolve = () => {
        setResolvingIncident(null);
        setResolutionNote('');
    };

    const resolveIncident = (
        event: FormEvent<HTMLFormElement>,
        incident: OperationalActivityIncident,
    ) => {
        event.preventDefault();

        router.patch(
            `${base}/incidencias/${encodeURIComponent(incident.public_id)}/resolver`,
            { resolution_note: resolutionNote },
            {
                preserveScroll: true,
                onStart: () => setResolutionSubmitting(true),
                onFinish: () => setResolutionSubmitting(false),
                onSuccess: () => {
                    setResolvingIncident(null);
                    setResolutionNote('');
                },
            },
        );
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
                    <Card
                        title="Pulso de la jornada"
                        bodyClassName="p-5 sm:p-6"
                        className="mb-6"
                        actions={
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-xs" role="status" aria-live="polite">
                                    {loading
                                        ? 'Actualizando…'
                                        : autoRefresh
                                          ? `Actualización automática cada ${live.refresh_interval_seconds}s`
                                          : 'Actualización manual'}
                                </span>
                                <button
                                    type="button"
                                    className="btn-tertiary px-3 py-1.5 text-xs"
                                    onClick={refresh}
                                    disabled={loading}
                                >
                                    Actualizar ahora
                                </button>
                                <button
                                    type="button"
                                    className="btn-tertiary px-3 py-1.5 text-xs"
                                    onClick={() => setAutoRefresh((value) => !value)}
                                    aria-pressed={autoRefresh}
                                >
                                    {autoRefresh ? 'Pausar automático' : 'Activar automático'}
                                </button>
                            </div>
                        }
                    >
                        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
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
                                    <p className="mt-2 text-2xl font-semibold text-gray-900 tabular-nums dark:text-white">
                                        {formatNumber(Number(value))}
                                    </p>
                                </div>
                            ))}
                        </div>

                        <div className="mt-4">
                            {live.alerts.length === 0 ? (
                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                    Sin alertas operativas en este momento. La vista se actualiza
                                    sin recargar toda la página.
                                </p>
                            ) : (
                                <ul className="grid grid-cols-1 gap-3 lg:grid-cols-2">
                                    {live.alerts.map((alert) => (
                                        <li
                                            key={alert.key}
                                            className={`rounded-lg border px-4 py-3 ${alertToneClass[alert.tone]}`}
                                        >
                                            <p className="text-sm font-semibold">{alert.label}</p>
                                            <p className="mt-1 text-xs opacity-80">
                                                {alert.description}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </Card>

                    <Card
                        title="Carga operativa del día"
                        bodyClassName="p-5 sm:p-6"
                        className="mb-6"
                        actions={
                            <span className="text-xs text-gray-500 dark:text-gray-400">
                                Citas visibles de la jornada
                            </span>
                        }
                    >
                        {workload.by_barber.length === 0 && workload.by_branch.length === 0 ? (
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                No hay carga operativa registrada para la selección actual.
                            </p>
                        ) : (
                            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-8">
                                <WorkloadList
                                    id="workload-barbers"
                                    title="Por barbero"
                                    empty="Sin carga asignada a barberos para la selección actual."
                                    rows={workload.by_barber}
                                />
                                <WorkloadList
                                    id="workload-branches"
                                    title="Por sucursal"
                                    empty="Sin carga registrada por sucursal para la selección actual."
                                    rows={workload.by_branch}
                                />
                            </div>
                        )}
                    </Card>

                    <Card
                        title="Incidencias operativas"
                        bodyClassName="p-5 sm:p-6"
                        className="mb-6"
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

                        {incidentTarget && (
                            <div
                                id="incident-composer"
                                className="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10"
                            >
                                <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                    Nueva incidencia para{' '}
                                    {incidentTarget.customer?.display_name ?? 'cita sin cliente'}
                                </p>
                                <p className="mt-1 text-xs text-gray-600 tabular-nums dark:text-gray-300">
                                    {incidentTarget.date} {incidentTarget.time}–
                                    {incidentTarget.end_time} ·{' '}
                                    {incidentTarget.branch?.name ?? 'Sin sucursal'} ·{' '}
                                    {incidentTarget.barber?.name ?? 'Sin barbero'}
                                </p>
                                <form
                                    className="mt-3 grid gap-3 lg:grid-cols-2"
                                    onSubmit={submitIncident}
                                >
                                    <label className="block">
                                        <span className="label">Tipo de incidencia</span>
                                        <select
                                            className="input mt-1.5"
                                            value={incidentType}
                                            onChange={(event) =>
                                                setIncidentType(event.target.value)
                                            }
                                        >
                                            {incidents.types.map((option) => (
                                                <option key={option.value} value={option.value}>
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                    <label className="block lg:col-span-2">
                                        <span className="label">Descripción</span>
                                        <textarea
                                            className="input mt-1.5 min-h-24 w-full"
                                            maxLength={2000}
                                            minLength={3}
                                            required
                                            value={incidentDescription}
                                            onChange={(event) =>
                                                setIncidentDescription(event.target.value)
                                            }
                                            placeholder="Describe la incidencia sin cambiar el estado de la cita."
                                        />
                                    </label>
                                    <div className="flex flex-wrap gap-2 lg:col-span-2">
                                        <button
                                            type="submit"
                                            className="btn-primary"
                                            disabled={incidentSubmitting}
                                        >
                                            {incidentSubmitting
                                                ? 'Guardando…'
                                                : 'Registrar incidencia'}
                                        </button>
                                        <button
                                            type="button"
                                            className="btn-tertiary"
                                            onClick={() => {
                                                setIncidentTarget(null);
                                                setIncidentDescription('');
                                            }}
                                            disabled={incidentSubmitting}
                                        >
                                            Cancelar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        )}

                        {incidents.can_create && incidentTarget === null && (
                            <p className="mt-4 text-xs text-gray-500 dark:text-gray-400">
                                Usa «Registrar incidencia» en una cita visible para abrir el
                                formulario.
                            </p>
                        )}

                        <div className="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-8">
                            <IncidentList
                                id="incidents-open"
                                title="Abiertas"
                                empty="No hay incidencias abiertas para la selección actual."
                                incidents={incidents.open}
                                resolvingId={resolvingIncident}
                                resolutionNote={resolutionNote}
                                resolutionSubmitting={resolutionSubmitting}
                                onStartResolve={startResolve}
                                onCancelResolve={cancelResolve}
                                onResolutionNote={setResolutionNote}
                                onResolve={resolveIncident}
                            />
                            <IncidentList
                                id="incidents-history"
                                title={`Historial reciente (últimos ${incidents.history_limit})`}
                                empty="No hay incidencias resueltas para la selección actual."
                                incidents={incidents.history}
                                resolvingId={resolvingIncident}
                                resolutionNote={resolutionNote}
                                resolutionSubmitting={resolutionSubmitting}
                                onStartResolve={startResolve}
                                onCancelResolve={cancelResolve}
                                onResolutionNote={setResolutionNote}
                                onResolve={resolveIncident}
                            />
                        </div>
                    </Card>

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

                    <Card
                        title="Últimos cambios de estado"
                        bodyClassName="p-5 sm:p-6"
                        className="mb-6"
                    >
                        {timeline.length === 0 ? (
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                No hay transiciones de estado registradas para la selección actual.
                            </p>
                        ) : (
                            <ol className="divide-y divide-gray-100 dark:divide-gray-800">
                                {timeline.map((entry) => (
                                    <li
                                        key={entry.key}
                                        className="flex flex-col gap-2 py-3 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                {entry.label}
                                            </p>
                                            <p className="mt-1 text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                                {entry.date} {entry.time} · {entry.timezone}
                                            </p>
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                {[entry.branch?.name, entry.barber, entry.customer]
                                                    .filter(Boolean)
                                                    .join(' · ') || 'Sin contexto adicional'}
                                            </p>
                                            {entry.reason && (
                                                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                    Motivo: {entry.reason}
                                                </p>
                                            )}
                                        </div>
                                        <Link
                                            href={entry.appointment.href}
                                            className="btn-tertiary shrink-0 justify-start px-2 py-1 text-xs"
                                            preserveScroll
                                        >
                                            Ver cita
                                        </Link>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </Card>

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
                                                                    {incidents.can_create && (
                                                                        <button
                                                                            type="button"
                                                                            className="btn-tertiary justify-start px-2 py-1 text-xs"
                                                                            onClick={() =>
                                                                                selectIncidentAppointment(
                                                                                    item,
                                                                                )
                                                                            }
                                                                        >
                                                                            Registrar incidencia
                                                                        </button>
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
