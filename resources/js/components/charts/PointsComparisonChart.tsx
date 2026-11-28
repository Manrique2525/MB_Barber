import type { LoyaltyAnalyticsComparison } from '@/types';

interface PointsComparisonChartProps {
    rows: LoyaltyAnalyticsComparison[];
}

const formatPoints = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function PointsComparisonChart({ rows }: PointsComparisonChartProps) {
    if (rows.length === 0) {
        return null;
    }

    const max = Math.max(1, ...rows.map((row) => row.value ?? 0));

    return (
        <div className="space-y-5">
            {rows.map((row, index) => (
                <div key={row.label}>
                    <div className="mb-2 flex flex-wrap items-baseline justify-between gap-2 text-sm">
                        <span className="font-medium text-gray-700 dark:text-gray-200">
                            {row.label}
                        </span>
                        <span className="text-gray-500 tabular-nums dark:text-gray-400">
                            {row.available
                                ? `${formatPoints(row.value ?? 0)} pts`
                                : 'No disponible · D-05 pendiente'}
                        </span>
                    </div>
                    <div className="h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                        {row.available ? (
                            <div
                                className={`h-full rounded-full ${
                                    index === 0
                                        ? 'bg-brand-500'
                                        : index === 1
                                          ? 'bg-orange-500'
                                          : 'bg-gray-400'
                                }`}
                                style={{
                                    width: `${Math.max(row.value ? 3 : 0, ((row.value ?? 0) / max) * 100)}%`,
                                }}
                            />
                        ) : (
                            <div className="flex h-full items-center justify-center border border-dashed border-gray-300 text-[10px] text-gray-500 dark:border-gray-600 dark:text-gray-400">
                                Sin fuente contable
                            </div>
                        )}
                    </div>
                </div>
            ))}
        </div>
    );
}
