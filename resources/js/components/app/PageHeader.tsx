import type { ReactNode } from 'react';

interface PageHeaderProps {
    title: string;
    eyebrow?: string;
    description?: string;
    actions?: ReactNode;
}

export default function PageHeader({ title, eyebrow, description, actions }: PageHeaderProps) {
    return (
        <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0">
                {eyebrow && <p className="eyebrow">{eyebrow}</p>}
                <h1 className="page-title mt-1">{title}</h1>
                {description && (
                    <p className="mt-2 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                        {description}
                    </p>
                )}
            </div>
            {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}
