interface DistributionRow {
    label: string;
    value: number;
    detail?: string;
    tone?: 'primary' | 'success' | 'warning' | 'danger' | 'neutral';
}

interface DistributionChartProps {
    rows: DistributionRow[];
    unit?: string;
}

const toneClasses: Record<NonNullable<DistributionRow['tone']>, string> = {
    primary: 'bg-brand-500',
    success: 'bg-green-500',
    warning: 'bg-orange-500',
    danger: 'bg-red-500',
    neutral: 'bg-gray-400',
};

const formatNumber = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function DistributionChart({ rows, unit = 'pts' }: DistributionChartProps) {
    if (rows.length === 0) {
        return null;
    }

    const max = Math.max(1, ...rows.map((row) => row.value));

    return (
        <div className="space-y-4">
            {rows.map((row, index) => (
                <div key={`${row.label}-${index}`}>
                    <div className="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                        <span className="truncate font-medium text-gray-700 dark:text-gray-200">
                            {row.label}
                        </span>
                        <span className="shrink-0 text-gray-500 tabular-nums dark:text-gray-400">
                            {formatNumber(row.value)} {unit}
                        </span>
                    </div>
                    <div className="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                        <div
                            className={`h-full rounded-full ${toneClasses[row.tone ?? 'primary']}`}
                            style={{
                                width: `${Math.max(row.value > 0 ? 3 : 0, (row.value / max) * 100)}%`,
                            }}
                        />
                    </div>
                    {row.detail && (
                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {row.detail}
                        </p>
                    )}
                </div>
            ))}
        </div>
    );
}
