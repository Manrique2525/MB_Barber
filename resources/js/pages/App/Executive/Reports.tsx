import Card from '@/components/app/Card';
import EmptyState from '@/components/app/EmptyState';
import ExecutiveFiltersForm from '@/components/app/ExecutiveFiltersForm';
import PageHeader from '@/components/app/PageHeader';
import Pagination from '@/components/app/Pagination';
import AppLayout from '@/layouts/AppLayout';
import type {
    ExecutiveExportFormat,
    ExecutiveFilters,
    ExecutiveReportsProps,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const exportFormats: { value: ExecutiveExportFormat; label: string }[] = [
    { value: 'csv', label: 'CSV' },
    { value: 'xlsx', label: 'Excel (.xlsx)' },
];

export default function ExecutiveReports({
    available,
    filters,
    report,
    definition,
    table,
    options,
    notice,
}: ExecutiveReportsProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = `/app/${tenant?.slug ?? ''}/ejecutivo/reportes`;
    const [current, setCurrent] = useState<ExecutiveFilters>(filters);
    const [format, setFormat] = useState<ExecutiveExportFormat>('csv');
    const [loading, setLoading] = useState(false);
    const [exporting, setExporting] = useState(false);
    const [exportError, setExportError] = useState('');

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
        filters.report,
    ]);

    const selectedFormats = options.reports.find((option) => option.value === current.report)
        ?.formats ?? ['csv', 'xlsx'];
    const usableFormats = exportFormats.filter((option) => selectedFormats.includes(option.value));

    useEffect(() => {
        if (!usableFormats.some((option) => option.value === format)) {
            setFormat(usableFormats[0]?.value ?? 'csv');
        }
    }, [current.report, format, usableFormats]);

    const queryFor = (page?: number) => {
        const params = new URLSearchParams({
            date_from: current.date_from,
            date_to: current.date_to,
            branch: current.branch,
            barber: current.barber,
            service: current.service,
            status: current.status,
            per_page: String(current.per_page),
            report: current.report,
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

    const change = <K extends keyof ExecutiveFilters>(key: K, value: ExecutiveFilters[K]) => {
        setCurrent((previous) => ({ ...previous, [key]: value }));
    };

    const download = async () => {
        if (exporting) {
            return;
        }

        setExporting(true);
        setExportError('');

        const params = new URLSearchParams(queryFor());
        params.set('report', current.report);
        params.set('format', format);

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
            const filename = disposition.match(/filename="([^"]+)"/)?.[1] ?? `reporte.${format}`;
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

    return (
        <AppLayout>
            <Head title="Reportes generales" />

            <PageHeader
                eyebrow="Operación · Ejecutivo"
                title="Reportes generales"
                description="Consultas paginadas y exportaciones seguras sobre la actividad operativa real del espacio."
                actions={
                    <Link
                        href={`/app/${tenant?.slug ?? ''}/ejecutivo?${queryFor()}`}
                        className="btn-secondary"
                    >
                        Volver al dashboard
                    </Link>
                }
            />

            <Card
                title="Filtros del reporte"
                bodyClassName="p-5 sm:p-6"
                className="mb-6"
                actions={
                    <span className="text-xs">{loading ? 'Procesando…' : definition.label}</span>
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
                    reports={options.reports}
                    formats={usableFormats}
                    loading={loading}
                    onSubmit={apply}
                    onChange={change}
                />
            </Card>

            <Card
                title="Exportar reporte"
                bodyClassName="p-5 sm:p-6"
                className="mb-6"
                actions={<span className="text-xs">Máximo 5.000 filas por archivo</span>}
            >
                <p className="mb-4 text-sm text-gray-600 dark:text-gray-300">
                    {definition.description}
                </p>
                {exportError && (
                    <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        {exportError}
                    </div>
                )}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <label className="flex flex-col gap-2 text-sm">
                        <span className="text-gray-600 dark:text-gray-300">Formato</span>
                        <select
                            value={format}
                            onChange={(event) =>
                                setFormat(event.target.value as ExecutiveExportFormat)
                            }
                            className="input"
                        >
                            {usableFormats.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <button
                        type="button"
                        onClick={download}
                        className="btn-primary"
                        disabled={exporting}
                    >
                        {exporting ? 'Generando…' : 'Descargar'}
                    </button>
                </div>
            </Card>

            {!available || table.rows.length === 0 ? (
                <Card title={definition.label} bodyClassName="p-5 sm:p-6">
                    <EmptyState title="Sin datos para los filtros" description={notice} />
                </Card>
            ) : (
                <Card title={definition.label} bodyClassName="p-0">
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            <thead className="bg-gray-50 dark:bg-white/5">
                                <tr>
                                    {table.headers.map((header) => (
                                        <th
                                            key={header}
                                            scope="col"
                                            className="px-4 py-3 text-left font-semibold text-gray-600 dark:text-gray-300"
                                        >
                                            {header}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {table.rows.map((row, rowIndex) => (
                                    <tr key={`${report}-${rowIndex}`}>
                                        {row.map((cell, cellIndex) => (
                                            <td
                                                key={`${rowIndex}-${cellIndex}`}
                                                className="px-4 py-3 text-gray-700 tabular-nums dark:text-gray-200"
                                            >
                                                {cell}
                                            </td>
                                        ))}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="px-4 pb-1">
                        {table.pagination && (
                            <Pagination
                                current_page={table.pagination.current_page}
                                last_page={table.pagination.last_page}
                                from={table.pagination.from}
                                to={table.pagination.to}
                                total={table.pagination.total}
                                urlFor={(page) => `${base}?${queryFor(page)}`}
                            />
                        )}
                    </div>
                </Card>
            )}
        </AppLayout>
    );
}
