import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import DatePicker from '@/components/forms/DatePicker';
import AppLayout from '@/layouts/AppLayout';
import type { AuditIndexProps, SharedProps } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

function resultLabel(result: string): string {
    if (result === 'success') return 'Éxito';
    if (result === 'failure') return 'Fallo';
    if (result === 'blocked') return 'Bloqueado';
    if (result === 'requested') return 'Solicitado';
    return result;
}

export default function AuditIndex({ logs, filters, options, available }: AuditIndexProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/audit`;

    const [module, setModule] = useState(filters.module ?? '');
    const [action, setAction] = useState(filters.action ?? '');
    const [result, setResult] = useState(filters.result ?? '');
    const [userId, setUserId] = useState(filters.user_id ? String(filters.user_id) : '');
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');
    const [processing, setProcessing] = useState(false);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (processing) return;
        setProcessing(true);
        router.get(
            base,
            {
                module: module || undefined,
                action: action || undefined,
                result: result || undefined,
                user_id: userId || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
            },
            { preserveState: true, preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    const clearFilters = () => {
        if (processing) return;
        setModule('');
        setAction('');
        setResult('');
        setUserId('');
        setDateFrom('');
        setDateTo('');
        setProcessing(true);
        router.get(
            base,
            {},
            { preserveState: true, preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    if (!available) {
        return (
            <AppLayout>
                <Head title="Auditoría" />
                <PageHeader
                    eyebrow="Seguridad"
                    title="Auditoría"
                    description="Consulta de eventos registrados en el espacio."
                />
                <div className="tail-card overflow-hidden">
                    <EmptyState
                        title="Consulta no disponible"
                        description="La consulta de auditoría no está disponible hasta aplicar la migración correspondiente en un entorno autorizado."
                    />
                </div>
            </AppLayout>
        );
    }

    return (
        <AppLayout>
            <Head title="Auditoría" />

            <PageHeader
                eyebrow="Seguridad"
                title="Auditoría"
                description="Eventos registrados del espacio con filtros y paginación. La vista es de solo lectura y no expone información sensible."
            />

            <form onSubmit={submit} className="tail-card overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Filtros
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Consulta de solo lectura
                        </p>
                    </div>
                </div>
                <div className="card-body">
                    <div className="grid grid-cols-12 gap-4 md:gap-6">
                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <AdvancedSelect<string>
                                label="Módulo"
                                placeholder="Todos"
                                options={options.modules.map((value) => ({ value, label: value }))}
                                value={module || null}
                                onChange={(value) => setModule(value ?? '')}
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <AdvancedSelect<string>
                                label="Acción"
                                placeholder="Todas"
                                options={options.actions.map((value) => ({ value, label: value }))}
                                value={action || null}
                                onChange={(value) => setAction(value ?? '')}
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <AdvancedSelect<string>
                                label="Resultado"
                                placeholder="Todos"
                                options={options.results.map((value) => ({
                                    value,
                                    label: resultLabel(value),
                                }))}
                                value={result || null}
                                onChange={(value) => setResult(value ?? '')}
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <AdvancedSelect<string>
                                label="Usuario"
                                placeholder="Todos"
                                options={options.users.map((user) => ({
                                    value: String(user.id),
                                    label: `${user.name} (${user.email})`,
                                }))}
                                value={userId || null}
                                onChange={(value) => setUserId(value ?? '')}
                            />
                        </div>

                        <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                            <DatePicker
                                mode="range"
                                label="Rango de fechas"
                                placeholder="Todas las fechas"
                                nameFrom="date_from"
                                nameTo="date_to"
                                value={{ from: dateFrom, to: dateTo }}
                                onChange={(value) => {
                                    setDateFrom(value.from ?? '');
                                    setDateTo(value.to ?? '');
                                }}
                            />
                        </div>
                    </div>
                </div>
                <div className="card-footer flex flex-wrap gap-3">
                    <button type="submit" className="btn-primary" disabled={processing}>
                        {processing ? 'Aplicando...' : 'Aplicar filtros'}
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
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Eventos registrados
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {logs.total} en total
                            </p>
                        </div>
                    </div>
                    {logs.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title="Sin eventos"
                                description="No hay eventos que coincidan con los filtros seleccionados."
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[840px]">
                                    <caption className="sr-only">Registro de auditoría</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Fecha
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Resumen
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Módulo / Acción
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Usuario
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Resultado
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {logs.data.map((log) => (
                                            <tr className="table-row" key={log.id}>
                                                <td className="table-cell whitespace-nowrap">
                                                    {log.created_at ?? '—'}
                                                </td>
                                                <td className="table-cell">
                                                    <span className="block font-medium text-gray-800 dark:text-white/90">
                                                        {log.summary}
                                                    </span>
                                                    {log.auditable_type && (
                                                        <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                            {log.auditable_type}
                                                            {log.auditable_id !== null
                                                                ? ` #${log.auditable_id}`
                                                                : ''}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="table-cell">
                                                    <span className="block font-medium text-gray-800 dark:text-white/90">
                                                        {log.module}
                                                    </span>
                                                    <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                        {log.action}
                                                    </span>
                                                </td>
                                                <td className="table-cell">
                                                    {log.user ? (
                                                        <span>
                                                            <span className="block font-medium text-gray-800 dark:text-white/90">
                                                                {log.user.name}
                                                            </span>
                                                            <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                                {log.user.email}
                                                            </span>
                                                        </span>
                                                    ) : (
                                                        '—'
                                                    )}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge
                                                        tone={
                                                            log.result === 'success'
                                                                ? 'success'
                                                                : log.result === 'failure' ||
                                                                    log.result === 'blocked'
                                                                  ? 'danger'
                                                                  : 'neutral'
                                                        }
                                                    >
                                                        {resultLabel(log.result)}
                                                    </StatusBadge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </section>

                <Pagination
                    current_page={logs.current_page}
                    last_page={logs.last_page}
                    from={logs.from}
                    to={logs.to}
                    total={logs.total}
                    urlFor={(page) => {
                        const params = new URLSearchParams();
                        if (filters.module) params.set('module', filters.module);
                        if (filters.action) params.set('action', filters.action);
                        if (filters.result) params.set('result', filters.result);
                        if (filters.user_id) params.set('user_id', String(filters.user_id));
                        if (filters.date_from) params.set('date_from', filters.date_from);
                        if (filters.date_to) params.set('date_to', filters.date_to);
                        params.set('page', String(page));
                        return `${base}?${params.toString()}`;
                    }}
                />
            </div>
        </AppLayout>
    );
}
