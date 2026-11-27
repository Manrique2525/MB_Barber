import EmptyState from '@/components/app/EmptyState';
import type { CustomerLoyaltyPayload } from '@/types';

interface LoyaltyOverviewProps {
    loyalty: CustomerLoyaltyPayload;
}

const formatter = new Intl.NumberFormat('es-MX');

function StateNotice({ loyalty }: LoyaltyOverviewProps) {
    if (loyalty.status === 'no_card') {
        return (
            <EmptyState
                title="Aún no tienes tarjeta de lealtad"
                description={loyalty.notice}
                compact
            />
        );
    }

    if (loyalty.status === 'no_account') {
        return (
            <EmptyState
                title="Tu tarjeta aún no tiene cuenta de puntos"
                description={loyalty.notice}
                compact
            />
        );
    }

    if (loyalty.status === 'unavailable' || loyalty.summary === null || loyalty.program === null) {
        return (
            <EmptyState
                title="Datos temporalmente no disponibles"
                description={loyalty.notice}
                compact
            />
        );
    }

    return null;
}

export default function LoyaltyOverview({ loyalty }: LoyaltyOverviewProps) {
    const hasNotice =
        loyalty.status === 'no_card' ||
        loyalty.status === 'no_account' ||
        loyalty.status === 'unavailable' ||
        loyalty.summary === null ||
        loyalty.program === null;

    if (hasNotice) {
        return (
            <section className="tail-card overflow-hidden">
                <StateNotice loyalty={loyalty} />
            </section>
        );
    }

    const { program, summary } = loyalty;

    if (program === null || summary === null) {
        return null;
    }

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <p className="text-xs tracking-[0.12em] text-brand-600 uppercase dark:text-brand-400">
                        Programa de lealtad
                    </p>
                    <h3 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                        {program.name}
                    </h3>
                </div>
                {!program.active && (
                    <span className="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                        Programa desactivado
                    </span>
                )}
            </div>
            <div className="card-body p-5 sm:p-6">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="rounded-2xl border border-brand-200 bg-brand-50 p-4 dark:border-brand-500/30 dark:bg-brand-500/10">
                        <p className="text-xs text-brand-700 dark:text-brand-300">
                            Saldo disponible
                        </p>
                        <p className="mt-2 text-2xl font-semibold text-brand-800 tabular-nums dark:text-brand-200">
                            {formatter.format(summary.available_points)}
                        </p>
                        <p className="mt-1 text-xs text-brand-700 dark:text-brand-300">
                            {summary.available_points > 0
                                ? 'Puntos listos para consultarse'
                                : 'Sin saldo disponible'}
                        </p>
                    </div>
                    <div className="rounded-2xl border border-gray-200 p-4 dark:border-gray-800">
                        <p className="text-xs text-gray-500 dark:text-gray-400">
                            Próximos a vencer
                        </p>
                        <p className="mt-2 text-2xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                            {formatter.format(summary.expiring_points)}
                        </p>
                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {summary.nearest_expiration_date === null
                                ? 'Sin vencimientos registrados'
                                : `Fecha más próxima: ${summary.nearest_expiration_date}`}
                        </p>
                    </div>
                    <div className="rounded-2xl border border-gray-200 p-4 dark:border-gray-800">
                        <p className="text-xs text-gray-500 dark:text-gray-400">
                            Puntos acumulados
                        </p>
                        <p className="mt-2 text-2xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                            {formatter.format(summary.historical_points)}
                        </p>
                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Historial de la cuenta
                        </p>
                    </div>
                    <div className="rounded-2xl border border-gray-200 p-4 dark:border-gray-800">
                        <p className="text-xs text-gray-500 dark:text-gray-400">
                            Ajustes registrados
                        </p>
                        <p className="mt-2 text-lg font-semibold text-gray-800 tabular-nums dark:text-white/90">
                            {formatter.format(summary.expired_points)} vencidos
                        </p>
                        <p className="mt-1 text-lg font-semibold text-gray-800 tabular-nums dark:text-white/90">
                            {formatter.format(summary.reverted_points)} revertidos
                        </p>
                    </div>
                </div>
                <p className="mt-5 text-xs leading-5 text-gray-500 dark:text-gray-400">
                    {loyalty.notice}
                </p>
            </div>
        </section>
    );
}
