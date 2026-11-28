import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatCard from '@/components/app/StatCard';
import AppLayout from '@/layouts/AppLayout';
import type {
    LoyaltyAnalyticsExportFormat,
    LoyaltyAnalyticsExportReport,
    LoyaltyAnalyticsFilters,
    LoyaltyAnalyticsProps,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import DistributionChart from '@/components/charts/DistributionChart';
import PointsComparisonChart from '@/components/charts/PointsComparisonChart';
import TrendChart from '@/components/charts/TrendChart';

const formatPoints = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function LoyaltyAnalyticsIndex({
    available,
    filters,
    kpis,
    point_comparison,
    series,
    movement_types,
    programs,
    movements,
    options,
    notice,
}: LoyaltyAnalyticsProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = `/app/${tenant?.slug ?? ''}/loyalty/analytics`;
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);
    const [program, setProgram] = useState(filters.program);
    const [movement, setMovement] = useState<LoyaltyAnalyticsFilters['movement']>(filters.movement);
    const [status, setStatus] = useState<LoyaltyAnalyticsFilters['status']>(filters.status);
    const [perPage, setPerPage] = useState(String(filters.per_page));
    const [loading, setLoading] = useState(false);
    const [exportReport, setExportReport] = useState<LoyaltyAnalyticsExportReport>('summary');
    const [exportFormat, setExportFormat] = useState<LoyaltyAnalyticsExportFormat>('csv');
    const [exporting, setExporting] = useState(false);
    const [exportError, setExportError] = useState('');

    useEffect(() => {
        setDateFrom(filters.date_from);
        setDateTo(filters.date_to);
        setProgram(filters.program);
        setMovement(filters.movement);
        setStatus(filters.status);
        setPerPage(String(filters.per_page));
    }, [
        filters.date_from,
        filters.date_to,
        filters.program,
        filters.movement,
        filters.status,
        filters.per_page,
    ]);

    const queryFor = (page?: number) => {
        const params = new URLSearchParams({
            date_from: dateFrom,
            date_to: dateTo,
            program,
            movement,
            status,
            per_page: perPage,
        });

        if (page !== undefined) {
            params.set('page', String(page));
        }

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

    const selectableReports = options.export_reports.filter((option) =>
        option.formats.includes(exportFormat),
    );
    const selectedReport =
        selectableReports.find((option) => option.value === exportReport) ?? selectableReports[0];

    const download = async () => {
        if (exporting || !selectedReport) {
            return;
        }

        setExporting(true);
        setExportError('');

        const params = new URLSearchParams(queryFor());
        params.set('report', selectedReport.value);
        params.set('format', exportFormat);

        try {
            const response = await fetch(`${base}/export?${params.toString()}`, {
                credentials: 'same-origin',
            });

            if (!response.ok) {
                let message = 'No se pudo generar la exportación.';

                try {
                    const payload: unknown = await response.json();

                    if (
                        typeof payload === 'object' &&
                        payload !== null &&
                        'message' in payload &&
                        typeof payload.message === 'string'
                    ) {
                        message = payload.message;
                    }
                } catch {}

                setExportError(message);

                return;
            }

            const blob = await response.blob();
            const disposition = response.headers.get('Content-Disposition') ?? '';
            const filename =
                disposition.match(/filename="([^"]+)"/)?.[1] ?? `reporte.${exportFormat}`;
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');

            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(url);
        } catch {
            setExportError('No se pudo generar la exportación.');
        } finally {
            setExporting(false);
        }
    };

    const pageUrl = (page: number) => `${base}?${queryFor(page)}`;
    const hasSeries = series.points.some(
        (point) => point.movements > 0 || point.earned_points > 0 || point.expired_points > 0,
    );
    const movementRows = movement_types
        .filter((type) => type.movements > 0)
        .map((type) => ({
            label: type.label,
            value: type.credited_points + type.debited_points,
            detail: `${formatPoints(type.movements)} movimientos · saldo neto ${formatPoints(type.net_points)} pts`,
            tone:
                type.debited_points > type.credited_points
                    ? ('warning' as const)
                    : ('primary' as const),
        }));
    const programRows = programs.map((item) => ({
        label: item.name,
        value: item.accounts,
        detail: `${formatPoints(item.accounts_with_activity)} con actividad · ${formatPoints(item.available_points)} pts disponibles`,
        tone: item.active ? ('success' as const) : ('neutral' as const),
    }));

    return (
        <AppLayout>
            <Head title="Analítica de lealtad" />

            <PageHeader
                eyebrow="Operación · Lealtad"
                title="Analítica de lealtad"
                description="Indicadores contables reales del programa, aislados por espacio y derivados del ledger y de los lotes registrados."
                actions={
                    <Link
                        href={`${base.replace('/analytics', '')}/operations`}
                        className="btn-secondary"
                    >
                        Ver cuentas
                    </Link>
                }
            />

            <Card
                title="Filtros del reporte"
                bodyClassName="p-5 sm:p-6"
                className="mb-6"
                actions={
                    <span className="text-xs">
                        {loading ? 'Procesando…' : 'Rango máximo: 365 días'}
                    </span>
                }
            >
                {flash.error && (
                    <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        {flash.error}
                    </div>
                )}
                <form
                    onSubmit={apply}
                    className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-6"
                >
                    <label className="flex flex-col gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Fecha inicial</span>
                        <input
                            type="date"
                            value={dateFrom}
                            onChange={(event) => setDateFrom(event.target.value)}
                            className="input"
                        />
                    </label>
                    <label className="flex flex-col gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Fecha final</span>
                        <input
                            type="date"
                            value={dateTo}
                            onChange={(event) => setDateTo(event.target.value)}
                            className="input"
                        />
                    </label>
                    <label className="flex flex-col gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Programa</span>
                        <select
                            value={program}
                            onChange={(event) => setProgram(event.target.value)}
                            className="input"
                        >
                            {options.programs.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="flex flex-col gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Tipo de movimiento</span>
                        <select
                            value={movement}
                            onChange={(event) =>
                                setMovement(
                                    event.target.value as LoyaltyAnalyticsFilters['movement'],
                                )
                            }
                            className="input"
                        >
                            {options.movements.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="flex flex-col gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Estado de cuenta</span>
                        <select
                            value={status}
                            onChange={(event) =>
                                setStatus(event.target.value as LoyaltyAnalyticsFilters['status'])
                            }
                            className="input"
                        >
                            {options.statuses.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <div className="flex flex-col justify-end gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Filas por página</span>
                        <div className="flex gap-2">
                            <select
                                value={perPage}
                                onChange={(event) => setPerPage(event.target.value)}
                                className="input flex-1"
                            >
                                {options.per_page.map((value) => (
                                    <option key={value} value={value}>
                                        {value}
                                    </option>
                                ))}
                            </select>
                            <button type="submit" className="btn-primary" disabled={loading}>
                                Aplicar
                            </button>
                        </div>
                    </div>
                </form>
            </Card>

            {!available ? (
                <Card title="Reporte no disponible" bodyClassName="p-5 sm:p-6">
                    <EmptyState title="Sin información contable" description={notice} />
                </Card>
            ) : (
                <>
                    <p className="mb-4 text-sm text-gray-500 dark:text-gray-400">{notice}</p>

                    <Card
                        title="Exportar reporte"
                        bodyClassName="p-5 sm:p-6"
                        className="mb-6"
                        actions={
                            <span className="text-xs">
                                {exporting
                                    ? 'Generando archivo…'
                                    : 'Los filtros actuales se aplican al archivo'}
                            </span>
                        }
                    >
                        {exportError && (
                            <div
                                role="alert"
                                className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                            >
                                {exportError}
                            </div>
                        )}
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <label className="flex flex-col gap-2 text-sm">
                                <span className="text-gray-600 dark:text-gray-300">
                                    Reporte a exportar
                                </span>
                                <select
                                    value={selectedReport?.value ?? 'summary'}
                                    onChange={(event) =>
                                        setExportReport(
                                            event.target.value as LoyaltyAnalyticsExportReport,
                                        )
                                    }
                                    className="input"
                                >
                                    {selectableReports.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="flex flex-col gap-2 text-sm">
                                <span className="text-gray-600 dark:text-gray-300">Formato</span>
                                <select
                                    value={exportFormat}
                                    onChange={(event) =>
                                        setExportFormat(
                                            event.target.value as LoyaltyAnalyticsExportFormat,
                                        )
                                    }
                                    className="input"
                                >
                                    {options.export_formats.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <div className="flex flex-col justify-end gap-2 text-sm">
                                <button
                                    type="button"
                                    onClick={download}
                                    className="btn-primary"
                                    disabled={exporting || loading || !selectedReport}
                                >
                                    {exporting ? 'Exportando…' : 'Descargar exportación'}
                                </button>
                                <span className="text-xs text-gray-500 dark:text-gray-400">
                                    {selectedReport?.description ??
                                        'Selecciona un reporte disponible.'}
                                </span>
                            </div>
                        </div>
                    </Card>

                    <div className="grid grid-cols-12 gap-4 md:gap-6">
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Cuentas de lealtad"
                                value={formatPoints(kpis.accounts)}
                                meta="Cuentas del tenant según los filtros activos"
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Cuentas con actividad"
                                value={formatPoints(kpis.accounts_with_activity)}
                                meta="Al menos un movimiento de ledger en el periodo"
                                tone="success"
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Cuentas sin actividad"
                                value={formatPoints(kpis.accounts_without_activity)}
                                meta="Sin movimientos de ledger en el periodo"
                                tone="warning"
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Saldo disponible"
                                value={`${formatPoints(kpis.available_points)} pts`}
                                meta="Suma del ledger hasta la fecha final; no incluye pendientes"
                                tone="primary"
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Puntos devengados"
                                value={`${formatPoints(kpis.earned_points)} pts`}
                                meta="Solo movimientos sale.earn contabilizados en el periodo"
                                tone="success"
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Puntos vencidos"
                                value={`${formatPoints(kpis.expired_points)} pts`}
                                meta="Débitos lot.expire del ledger en el periodo"
                                tone="warning"
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Próximos a vencer"
                                value={`${formatPoints(kpis.expiring_points)} pts`}
                                meta={`Lotes activos con vencimiento en los siguientes ${30} días`}
                            />
                        </div>
                        <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                            <StatCard
                                label="Puntos pendientes"
                                value="No disponible"
                                meta="D-05 continúa pendiente; no se calcula ni se simula"
                                tone="neutral"
                            />
                        </div>
                    </div>

                    <div className="mt-6 grid grid-cols-12 gap-4 md:gap-6">
                        <section className="col-span-12 xl:col-span-8">
                            <Card
                                title="Evolución temporal de movimientos"
                                bodyClassName="p-5 sm:p-6"
                                actions={
                                    <span className="text-xs">
                                        Granularidad: {series.granularity}
                                    </span>
                                }
                            >
                                {hasSeries ? (
                                    <TrendChart points={series.points} />
                                ) : (
                                    <EmptyState
                                        title="Sin movimientos en el periodo"
                                        description="Cuando se contabilicen movimientos reales, aquí aparecerá su evolución."
                                        compact
                                    />
                                )}
                            </Card>
                        </section>
                        <section className="col-span-12 xl:col-span-4">
                            <Card title="Comparativo de puntos" bodyClassName="p-5 sm:p-6">
                                <PointsComparisonChart rows={point_comparison} />
                            </Card>
                        </section>
                        <section className="col-span-12 lg:col-span-6">
                            <Card
                                title="Distribución por tipo de movimiento"
                                bodyClassName="p-5 sm:p-6"
                            >
                                {movementRows.length > 0 ? (
                                    <DistributionChart rows={movementRows} />
                                ) : (
                                    <EmptyState
                                        title="Sin tipos de movimiento"
                                        description="No hay movimientos contabilizados con los filtros seleccionados."
                                        compact
                                    />
                                )}
                            </Card>
                        </section>
                        <section className="col-span-12 lg:col-span-6">
                            <Card title="Actividad por programa" bodyClassName="p-5 sm:p-6">
                                {programRows.length > 0 ? (
                                    <DistributionChart rows={programRows} unit="cuentas" />
                                ) : (
                                    <EmptyState
                                        title="Sin programas con cuentas"
                                        description="Las cuentas de lealtad aparecerán aquí al estar disponibles en el espacio."
                                        compact
                                    />
                                )}
                            </Card>
                        </section>
                    </div>

                    <Card
                        title="Movimientos contabilizados"
                        bodyClassName="p-0"
                        className="mt-6"
                        actions={
                            <span className="text-xs">
                                {formatPoints(movements.total)} registros
                            </span>
                        }
                    >
                        {movements.data.length === 0 ? (
                            <div className="p-5 sm:p-6">
                                <EmptyState
                                    title="Sin movimientos"
                                    description="Ajusta el periodo o los filtros para ver movimientos reales del ledger."
                                />
                            </div>
                        ) : (
                            <div className="table-wrap">
                                <table className="w-full min-w-[900px]">
                                    <caption className="sr-only">
                                        Movimientos de lealtad del periodo
                                    </caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Fecha
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Tipo
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Cliente
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Programa
                                            </th>
                                            <th scope="col" className="px-5 py-4 text-right">
                                                A favor
                                            </th>
                                            <th scope="col" className="px-5 py-4 text-right">
                                                Cargo
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {movements.data.map((item) => (
                                            <tr className="table-row" key={item.public_id}>
                                                <td className="table-cell tabular-nums">
                                                    {item.date}
                                                </td>
                                                <td className="table-cell">{item.type_label}</td>
                                                <td className="table-cell">{item.customer_name}</td>
                                                <td className="table-cell">{item.program_name}</td>
                                                <td className="table-cell text-right tabular-nums">
                                                    {formatPoints(item.credited_points)}
                                                </td>
                                                <td className="table-cell text-right tabular-nums">
                                                    {formatPoints(item.debited_points)}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        <div className="px-5 pb-2 sm:px-6">
                            <Pagination
                                current_page={movements.current_page}
                                last_page={movements.last_page}
                                from={movements.from}
                                to={movements.to}
                                total={movements.total}
                                urlFor={pageUrl}
                            />
                        </div>
                    </Card>
                </>
            )}
        </AppLayout>
    );
}
