import type {
    ExecutiveExportFormat,
    ExecutiveFilters,
    ExecutiveOption,
    ExecutiveReport,
    ExecutiveReportOption,
} from '@/types';
import type { FormEvent } from 'react';

interface ExecutiveFiltersFormProps {
    filters: ExecutiveFilters;
    branches: ExecutiveOption[];
    barbers: ExecutiveOption[];
    services: ExecutiveOption[];
    statuses: ExecutiveOption[];
    perPage: number[];
    reports?: ExecutiveReportOption[];
    formats?: { value: ExecutiveExportFormat; label: string }[];
    loading?: boolean;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    onChange: <K extends keyof ExecutiveFilters>(key: K, value: ExecutiveFilters[K]) => void;
}

export default function ExecutiveFiltersForm({
    filters,
    branches,
    barbers,
    services,
    statuses,
    perPage,
    reports = [],
    formats = [],
    loading = false,
    onSubmit,
    onChange,
}: ExecutiveFiltersFormProps) {
    const columns = reports.length > 0 ? 'xl:grid-cols-8' : 'xl:grid-cols-7';

    return (
        <form onSubmit={onSubmit} className={`grid grid-cols-1 gap-4 md:grid-cols-2 ${columns}`}>
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Fecha inicial</span>
                <input
                    type="date"
                    value={filters.date_from}
                    onChange={(event) => onChange('date_from', event.target.value)}
                    className="input"
                />
            </label>
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Fecha final</span>
                <input
                    type="date"
                    value={filters.date_to}
                    onChange={(event) => onChange('date_to', event.target.value)}
                    className="input"
                />
            </label>
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Sucursal</span>
                <select
                    value={filters.branch}
                    onChange={(event) => onChange('branch', event.target.value)}
                    className="input"
                >
                    <option value="all">Todas las sucursales</option>
                    {branches.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </label>
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Barbero</span>
                <select
                    value={filters.barber}
                    onChange={(event) => onChange('barber', event.target.value)}
                    className="input"
                >
                    <option value="all">Todos los barberos</option>
                    {barbers.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </label>
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Servicio</span>
                <select
                    value={filters.service}
                    onChange={(event) => onChange('service', event.target.value)}
                    className="input"
                >
                    <option value="all">Todos los servicios</option>
                    {services.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </label>
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Estado de cita</span>
                <select
                    value={filters.status}
                    onChange={(event) => onChange('status', event.target.value)}
                    className="input"
                >
                    {statuses.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </label>
            {reports.length > 0 && (
                <label className="flex flex-col gap-2 text-sm">
                    <span className="text-gray-600 dark:text-gray-300">Reporte</span>
                    <select
                        value={filters.report}
                        onChange={(event) =>
                            onChange('report', event.target.value as ExecutiveReport)
                        }
                        className="input"
                    >
                        {reports.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </label>
            )}
            <label className="flex flex-col gap-2 text-sm">
                <span className="text-gray-600 dark:text-gray-300">Filas por página</span>
                <div className="flex gap-2">
                    <select
                        value={filters.per_page}
                        onChange={(event) => onChange('per_page', Number(event.target.value))}
                        className="input flex-1"
                    >
                        {perPage.map((value) => (
                            <option key={value} value={value}>
                                {value}
                            </option>
                        ))}
                    </select>
                    <button type="submit" className="btn-primary" disabled={loading}>
                        Aplicar
                    </button>
                </div>
            </label>
            {formats.length > 0 && (
                <p className="text-xs text-gray-500 md:col-span-2 dark:text-gray-400">
                    Formatos disponibles: {formats.map((format) => format.label).join(', ')}
                </p>
            )}
        </form>
    );
}
