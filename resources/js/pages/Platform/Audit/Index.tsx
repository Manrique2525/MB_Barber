import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import StatusBadge from '@/components/app/StatusBadge';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformAuditProps } from '@/types';
import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

const base = '/sistema/auditoria';
const timeZone = 'America/Mexico_City';

const resultTones = {
    success: 'success',
    failure: 'danger',
    denied: 'warning',
} as const;

function formatDate(value: string | null): string {
    if (value === null) {
        return 'Sin información disponible';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Sin información disponible'
        : new Intl.DateTimeFormat('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
              timeZone,
          }).format(date);
}

export default function PlatformAuditIndex({
    events,
    filters,
    options,
    errors,
    flash,
    platformAuth,
}: PlatformAuditProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [platformRootBreadcrumb(permissions), { label: 'Auditoría' }];
    const [action, setAction] = useState(filters.action);
    const [module, setModule] = useState(filters.module);
    const [result, setResult] = useState(filters.result);
    const [actor, setActor] = useState(filters.actor);
    const [entityType, setEntityType] = useState(filters.entity_type);
    const [organization, setOrganization] = useState(filters.organization);
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');
    const [perPage, setPerPage] = useState(filters.per_page);
    const [processing, setProcessing] = useState(false);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    const errorMessage = flash.error ?? Object.values(errors)[0] ?? null;
    const requestParams = (page?: number): Record<string, string> => {
        const params: Record<string, string> = {
            action,
            module,
            result,
            actor,
            entity_type: entityType,
            organization,
            date_from: dateFrom,
            date_to: dateTo,
            per_page: String(perPage),
        };

        if (page !== undefined) {
            params.page = String(page);
        }

        return params;
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (processing) return;

        setProcessing(true);
        router.get(base, requestParams(), {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setProcessing(false),
        });
    };

    const clearFilters = () => {
        if (processing) return;

        setAction('all');
        setModule('all');
        setResult('all');
        setActor('all');
        setEntityType('all');
        setOrganization('');
        setDateFrom('');
        setDateTo('');
        setPerPage(15);
        setProcessing(true);
        router.get(
            base,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    const urlForPage = (page: number): string => {
        const params = new URLSearchParams(requestParams(page));

        return `${base}?${params.toString()}`;
    };

    return (
        <PlatformLayout>
            <Head title="Auditoría de plataforma" />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                    Auditoría de plataforma
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Consulta de eventos administrativos. Las fechas se muestran en zona horaria
                    America/Mexico_City. No se muestran contextos sensibles ni datos operativos de
                    barbería.
                </p>
            </section>

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Cargando eventos de auditoría…
                </div>
            )}

            {errorMessage && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    {errorMessage}
                </div>
            )}

            <form onSubmit={submit} className="tail-card overflow-hidden" aria-busy={processing}>
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Filtros
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Los filtros inválidos se ignoran de forma segura.
                        </p>
                    </div>
                </div>
                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<string>
                            label="Tipo de evento"
                            placeholder="Todos"
                            options={[{ value: 'all', label: 'Todos' }, ...options.actions]}
                            value={action}
                            onChange={(value) => setAction(value ?? 'all')}
                        />
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<string>
                            label="Módulo"
                            placeholder="Todos"
                            options={[{ value: 'all', label: 'Todos' }, ...options.modules]}
                            value={module}
                            onChange={(value) => setModule(value ?? 'all')}
                        />
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<string>
                            label="Resultado"
                            placeholder="Todos"
                            options={[{ value: 'all', label: 'Todos' }, ...options.results]}
                            value={result}
                            onChange={(value) => setResult(value ?? 'all')}
                        />
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<string>
                            label="Actor"
                            placeholder="Todos"
                            options={options.actors}
                            value={actor}
                            onChange={(value) => setActor(value ?? 'all')}
                        />
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<string>
                            label="Recurso"
                            placeholder="Todos"
                            options={[{ value: 'all', label: 'Todos' }, ...options.resources]}
                            value={entityType}
                            onChange={(value) => setEntityType(value ?? 'all')}
                        />
                    </div>
                    <label className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <span className="label">Identificador público de organización</span>
                        <input
                            className="input font-mono"
                            value={organization}
                            onChange={(event) => setOrganization(event.target.value.toUpperCase())}
                            pattern="[A-Z0-9]{26}"
                            maxLength={26}
                            placeholder="ULID de 26 caracteres"
                        />
                    </label>
                    <label className="col-span-12 sm:col-span-6 xl:col-span-2">
                        <span className="label">Desde</span>
                        <input
                            type="date"
                            className="input"
                            value={dateFrom}
                            onChange={(event) => setDateFrom(event.target.value)}
                        />
                    </label>
                    <label className="col-span-12 sm:col-span-6 xl:col-span-2">
                        <span className="label">Hasta</span>
                        <input
                            type="date"
                            className="input"
                            value={dateTo}
                            onChange={(event) => setDateTo(event.target.value)}
                        />
                    </label>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-3">
                        <AdvancedSelect<number>
                            label="Por página"
                            options={options.per_page.map((value) => ({
                                value,
                                label: String(value),
                            }))}
                            value={perPage}
                            onChange={(value) => setPerPage(value ?? 15)}
                        />
                    </div>
                </div>
                <div className="card-footer flex flex-wrap gap-3">
                    <button type="submit" className="btn-primary" disabled={processing}>
                        Aplicar filtros
                    </button>
                    <button
                        type="button"
                        className="btn-secondary"
                        onClick={clearFilters}
                        disabled={processing}
                    >
                        Limpiar
                    </button>
                </div>
            </form>

            <div className="mt-6">
                <section className="tail-card overflow-hidden" aria-busy={processing || loading}>
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Eventos registrados
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {events.total} en total
                            </p>
                        </div>
                    </div>

                    {events.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title="No hay eventos para mostrar"
                                description="Ajusta los filtros o consulta nuevamente cuando exista actividad de plataforma."
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[1050px]">
                                    <caption className="sr-only">
                                        Registro paginado de auditoría de plataforma
                                    </caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Fecha y hora
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Evento
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Módulo
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Resultado
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Actor
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Recurso
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Identificador
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Contexto
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {events.data.map((event, index) => (
                                            <tr
                                                className="table-row align-top"
                                                key={`${event.created_at ?? 'sin-fecha'}-${index}`}
                                            >
                                                <td className="table-cell whitespace-nowrap text-gray-500 tabular-nums dark:text-gray-400">
                                                    {formatDate(event.created_at)}
                                                </td>
                                                <td className="table-cell font-medium text-gray-800 dark:text-white/90">
                                                    {event.action_label}
                                                    <span className="mt-0.5 block font-mono text-xs text-gray-500 dark:text-gray-400">
                                                        {event.action}
                                                    </span>
                                                </td>
                                                <td className="table-cell text-gray-700 dark:text-gray-300">
                                                    {event.module_label ?? '—'}
                                                    {event.module !== null && (
                                                        <span className="mt-0.5 block font-mono text-xs text-gray-500 dark:text-gray-400">
                                                            {event.module}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge
                                                        tone={
                                                            resultTones[
                                                                event.result as keyof typeof resultTones
                                                            ] ?? 'neutral'
                                                        }
                                                    >
                                                        {event.result_label}
                                                    </StatusBadge>
                                                </td>
                                                <td className="table-cell text-gray-700 dark:text-gray-300">
                                                    {event.actor.name ??
                                                        event.actor.role ??
                                                        'Sistema'}
                                                    {event.actor.name && event.actor.role && (
                                                        <span className="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                                                            {event.actor.role}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="table-cell text-gray-700 dark:text-gray-300">
                                                    {event.entity_type_label ?? '—'}
                                                </td>
                                                <td className="table-cell font-mono text-xs break-all text-gray-700 dark:text-gray-300">
                                                    {event.entity_id ?? '—'}
                                                </td>
                                                <td className="table-cell">
                                                    {event.details.length > 0 ? (
                                                        <details className="text-sm">
                                                            <summary className="cursor-pointer text-brand-600 dark:text-brand-400">
                                                                Ver detalle saneado
                                                            </summary>
                                                            <dl className="mt-2 space-y-1">
                                                                {event.details.map(
                                                                    (detail, detailIndex) => (
                                                                        <div
                                                                            key={`${detail.label}-${detailIndex}`}
                                                                            className="text-xs text-gray-600 dark:text-gray-400"
                                                                        >
                                                                            <dt className="inline font-medium">
                                                                                {detail.label} (
                                                                                {detail.source}):
                                                                            </dt>{' '}
                                                                            <dd className="inline break-all">
                                                                                {detail.value}
                                                                            </dd>
                                                                        </div>
                                                                    ),
                                                                )}
                                                            </dl>
                                                        </details>
                                                    ) : (
                                                        <span className="text-gray-400 dark:text-gray-500">
                                                            Sin detalles seguros
                                                        </span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    <Pagination
                        current_page={events.current_page}
                        last_page={events.last_page}
                        from={events.from}
                        to={events.to}
                        total={events.total}
                        urlFor={urlForPage}
                    />
                </section>
            </div>
        </PlatformLayout>
    );
}
