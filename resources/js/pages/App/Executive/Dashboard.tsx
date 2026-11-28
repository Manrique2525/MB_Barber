import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import ExecutiveFiltersForm from '@/components/app/ExecutiveFiltersForm';
import PageHeader from '@/components/app/PageHeader';
import StatCard from '@/components/app/StatCard';
import DistributionChart from '@/components/charts/DistributionChart';
import ExecutiveTrendChart from '@/components/charts/ExecutiveTrendChart';
import AppLayout from '@/layouts/AppLayout';
import type { ExecutiveDashboardProps, ExecutiveFilters, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const formatNumber = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function ExecutiveDashboard({
    available,
    filters,
    period,
    access,
    kpis,
    comparison,
    series,
    distributions,
    unavailable_metrics,
    options,
    notice,
}: ExecutiveDashboardProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = `/app/${tenant?.slug ?? ''}/ejecutivo`;
    const [current, setCurrent] = useState<ExecutiveFilters>(filters);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setCurrent(filters);
    }, [
        filters.date_from,
        filters.date_to,
        filters.branch,
        filters.barber,
        filters.service,
        filters.status,
        filters.per_page,
    ]);

    const queryFor = () => {
        const params = new URLSearchParams({
            date_from: current.date_from,
            date_to: current.date_to,
            branch: current.branch,
            barber: current.barber,
            service: current.service,
            status: current.status,
            per_page: String(current.per_page),
        });

        return params.toString();
    };

    const apply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            `${base}?${queryFor()}`,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    const change = <K extends keyof ExecutiveFilters>(key: K, value: ExecutiveFilters[K]) => {
        setCurrent((previous) => ({ ...previous, [key]: value }));
    };

    const hasSeries = series.points.some((point) => point.appointments > 0);

    return (
        <AppLayout>
            <Head title="Dashboard ejecutivo" />

            <PageHeader
                eyebrow="Operación · Ejecutivo"
                title="Dashboard ejecutivo"
                description="Actividad real del negocio derivada de citas, servicios y clientes. Sin ventas ni importes simulados."
                actions={
                    <Link href={`${base}/reportes?${queryFor()}`} className="btn-secondary">
                        Abrir reportes generales
                    </Link>
                }
            />

            <Card
                title="Filtros del periodo"
                bodyClassName="p-5 sm:p-6"
                className="mb-6"
                actions={
                    <span className="text-xs">{loading ? 'Procesando…' : 'Máximo 365 días'}</span>
                }
            >
                {flash.error && (
                    <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        {flash.error}
                    </div>
                )}
                <ExecutiveFiltersForm
                    filters={current}
                    branches={options.branches}
                    barbers={options.barbers}
                    services={options.services}
                    statuses={options.statuses}
                    perPage={options.per_page}
                    loading={loading}
                    onSubmit={apply}
                    onChange={change}
                />
            </Card>

            {!available ? (
                <Card title="Dashboard no disponible" bodyClassName="p-5 sm:p-6">
                    <EmptyState title="Sin datos operativos" description={notice} />
                </Card>
            ) : (
                <>
                    <p className="mb-4 text-sm text-gray-500 dark:text-gray-400">{notice}</p>

                    <div className="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard
                            label="Citas en periodo"
                            value={formatNumber(kpis.appointments)}
                            meta={`Anterior: ${formatNumber(comparison[0]?.previous ?? 0)}`}
                            tone="primary"
                        />
                        <StatCard
                            label="Citas completadas"
                            value={formatNumber(kpis.completed)}
                            meta={`${formatNumber(kpis.customers_with_completed)} clientes con visitas completadas`}
                            tone="success"
                        />
                        <StatCard
                            label="Citas canceladas"
                            value={formatNumber(kpis.cancelled)}
                            meta={`${formatNumber(kpis.no_shows)} no asistió`}
                            tone="warning"
                        />
                        <StatCard
                            label="Servicios reservados"
                            value={formatNumber(kpis.services_reserved)}
                            meta="Líneas de servicio en citas"
                            tone="primary"
                        />
                        <StatCard
                            label="Clientes nuevos"
                            value={formatNumber(kpis.new_customers)}
                            meta={`Zona horaria: ${period.timezone}`}
                        />
                        <StatCard
                            label="Clientes recurrentes"
                            value={formatNumber(kpis.recurring_customers)}
                            meta="Al menos dos citas completadas en el periodo"
                            tone="success"
                        />
                        <Card
                            title="Comparación"
                            bodyClassName="p-4"
                            className="sm:col-span-2 xl:col-span-2"
                        >
                            <div className="space-y-2 text-sm">
                                {comparison.map((row) => (
                                    <div
                                        key={row.label}
                                        className="flex items-baseline justify-between gap-3"
                                    >
                                        <span className="text-gray-600 dark:text-gray-300">
                                            {row.label}
                                        </span>
                                        <span className="text-gray-800 tabular-nums dark:text-gray-100">
                                            {formatNumber(row.current)} ·{' '}
                                            {row.delta >= 0 ? '+' : ''}
                                            {formatNumber(row.delta)}
                                        </span>
                                    </div>
                                ))}
                            </div>
                            <p className="mt-3 text-xs text-gray-500 dark:text-gray-400">
                                Periodo anterior: {period.previous.from} al {period.previous.to}
                            </p>
                        </Card>
                    </div>

                    <div className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                        <Card
                            title="Evolución de citas"
                            bodyClassName="p-5 sm:p-6"
                            actions={
                                <span className="text-xs">Granularidad: {period.granularity}</span>
                            }
                        >
                            {hasSeries ? (
                                <ExecutiveTrendChart points={series.points} />
                            ) : (
                                <EmptyState
                                    title="Sin citas en el periodo"
                                    description="Ajusta los filtros o consulta un rango con actividad registrada."
                                />
                            )}
                        </Card>
                        <Card title="Distribución por estado" bodyClassName="p-5 sm:p-6">
                            <DistributionChart rows={distributions.statuses} unit="citas" />
                        </Card>
                    </div>

                    <div className="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
                        <Card title="Barberos con más citas" bodyClassName="p-5 sm:p-6">
                            {distributions.barbers.length > 0 ? (
                                <DistributionChart rows={distributions.barbers} unit="citas" />
                            ) : (
                                <EmptyState
                                    title="Sin citas por barbero"
                                    description="No hay actividad en el periodo."
                                />
                            )}
                        </Card>
                        <Card title="Sucursales con más citas" bodyClassName="p-5 sm:p-6">
                            {distributions.branches.length > 0 ? (
                                <DistributionChart rows={distributions.branches} unit="citas" />
                            ) : (
                                <EmptyState
                                    title="Sin citas por sucursal"
                                    description="No hay actividad en el periodo."
                                />
                            )}
                        </Card>
                        <Card title="Servicios más reservados" bodyClassName="p-5 sm:p-6">
                            {distributions.services.length > 0 ? (
                                <DistributionChart rows={distributions.services} unit="reservas" />
                            ) : (
                                <EmptyState
                                    title="Sin servicios reservados"
                                    description="No hay servicios ligados a citas en el periodo."
                                />
                            )}
                        </Card>
                    </div>

                    <Card
                        title="Indicadores no disponibles"
                        bodyClassName="p-5 sm:p-6"
                        className="mb-6"
                    >
                        <div className="space-y-3">
                            {unavailable_metrics.map((metric) => (
                                <div
                                    key={metric.label}
                                    className="rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700"
                                >
                                    <p className="font-medium text-gray-800 dark:text-gray-100">
                                        {metric.label}
                                    </p>
                                    <p className="mt-1 text-gray-500 dark:text-gray-400">
                                        {metric.reason}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </Card>

                    <Card title="Alcance de acceso" bodyClassName="p-5 sm:p-6">
                        <p className="text-sm text-gray-600 dark:text-gray-300">
                            {access.restrictions_note}
                        </p>
                        <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            Alcance:{' '}
                            {access.scope === 'own_barber' ? 'agenda propia' : 'espacio completo'} ·
                            Sucursales:{' '}
                            {access.branch_restrictions === 'none_configured'
                                ? 'sin restricciones adicionales'
                                : access.branch_restrictions}
                        </p>
                    </Card>
                </>
            )}
        </AppLayout>
    );
}
