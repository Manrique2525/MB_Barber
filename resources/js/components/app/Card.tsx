import type { ReactNode } from 'react';

interface CardProps {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    footer?: ReactNode;
    className?: string;
    bodyClassName?: string;
}

export default function Card({
    title,
    actions,
    children,
    footer,
    className = '',
    bodyClassName = '',
}: CardProps) {
    return (
        <section className={`tail-card overflow-hidden ${className}`}>
            {(title || actions) && (
                <div className="card-header">
                    {title && (
                        <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            {title}
                        </h2>
                    )}
                    {actions && (
                        <div className="flex shrink-0 items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                            {actions}
                        </div>
                    )}
                </div>
            )}
            <div className={`card-body ${bodyClassName}`}>{children}</div>
            {footer && <div className="card-footer">{footer}</div>}
        </section>
    );
}
