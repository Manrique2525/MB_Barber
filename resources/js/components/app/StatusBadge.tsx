import type { ReactNode } from 'react';

type StatusTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral';

interface StatusBadgeProps {
    active?: boolean;
    activeLabel?: string;
    inactiveLabel?: string;
    tone?: StatusTone;
    children?: ReactNode;
}

const toneClasses: Record<StatusTone, string> = {
    success: 'status-success',
    warning: 'status-warning',
    danger: 'status-danger',
    info: 'status-info',
    neutral: 'status-neutral',
};

export default function StatusBadge({
    active,
    activeLabel = 'Activo',
    inactiveLabel = 'Inactivo',
    tone,
    children,
}: StatusBadgeProps) {
    const resolvedTone: StatusTone = tone ?? (active ? 'success' : 'neutral');
    const label = children ?? (active ? activeLabel : inactiveLabel);

    return <span className={`status-badge ${toneClasses[resolvedTone]}`}>{label}</span>;
}
