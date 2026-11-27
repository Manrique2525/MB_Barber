import { Link } from '@inertiajs/react';
import type { PlatformBreadcrumbItem } from './platformNavigation';

interface PlatformBreadcrumbsProps {
    items: PlatformBreadcrumbItem[];
    className?: string;
}

export default function PlatformBreadcrumbs({ items, className = '' }: PlatformBreadcrumbsProps) {
    return (
        <nav aria-label="Ruta de navegación" className={`mb-5 ${className}`}>
            <ol className="flex flex-wrap items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                {items.map((item, index) => {
                    const isLast = index === items.length - 1;
                    const showLink = Boolean(item.href) && !isLast;

                    return (
                        <li key={`${item.label}-${index}`} className="flex items-center gap-2">
                            {showLink ? (
                                <Link
                                    href={item.href}
                                    className="hover:text-brand-600 dark:hover:text-brand-400"
                                >
                                    {item.label}
                                </Link>
                            ) : (
                                <span
                                    aria-current={isLast ? 'page' : undefined}
                                    className={
                                        isLast
                                            ? 'font-medium text-gray-700 dark:text-white/90'
                                            : undefined
                                    }
                                >
                                    {item.label}
                                </span>
                            )}
                            {!isLast && <span aria-hidden="true">/</span>}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
