import { Link } from '@inertiajs/react';

type WordmarkVariant = 'header' | 'sidebar' | 'compact' | 'footer';

interface WordmarkProps {
    href?: string;
    variant?: WordmarkVariant;
    ariaLabel?: string;
    className?: string;
}

const widthClasses: Record<WordmarkVariant, string> = {
    header: 'w-24 sm:w-28',
    sidebar: 'w-28',
    compact: 'w-14',
    footer: 'w-32',
};

export default function Wordmark({
    href = '/',
    variant = 'header',
    ariaLabel = 'MB Barber, ir al inicio',
    className = '',
}: WordmarkProps) {
    return (
        <Link
            href={href}
            className={`group inline-flex rounded-xl focus-visible:ring-3 focus-visible:ring-brand-500/20 ${className}`}
            aria-label={ariaLabel}
        >
            <span
                className={`block overflow-hidden rounded-lg bg-[#1D2025] ring-1 ring-black/10 transition group-hover:ring-brand-500/40 dark:ring-white/10 ${widthClasses[variant]}`}
            >
                <img
                    src="/images/brand/mb-barber-logo.jpg"
                    alt="MB Barber"
                    width={1408}
                    height={768}
                    decoding="async"
                    className="block h-auto w-full object-contain"
                />
            </span>
        </Link>
    );
}
