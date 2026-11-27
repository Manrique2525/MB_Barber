import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import type { CustomerLoyaltyPayload, CustomerLoyaltyMovement } from '@/types';

interface LoyaltyHistoryProps {
    loyalty: CustomerLoyaltyPayload;
}

const formatter = new Intl.NumberFormat('es-MX');

function pointsLabel(movement: CustomerLoyaltyMovement): string {
    if (movement.credited_points > 0) {
        return `+${formatter.format(movement.credited_points)}`;
    }

    if (movement.debited_points > 0) {
        return `-${formatter.format(movement.debited_points)}`;
    }

    return '0';
}

export default function LoyaltyHistory({ loyalty }: LoyaltyHistoryProps) {
    if (loyalty.summary === null) {
        return null;
    }

    const { history } = loyalty;

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <h3 className="text-base font-medium text-gray-800 dark:text-white/90">
                    Historial de movimientos
                </h3>
            </div>
            <div className="card-body p-5 sm:p-6">
                {history.data.length === 0 ? (
                    <EmptyState
                        title="Todavía no hay movimientos"
                        description="Cuando la barbería registre puntos en tu cuenta, podrás verlos aquí."
                        compact
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] text-left text-sm">
                            <thead>
                                <tr className="border-b border-gray-200 text-xs tracking-[0.04em] text-gray-500 uppercase dark:border-gray-800 dark:text-gray-400">
                                    <th className="py-3 pr-4 font-medium">Fecha</th>
                                    <th className="py-3 pr-4 font-medium">Movimiento</th>
                                    <th className="py-3 pr-4 font-medium">Descripción</th>
                                    <th className="py-3 pr-4 text-right font-medium">Puntos</th>
                                    <th className="py-3 font-medium">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                {history.data.map((movement, index) => (
                                    <tr
                                        key={`${movement.date}-${index}`}
                                        className="border-b border-gray-100 last:border-0 dark:border-gray-800/70"
                                    >
                                        <td className="py-3 pr-4 text-gray-500 tabular-nums dark:text-gray-400">
                                            {movement.date}
                                        </td>
                                        <td className="py-3 pr-4 font-medium text-gray-800 dark:text-white/90">
                                            {movement.type}
                                        </td>
                                        <td className="py-3 pr-4 text-gray-600 dark:text-gray-300">
                                            {movement.description}
                                        </td>
                                        <td
                                            className={`py-3 pr-4 text-right font-semibold tabular-nums ${
                                                movement.credited_points > 0
                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                    : 'text-gray-800 dark:text-white/90'
                                            }`}
                                        >
                                            {pointsLabel(movement)}
                                        </td>
                                        <td className="py-3 text-gray-500 capitalize dark:text-gray-400">
                                            {movement.status}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                <Pagination
                    current_page={history.current_page}
                    last_page={history.last_page}
                    from={history.from}
                    to={history.to}
                    total={history.total}
                    urlFor={(page) => `${window.location.pathname}?page=${page}`}
                />
            </div>
        </section>
    );
}
