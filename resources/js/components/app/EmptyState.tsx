import type { ReactNode } from 'react';

interface EmptyStateProps {
    title: string;
    description?: string;
    action?: ReactNode;
    compact?: boolean;
}

export default function EmptyState({
    title,
    description,
    action,
    compact = false,
}: EmptyStateProps) {
    return (
        <div className={compact ? 'px-4 py-8 text-center' : 'empty-state'}>
            <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-white/90">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.6"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="size-6"
                    aria-hidden="true"
                >
                    <path d="M4 7h16M4 12h10M4 17h6" />
                </svg>
            </div>
            <p className="mt-3 text-base font-semibold text-gray-800 dark:text-white/90">{title}</p>
            {description && (
                <p className="mx-auto mt-1 max-w-md text-sm leading-6 text-gray-500 dark:text-gray-400">
                    {description}
                </p>
            )}
            {action && <div className="mt-4 flex flex-wrap justify-center gap-2">{action}</div>}
        </div>
    );
}
