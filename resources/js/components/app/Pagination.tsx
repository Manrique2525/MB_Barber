import { Link } from '@inertiajs/react';

interface PaginationProps {
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    urlFor: (page: number) => string;
}

function Chevron({ direction }: { direction: 'left' | 'right' }) {
    return (
        <svg
            viewBox="0 0 20 20"
            className="size-4"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d={direction === 'left' ? 'm12.5 15-5-5 5-5' : 'm7.5 5 5 5-5 5'} />
        </svg>
    );
}

export default function Pagination({
    current_page,
    last_page,
    from,
    to,
    total,
    urlFor,
}: PaginationProps) {
    if (last_page <= 1) {
        return null;
    }

    const pages = Array.from({ length: Math.min(last_page, 7) }, (_, index) => index + 1);

    return (
        <nav
            className="mt-6 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-800"
            aria-label="Paginación"
        >
            <p className="text-sm text-gray-500 tabular-nums dark:text-gray-400">
                {from ?? 0}–{to ?? 0} de {total}
            </p>
            <div className="flex items-center justify-between gap-2 sm:justify-end sm:gap-1.5">
                <span className="text-sm text-gray-500 tabular-nums sm:hidden dark:text-gray-400">
                    {current_page}/{last_page}
                </span>
                {current_page > 1 ? (
                    <Link
                        href={urlFor(current_page - 1)}
                        className="btn-secondary size-9 px-0"
                        preserveScroll
                        aria-label="Página anterior"
                    >
                        <Chevron direction="left" />
                    </Link>
                ) : (
                    <span className="btn-secondary size-9 px-0 opacity-40" aria-hidden="true">
                        <Chevron direction="left" />
                    </span>
                )}
                <div className="hidden items-center gap-1.5 sm:flex">
                    {pages.map((page) => (
                        <Link
                            key={page}
                            href={urlFor(page)}
                            preserveScroll
                            aria-current={page === current_page ? 'page' : undefined}
                            className={`inline-flex size-9 items-center justify-center rounded-lg text-sm font-medium transition ${
                                page === current_page
                                    ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                                    : 'text-gray-700 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5'
                            }`}
                        >
                            {page}
                        </Link>
                    ))}
                    {last_page > 7 && (
                        <span className="px-1 text-gray-500 dark:text-gray-400">…</span>
                    )}
                </div>
                {current_page < last_page ? (
                    <Link
                        href={urlFor(current_page + 1)}
                        className="btn-secondary size-9 px-0"
                        preserveScroll
                        aria-label="Página siguiente"
                    >
                        <Chevron direction="right" />
                    </Link>
                ) : (
                    <span className="btn-secondary size-9 px-0 opacity-40" aria-hidden="true">
                        <Chevron direction="right" />
                    </span>
                )}
            </div>
        </nav>
    );
}
