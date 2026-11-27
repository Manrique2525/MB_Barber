import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import StatCard from '@/components/app/StatCard';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { DashboardCard, DashboardProps, SharedProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

type Status = DashboardCard['status'];

function statusLabel(status: Status): string {
    if (status === 'ready') return 'Disponible';
    if (status === 'pending_module') return 'Pendiente';
    return 'Sin datos';
}

function statusTone(status: Status) {
    if (status === 'ready') return 'success' as const;
    if (status === 'pending_module') return 'warning' as const;
    return 'neutral' as const;
}

function valueOrDash(card: DashboardCard): string {
    return card.status === 'ready' && card.value !== null ? String(card.value) : '—';
}

function MetricIcon({ name }: { name: 'branches' | 'members' | 'customers' | 'barbers' }) {
    const paths: Record<typeof name, string> = {
        branches:
            'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M2 21h20M8 7h4M8 11h4M8 15h4M16 9h2a2 2 0 0 1 2 2v10',
        members:
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
        customers: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        barbers:
            'M14.5 9.5 4 20m2-2 2 2m-1-5 2 2M10 4l10 10a2.12 2.12 0 0 1-3 3L7 7a2.12 2.12 0 0 1 3-3ZM6 3l3 3M3 6l3 3',
    };

    return (
        <svg
            viewBox="0 0 24 24"
            className="size-5"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d={paths[name]} />
        </svg>
    );
}

export default function Dashboard({
    cards,
    highlights,
    recent_activity,
    recent_activity_status,
    can_view_audit,
}: DashboardProps) {
    const { tenant, role } = usePage<SharedProps>().props;
    const cardByKey = (key: string) => cards.find((card) => card.key === key);
    const compactCards = ['customers', 'active_barbers', 'services']
        .map((key) => cardByKey(key))
        .filter((card): card is DashboardCard => Boolean(card));
    const quickLinks = cards.filter((card) => card.action).slice(0, 4);
    const readyCount = cards.filter((card) => card.status === 'ready').length;
    const readiness = cards.length === 0 ? 0 : Math.round((readyCount / cards.length) * 100);
    const metricRows = [
        { label: 'Sucursales', value: highlights.branches, status: 'ready' as const },
        { label: 'Miembros activos', value: highlights.active_members, status: 'ready' as const },
        ...compactCards.map((card) => ({
            label: card.label,
            value: card.value,
            status: card.status,
        })),
    ];

    return (
        <AppLayout>
            <Head title="Resumen" />

            <PageHeader
                eyebrow="Dashboard"
                title="Resumen"
                description={`Estado operativo de ${tenant?.name ?? 'tu espacio'}. Solo se muestran datos disponibles; los módulos pendientes se identifican por su estado.`}
                actions={
                    can_view_audit ? (
                        <ButtonLink href={`/app/${tenant?.slug ?? ''}/audit`}>
                            Ver auditoría
                        </ButtonLink>
                    ) : undefined
                }
            />

            <div className="grid grid-cols-12 gap-4 md:gap-6">
                <div className="col-span-12 grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                        <StatCard
                            label="Sucursales"
                            value={highlights.branches}
                            meta="Registradas en el espacio"
                            tone="primary"
                            icon={<MetricIcon name="branches" />}
                        />
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                        <StatCard
                            label="Miembros activos"
                            value={highlights.active_members}
                            meta="Con acceso vigente"
                            tone="primary"
                            icon={<MetricIcon name="members" />}
                        />
                    </div>
                    {compactCards.slice(0, 2).map((card, index) => (
                        <div key={card.key} className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label={card.label}
                                value={valueOrDash(card)}
                                meta={
                                    card.status === 'ready'
                                        ? card.description
                                        : statusLabel(card.status)
                                }
                                tone={card.status === 'ready' ? 'success' : 'neutral'}
                                icon={<MetricIcon name={index === 0 ? 'customers' : 'barbers'} />}
                            />
                        </div>
                    ))}
                </div>

                <section className="col-span-12 xl:col-span-8" aria-label="Actividad y espacio">
                    <div className="flex flex-col gap-6">
                        <Card
                            title="Actividad reciente"
                            bodyClassName="p-0"
                            actions={
                                can_view_audit ? (
                                    <Link
                                        href={`/app/${tenant?.slug ?? ''}/audit`}
                                        className="view-report"
                                    >
                                        Ver reporte
                                    </Link>
                                ) : undefined
                            }
                        >
                            {!can_view_audit ? (
                                <div className="p-5 sm:p-6">
                                    <EmptyState
                                        title="Actividad restringida"
                                        description="La consulta de auditoría está disponible solo para perfiles con permiso de auditoría en este espacio."
                                    />
                                </div>
                            ) : recent_activity_status === 'unavailable' ? (
                                <div className="p-5 sm:p-6">
                                    <EmptyState
                                        title="Actividad no disponible"
                                        description="La consulta de auditoría no está disponible hasta aplicar la migración correspondiente en el entorno autorizado."
                                    />
                                </div>
                            ) : recent_activity_status === 'empty' ||
                              recent_activity.length === 0 ? (
                                <div className="p-5 sm:p-6">
                                    <EmptyState
                                        title="Sin actividad reciente"
                                        description="Cuando se registren acciones administrativas o de acceso en este espacio, aparecerán aquí con su resultado."
                                    />
                                </div>
                            ) : (
                                <div className="table-wrap">
                                    <table className="w-full min-w-[640px]">
                                        <caption className="sr-only">Actividad reciente</caption>
                                        <thead className="table-head">
                                            <tr>
                                                <th scope="col" className="px-5 py-4">
                                                    Actividad
                                                </th>
                                                <th scope="col" className="px-5 py-4">
                                                    Módulo
                                                </th>
                                                <th scope="col" className="px-5 py-4">
                                                    Resultado
                                                </th>
                                                <th className="px-5 py-4 text-right">Fecha</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {recent_activity.map((item, index) => (
                                                <tr
                                                    className="table-row"
                                                    key={`${item.action}-${item.created_at ?? 'na'}-${index}`}
                                                >
                                                    <td className="table-cell font-medium text-gray-800 dark:text-gray-200">
                                                        {item.summary}
                                                    </td>
                                                    <td className="table-cell">{item.module}</td>
                                                    <td className="table-cell">
                                                        <StatusBadge
                                                            tone={
                                                                item.result === 'success'
                                                                    ? 'success'
                                                                    : item.result === 'failure'
                                                                      ? 'danger'
                                                                      : 'neutral'
                                                            }
                                                        >
                                                            {item.result}
                                                        </StatusBadge>
                                                    </td>
                                                    <td className="table-cell text-right tabular-nums">
                                                        {item.created_at ?? '—'}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>

                        <Card title="Indicadores del espacio" bodyClassName="p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[560px]">
                                    <caption className="sr-only">Indicadores del espacio</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Indicador
                                            </th>
                                            <th className="px-5 py-4 text-right">Valor</th>
                                            <th className="px-5 py-4 text-right">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {metricRows.map((row) => (
                                            <tr className="table-row" key={row.label}>
                                                <td className="table-cell font-medium text-gray-800 dark:text-gray-200">
                                                    {row.label}
                                                </td>
                                                <td className="table-cell text-right tabular-nums">
                                                    {row.value ?? '—'}
                                                </td>
                                                <td className="table-cell text-right">
                                                    <StatusBadge tone={statusTone(row.status)}>
                                                        {statusLabel(row.status)}
                                                    </StatusBadge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </Card>
                    </div>
                </section>

                <section className="col-span-12 xl:col-span-4" aria-label="Contexto del espacio">
                    <div className="flex flex-col gap-6">
                        <Card title="Espacio activo">
                            <div className="flex items-center gap-3">
                                <span className="tail-metric-icon size-12">
                                    {tenant?.name?.charAt(0)?.toUpperCase() ?? 'M'}
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate text-base font-medium text-gray-800 dark:text-white/90">
                                        {tenant?.name ?? 'MB Barber'}
                                    </p>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">
                                        {role?.name ?? 'Sin rol'}
                                    </p>
                                </div>
                            </div>
                            <dl className="mt-6 grid grid-cols-2 gap-x-4 gap-y-5 text-sm">
                                <div>
                                    <dt className="text-gray-500 dark:text-gray-400">Divisa</dt>
                                    <dd className="mt-1 font-medium text-gray-800 dark:text-gray-200">
                                        {tenant?.currency_code ?? '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-gray-500 dark:text-gray-400">
                                        Identificador
                                    </dt>
                                    <dd className="mt-1 font-medium text-gray-800 dark:text-gray-200">
                                        /{tenant?.slug ?? '—'}
                                    </dd>
                                </div>
                            </dl>
                        </Card>

                        <Card title="Estado de módulos">
                            <div className="mb-5">
                                <div className="mb-2 flex items-center justify-between text-sm">
                                    <span className="text-gray-500 dark:text-gray-400">
                                        Disponibilidad real
                                    </span>
                                    <span className="font-medium text-gray-800 dark:text-gray-200">
                                        {readiness}%
                                    </span>
                                </div>
                                <div
                                    className="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"
                                    role="progressbar"
                                    aria-valuenow={readiness}
                                    aria-valuemin={0}
                                    aria-valuemax={100}
                                    aria-label="Disponibilidad de módulos"
                                >
                                    <div
                                        className="h-full rounded-[inherit] bg-brand-500 transition-all duration-300"
                                        style={{ width: `${readiness}%` }}
                                    />
                                </div>
                            </div>
                            <ul className="divide-y divide-gray-100 dark:divide-gray-800">
                                {cards.map((card) => (
                                    <li
                                        key={card.key}
                                        className="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-gray-800 dark:text-gray-200">
                                                {card.label}
                                            </p>
                                            {card.status === 'ready' ? (
                                                <p className="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                                    {card.description}
                                                </p>
                                            ) : (
                                                <div className="mt-0.5">
                                                    <p className="truncate text-xs font-medium text-gray-600 dark:text-gray-300">
                                                        {card.empty_title}
                                                    </p>
                                                    <p className="mt-0.5 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                                        {card.empty_description}
                                                    </p>
                                                </div>
                                            )}
                                        </div>
                                        <StatusBadge tone={statusTone(card.status)}>
                                            {statusLabel(card.status)}
                                        </StatusBadge>
                                    </li>
                                ))}
                            </ul>
                        </Card>

                        <Card title="Accesos rápidos" bodyClassName="p-0">
                            {quickLinks.length === 0 ? (
                                <div className="p-5 sm:p-6">
                                    <EmptyState
                                        compact
                                        title="Sin accesos disponibles"
                                        description="Las acciones aparecerán cuando existan permisos y datos para este espacio."
                                    />
                                </div>
                            ) : (
                                <ul className="divide-y divide-gray-100 dark:divide-gray-800">
                                    {quickLinks.map((card) => (
                                        <li key={card.key}>
                                            <Link
                                                href={card.action?.href ?? '#'}
                                                className="flex items-center gap-3 px-5 py-4 transition hover:bg-gray-50 dark:hover:bg-white/5"
                                            >
                                                <span
                                                    className="blog-comments__avatar"
                                                    aria-hidden="true"
                                                >
                                                    <svg
                                                        viewBox="0 0 24 24"
                                                        className="size-4"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        strokeWidth="2"
                                                        strokeLinecap="round"
                                                        strokeLinejoin="round"
                                                    >
                                                        <path d="m9 6 6 6-6 6" />
                                                    </svg>
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-sm font-medium text-gray-800 dark:text-gray-200">
                                                        {card.label}
                                                    </span>
                                                    <span className="block truncate text-xs text-gray-500 dark:text-gray-400">
                                                        {card.action?.label}
                                                    </span>
                                                </span>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Card>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
