import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type {
    LoyaltyOperationsAccountRecord,
    LoyaltyOperationsIndexProps,
    SharedProps,
} from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

type BadgeTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

const formatPoints = (value: number) => new Intl.NumberFormat('es-ES').format(value);

const toneForStatus = (status: LoyaltyOperationsAccountRecord['status']): BadgeTone => {
    if (status === 'active') {
        return 'success';
    }

    if (status === 'inactive') {
        return 'warning';
    }

    if (status === 'unavailable') {
        return 'danger';
    }

    return 'neutral';
};

export default function LoyaltyOperationsIndex({
    available,
    filters,
    summary,
    accounts,
    options,
    notice,
}: LoyaltyOperationsIndexProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = `/app/${tenant?.slug ?? ''}/loyalty`;
    const [search, setSearch] = useState(filters.q);
    const [program, setProgram] = useState(filters.program);
    const [status, setStatus] = useState(filters.status);
    const [perPage, setPerPage] = useState(String(filters.per_page));
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setSearch(filters.q);
        setProgram(filters.program);
        setStatus(filters.status);
        setPerPage(String(filters.per_page));
    }, [filters.q, filters.program, filters.status, filters.per_page]);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            `${base}/operations`,
            {
                q: search,
                program,
                status,
                per_page: Number(perPage),
            },
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    };

    const pageUrl = (page: number) =>
        `${base}/operations?q=${encodeURIComponent(filters.q)}&program=${encodeURIComponent(filters.program)}&status=${filters.status}&per_page=${filters.per_page}&page=${page}`;

    return (
        <AppLayout>
            <Head title="Panel operativo de lealtad" />

            <PageHeader
                eyebrow="Operación"
                title="Panel operativo de lealtad"
                description="Consulta de saldos, movimientos y lotes por cuenta. Solo lectura; el ledger es la fuente contable."
            />

            {flash.error && (
                <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                    {flash.error}
                </div>
            )}

            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div className="stats-small">
                    <p className="stats-small-label">Tarjetas</p>
                    <p className="stats-small-value mt-2">{formatPoints(summary.cards)}</p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Cuentas</p>
                    <p className="stats-small-value mt-2">{formatPoints(summary.accounts)}</p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Puntos disponibles</p>
                    <p className="stats-small-value mt-2 text-green-700 dark:text-green-400">
                        {formatPoints(summary.available_points)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Puntos por vencer</p>
                    <p className="stats-small-value mt-2 text-amber-700 dark:text-amber-400">
                        {formatPoints(summary.expiring_points)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Programas activos</p>
                    <p className="stats-small-value mt-2">
                        {formatPoints(summary.active_programs)}/{formatPoints(summary.programs)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Cuentas con puntos</p>
                    <p className="stats-small-value mt-2">
                        {formatPoints(summary.accounts_with_points)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Tarjetas sin cuenta</p>
                    <p className="stats-small-value mt-2">
                        {formatPoints(summary.cards_without_account)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Cuentas no disponibles</p>
                    <p className="stats-small-value mt-2 text-red-700 dark:text-red-400">
                        {formatPoints(summary.unavailable_accounts)}
                    </p>
                </div>
            </div>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header flex flex-col gap-4 border-b border-gray-200 lg:flex-row lg:items-end lg:justify-between dark:border-gray-800">
                    <div>
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Cuentas de lealtad
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{notice}</p>
                    </div>
                    <form onSubmit={applyFilters} className="flex flex-wrap gap-2">
                        <label className="w-full sm:w-56">
                            <span className="label">Buscar cliente</span>
                            <input
                                className="input"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Nombre, correo o ID público"
                                maxLength={80}
                            />
                        </label>
                        <label className="w-full sm:w-48">
                            <span className="label">Programa</span>
                            <select
                                className="input"
                                value={program}
                                onChange={(event) => setProgram(event.target.value)}
                            >
                                <option value="all">Todos</option>
                                {options.programs.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="w-full sm:w-44">
                            <span className="label">Estado</span>
                            <select
                                className="input"
                                value={status}
                                onChange={(event) =>
                                    setStatus(event.target.value as typeof filters.status)
                                }
                            >
                                {options.statuses.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="w-full sm:w-28">
                            <span className="label">Por página</span>
                            <select
                                className="input"
                                value={perPage}
                                onChange={(event) => setPerPage(event.target.value)}
                            >
                                {options.per_page.map((value) => (
                                    <option key={value} value={value}>
                                        {value}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <button type="submit" className="btn-secondary self-end" disabled={loading}>
                            {loading ? 'Cargando…' : 'Buscar'}
                        </button>
                    </form>
                </div>

                {accounts.data.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title={available ? 'Sin resultados' : 'Módulo no disponible'}
                            description={
                                available
                                    ? 'Ajusta los filtros para consultar otras cuentas.'
                                    : 'Aplica la migración de clientes y lealtad para habilitar esta sección.'
                            }
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[900px]">
                                <caption className="sr-only">
                                    Cuentas de lealtad por cliente
                                </caption>
                                <thead className="table-head">
                                    <tr>
                                        <th scope="col" className="px-5 py-4">
                                            Cliente
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Programa
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Estado
                                        </th>
                                        <th scope="col" className="px-5 py-4 text-right">
                                            Disponible
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Vencimiento
                                        </th>
                                        <th className="px-5 py-4 text-right">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {accounts.data.map((account) => (
                                        <tr
                                            className="table-row"
                                            key={
                                                account.account_public_id ?? account.card_public_id
                                            }
                                        >
                                            <td className="table-cell">
                                                <span className="block font-medium text-gray-800 dark:text-white/90">
                                                    {account.customer_name}
                                                </span>
                                                <span className="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                                                    {account.customer_active
                                                        ? 'Cliente activo'
                                                        : 'Cliente inactivo'}
                                                    {' · '}
                                                    {account.token_hint}
                                                </span>
                                            </td>
                                            <td className="table-cell">
                                                {account.program?.name ?? 'Sin programa'}
                                            </td>
                                            <td className="table-cell">
                                                <StatusBadge tone={toneForStatus(account.status)}>
                                                    {account.status_label}
                                                </StatusBadge>
                                            </td>
                                            <td className="table-cell text-right tabular-nums">
                                                {account.summary
                                                    ? formatPoints(account.summary.available_points)
                                                    : '—'}
                                            </td>
                                            <td className="table-cell">
                                                {account.summary &&
                                                account.summary.expiring_points > 0 ? (
                                                    <div>
                                                        <StatusBadge tone="warning">
                                                            {formatPoints(
                                                                account.summary.expiring_points,
                                                            )}{' '}
                                                            por vencer
                                                        </StatusBadge>
                                                        {account.summary
                                                            .nearest_expiration_date && (
                                                            <span className="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                                                {
                                                                    account.summary
                                                                        .nearest_expiration_date
                                                                }
                                                            </span>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <span className="text-sm text-gray-500 dark:text-gray-400">
                                                        Sin vencimientos próximos
                                                    </span>
                                                )}
                                            </td>
                                            <td className="table-cell text-right">
                                                {account.account_public_id ? (
                                                    <ButtonLink
                                                        href={`${base}/accounts/${account.account_public_id}`}
                                                        variant="secondary"
                                                        className="px-3 py-1.5 text-xs"
                                                    >
                                                        Ver detalle
                                                    </ButtonLink>
                                                ) : (
                                                    <span className="text-sm text-gray-500 dark:text-gray-400">
                                                        Sin cuenta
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
            </section>

            <Pagination
                current_page={accounts.current_page}
                last_page={accounts.last_page}
                from={accounts.from}
                to={accounts.to}
                total={accounts.total}
                urlFor={pageUrl}
            />
        </AppLayout>
    );
}
