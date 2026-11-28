import type { LoyaltyAnalyticsSeriesPoint } from '@/types';

interface TrendChartProps {
    points: LoyaltyAnalyticsSeriesPoint[];
}

const formatPoints = (value: number) => new Intl.NumberFormat('es-ES').format(value);

export default function TrendChart({ points }: TrendChartProps) {
    if (points.length === 0) {
        return null;
    }

    const width = 640;
    const height = 210;
    const padding = { top: 18, right: 18, bottom: 34, left: 44 };
    const innerWidth = width - padding.left - padding.right;
    const innerHeight = height - padding.top - padding.bottom;
    const max = Math.max(
        1,
        ...points.flatMap((point) => [point.earned_points, point.expired_points]),
    );
    const x = (index: number) =>
        points.length === 1
            ? padding.left + innerWidth / 2
            : padding.left + (index * innerWidth) / (points.length - 1);
    const y = (value: number) => padding.top + innerHeight - (value / max) * innerHeight;
    const line = (key: 'earned_points' | 'expired_points') =>
        points.map((point, index) => `${x(index)},${y(point[key])}`).join(' ');
    const shownLabels = points.filter(
        (_, index) =>
            index === 0 || index === points.length - 1 || index === Math.floor(points.length / 2),
    );

    return (
        <div>
            <div className="mb-3 flex flex-wrap items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                <span className="inline-flex items-center gap-2">
                    <span className="size-2.5 rounded-full bg-brand-500" />
                    Puntos devengados
                </span>
                <span className="inline-flex items-center gap-2">
                    <span className="size-2.5 rounded-full bg-orange-500" />
                    Puntos vencidos
                </span>
                <span>Máximo: {formatPoints(max)} pts</span>
            </div>
            <svg
                viewBox={`0 0 ${width} ${height}`}
                className="h-56 w-full"
                role="img"
                aria-label="Evolución temporal de puntos devengados y vencidos"
            >
                {[0, 0.5, 1].map((ratio) => (
                    <line
                        key={ratio}
                        x1={padding.left}
                        x2={width - padding.right}
                        y1={padding.top + innerHeight * ratio}
                        y2={padding.top + innerHeight * ratio}
                        className="stroke-gray-200 dark:stroke-gray-700"
                        strokeWidth="1"
                        strokeDasharray="4 4"
                    />
                ))}
                <polyline
                    points={line('earned_points')}
                    fill="none"
                    className="stroke-brand-500"
                    strokeWidth="3"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
                <polyline
                    points={line('expired_points')}
                    fill="none"
                    className="stroke-orange-500"
                    strokeWidth="3"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
                {points.map((point, index) => (
                    <circle
                        key={point.key}
                        cx={x(index)}
                        cy={y(point.earned_points)}
                        r="3.5"
                        className="fill-brand-500"
                    />
                ))}
                {shownLabels.map((point) => {
                    const index = points.findIndex((item) => item.key === point.key);

                    return (
                        <text
                            key={`label-${point.key}`}
                            x={x(index)}
                            y={height - 10}
                            textAnchor="middle"
                            className="fill-gray-500 text-[10px] dark:fill-gray-400"
                        >
                            {point.label}
                        </text>
                    );
                })}
            </svg>
        </div>
    );
}
