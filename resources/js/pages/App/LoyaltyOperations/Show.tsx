import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import AppLayout from '@/layouts/AppLayout';
import type {
    CustomerLoyaltyMovement,
    LoyaltyOperationsAccountDetail,
    LoyaltyOperationsLotRecord,
    LoyaltyOperationsShowProps,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

type BadgeTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

const formatPoints = (value: number) => new Intl.NumberFormat('es-ES').format(value);

const toneForStatus = (status: LoyaltyOperationsAccountDetail['status']): BadgeTone => {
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

const toneForLot = (lot: LoyaltyOperationsLotRecord): BadgeTone => {
    if (lot.expiry_state === 'expired') {
        return 'danger';
    }

    if (lot.expiry_state === 'due' || lot.expiry_state === 'upcoming') {
        return 'warning';
    }

    if (lot.expiry_state === 'no_expiry') {
        return 'info';
    }

    return 'neutral';
};

const toneForMovement = (movement: CustomerLoyaltyMovement): BadgeTone => {
    if (movement.debited_points > 0) {
        return 'warning';
    }

    if (movement.credited_points > 0) {
        return 'success';
    }

    return 'neutral';
};

export default function LoyaltyOperationsShow({
    available,
    filters,
    account,
    summary,
    history,
    lots,
    options,
    notice,
}: LoyaltyOperationsShowProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = `/app/${tenant?.slug ?? ''}/loyalty`;
    const [movement, setMovement] = useState(filters.movement);
    const [lot, setLot] = useState(filters.lot);
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');
    const [perPage, setPerPage] = useState(String(filters.per_page));
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setMovement(filters.movement);
        setLot(filters.lot);
        setDateFrom(filters.date_from ?? '');
        setDateTo(filters.date_to ?? '');
        setPerPage(String(filters.per_page));
    }, [filters.movement, filters.lot, filters.date_from, filters.date_to, filters.per_page]);

    const requestFilters = () => ({
        movement,
        lot,
        date_from: dateFrom === '' ? null : dateFrom,
        date_to: dateTo === '' ? null : dateTo,
        per_page: Number(perPage),
    });

    const apply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(`${base}/accounts/${account.public_id}`, requestFilters(), {
            preserveState: true,
            preserveScroll: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    };

    const pageUrl = (page: number) =>
        `${base}/accounts/${account.public_id}?movement=${filters.movement}&lot=${filters.lot}&date_from=${filters.date_from ?? ''}&date_to=${filters.date_to ?? ''}&per_page=${filters.per_page}&page=${page}&lots_page=${lots.current_page}`;

    const lotsPageUrl = (page: number) =>
        `${base}/accounts/${account.public_id}?movement=${filters.movement}&lot=${filters.lot}&date_from=${filters.date_from ?? ''}&date_to=${filters.date_to ?? ''}&per_page=${filters.per_page}&page=${history.current_page}&lots_page=${page}`;

    return (
        <AppLayout>
            <Head title={`Cuenta de ${account.customer_name}`} />

            <PageHeader
                eyebrow="Operación · Lealtad"
                title={account.customer_name}
                description={`Tarjeta ${account.token_hint}. ${notice}`}
                actions={
                    <Link href={`${base}/operations`} className="btn-secondary">
                        Volver al panel
                    </Link>
                }
            />

            {flash.error && (
                <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                    {flash.error}
                </div>
            )}

            <section className="tail-card overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Cuenta seleccionada
                    </h2>
                </div>
                <div className="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p className="label">Cliente</p>
                        <p className="mt-1 text-sm text-gray-800 dark:text-white/90">
                            {account.customer_name}
                        </p>
                        <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {account.customer_active ? 'Activo' : 'Inactivo'}
                        </p>
                    </div>
                    <div>
                        <p className="label">Programa</p>
                        <p className="mt-1 text-sm text-gray-800 dark:text-white/90">
                            {account.program?.name ?? 'Sin programa'}
                        </p>
                        {account.program && (
                            <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                {account.program.code}
                            </p>
                        )}
                    </div>
                    <div>
                        <p className="label">Estado</p>
                        <div className="mt-1">
                            <StatusBadge tone={toneForStatus(account.status)}>
                                {account.status_label}
                            </StatusBadge>
                        </div>
                    </div>
                    <div>
                        <p className="label">Integridad</p>
                        <p className="mt-1 text-sm text-gray-800 dark:text-white/90">
                            {account.consistent ? 'Conciliada' : 'No disponible'}
                        </p>
                    </div>
                </div>
            </section>

            <div className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div className="stats-small">
                    <p className="stats-small-label">Disponibles</p>
                    <p className="stats-small-value mt-2 text-green-700 dark:text-green-400">
                        {formatPoints(summary?.available_points ?? 0)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Por vencer</p>
                    <p className="stats-small-value mt-2 text-amber-700 dark:text-amber-400">
                        {formatPoints(summary?.expiring_points ?? 0)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Históricos</p>
                    <p className="stats-small-value mt-2">
                        {formatPoints(summary?.historical_points ?? 0)}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Vencidos / revertidos</p>
                    <p className="stats-small-value mt-2">
                        {formatPoints(summary?.expired_points ?? 0)} /{' '}
                        {formatPoints(summary?.reverted_points ?? 0)}
                    </p>
                </div>
            </div>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header flex flex-col gap-4 border-b border-gray-200 lg:flex-row lg:items-end lg:justify-between dark:border-gray-800">
                    <div>
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Lotes de puntos
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Estados derivados de fecha de vencimiento y estado registrado.
                        </p>
                    </div>
                    <form onSubmit={apply} className="flex flex-wrap gap-2">
                        <label className="w-full sm:w-48">
                            <span className="label">Lote</span>
                            <select
                                className="input"
                                value={lot}
                                onChange={(event) =>
                                    setLot(event.target.value as typeof filters.lot)
                                }
                            >
                                {options.lot_states.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </form>
                </div>

                {lots.data.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title="Sin lotes"
                            description={
                                available
                                    ? 'No hay lotes que coincidan con el filtro.'
                                    : 'Módulo no disponible.'
                            }
                            compact
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[760px]">
                                <caption className="sr-only">Lotes de puntos de la cuenta</caption>
                                <thead className="table-head">
                                    <tr>
                                        <th scope="col" className="px-5 py-4">
                                            Estado
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Vencimiento
                                        </th>
                                        <th scope="col" className="px-5 py-4 text-right">
                                            Originales
                                        </th>
                                        <th scope="col" className="px-5 py-4 text-right">
                                            Restantes
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Acumulado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {lots.data.map((item, index) => (
                                        <tr
                                            className="table-row"
                                            key={`${item.earned_at ?? 'sin-fecha'}-${index}`}
                                        >
                                            <td className="table-cell">
                                                <StatusBadge tone={toneForLot(item)}>
                                                    {item.expiry_label}
                                                </StatusBadge>
                                                <span className="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                                    {item.status_label}
                                                </span>
                                            </td>
                                            <td className="table-cell">
                                                {item.expires_at ?? 'Sin vencimiento'}
                                            </td>
                                            <td className="table-cell text-right tabular-nums">
                                                {formatPoints(item.original_points)}
                                            </td>
                                            <td className="table-cell text-right tabular-nums">
                                                {formatPoints(item.remaining_points)}
                                            </td>
                                            <td className="table-cell">{item.earned_at ?? '—'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
                <Pagination
                    current_page={lots.current_page}
                    last_page={lots.last_page}
                    from={lots.from}
                    to={lots.to}
                    total={lots.total}
                    urlFor={lotsPageUrl}
                />
            </section>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header flex flex-col gap-4 border-b border-gray-200 lg:flex-row lg:items-end lg:justify-between dark:border-gray-800">
                    <div>
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Historial contable
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Movimientos inmutables del ledger, ordenados del más reciente al más
                            antiguo.
                        </p>
                    </div>
                    <form onSubmit={apply} className="flex flex-wrap gap-2">
                        <label className="w-full sm:w-44">
                            <span className="label">Movimiento</span>
                            <select
                                className="input"
                                value={movement}
                                onChange={(event) =>
                                    setMovement(event.target.value as typeof filters.movement)
                                }
                            >
                                {options.movements.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <label className="w-full sm:w-36">
                            <span className="label">Desde</span>
                            <input
                                type="date"
                                className="input"
                                value={dateFrom}
                                max={dateTo || undefined}
                                onChange={(event) => setDateFrom(event.target.value)}
                            />
                        </label>
                        <label className="w-full sm:w-36">
                            <span className="label">Hasta</span>
                            <input
                                type="date"
                                className="input"
                                value={dateTo}
                                min={dateFrom || undefined}
                                onChange={(event) => setDateTo(event.target.value)}
                            />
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

                {history.data.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title="Sin movimientos"
                            description="No hay movimientos que coincidan con los filtros seleccionados."
                            compact
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[840px]">
                                <caption className="sr-only">Movimientos del ledger</caption>
                                <thead className="table-head">
                                    <tr>
                                        <th scope="col" className="px-5 py-4">
                                            Fecha
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Movimiento
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Descripción
                                        </th>
                                        <th scope="col" className="px-5 py-4 text-right">
                                            Abono
                                        </th>
                                        <th scope="col" className="px-5 py-4 text-right">
                                            Cargo
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {history.data.map((item, index) => (
                                        <tr className="table-row" key={`${item.date}-${index}`}>
                                            <td className="table-cell">{item.date}</td>
                                            <td className="table-cell">{item.type}</td>
                                            <td className="table-cell">{item.description}</td>
                                            <td className="table-cell text-right tabular-nums">
                                                {formatPoints(item.credited_points)}
                                            </td>
                                            <td className="table-cell text-right tabular-nums">
                                                {formatPoints(item.debited_points)}
                                            </td>
                                            <td className="table-cell">
                                                <StatusBadge tone={toneForMovement(item)}>
                                                    {item.status}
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
                current_page={history.current_page}
                last_page={history.last_page}
                from={history.from}
                to={history.to}
                total={history.total}
                urlFor={pageUrl}
            />
        </AppLayout>
    );
}
