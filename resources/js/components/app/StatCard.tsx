import type { ReactNode } from 'react';

interface StatCardProps {
    label: string;
    value: ReactNode;
    meta?: ReactNode;
    tone?: 'primary' | 'success' | 'warning' | 'danger' | 'neutral';
    status?: ReactNode;
    icon?: ReactNode;
    children?: ReactNode;
}

const toneClasses: Record<NonNullable<StatCardProps['tone']>, string> = {
    primary: 'text-brand-600 dark:text-brand-400',
    success: 'text-green-700 dark:text-green-400',
    warning: 'text-orange-700 dark:text-orange-400',
    danger: 'text-red-700 dark:text-red-400',
    neutral: 'text-gray-700 dark:text-gray-300',
};

export default function StatCard({
    label,
    value,
    meta,
    tone = 'neutral',
    status,
    icon,
    children,
}: StatCardProps) {
    return (
        <article className="stats-small">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="stats-small-label">{label}</p>
                    <p className={`stats-small-value mt-2 ${toneClasses[tone]}`}>{value}</p>
                </div>
                {icon && <span className="tail-metric-icon">{icon}</span>}
            </div>
            {(meta || status) && (
                <div className="flex flex-wrap items-center justify-between gap-2">
                    {meta && <p className="stats-small-meta">{meta}</p>}
                    {status}
                </div>
            )}
            {children && <div className="mt-1">{children}</div>}
        </article>
    );
}
