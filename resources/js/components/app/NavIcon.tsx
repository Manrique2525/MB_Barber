import type { ReactNode, SVGProps } from 'react';

export type NavIconName =
    | 'overview'
    | 'branches'
    | 'customers'
    | 'barbers'
    | 'services'
    | 'commissions'
    | 'loyalty'
    | 'availability'
    | 'control'
    | 'audit'
    | 'settings'
    | 'booking';

interface NavIconProps extends SVGProps<SVGSVGElement> {
    name: NavIconName;
}

const paths: Record<NavIconName, ReactNode> = {
    overview: (
        <>
            <rect x="3" y="3" width="7" height="7" rx="1.5" />
            <rect x="10" y="3" width="7" height="7" rx="1.5" />
            <rect x="3" y="10" width="7" height="7" rx="1.5" />
            <rect x="10" y="10" width="7" height="7" rx="1.5" />
        </>
    ),
    branches: (
        <>
            <path d="M4 9.5 5.5 4h9L16 9.5" />
            <path d="M4 9.5h12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z" />
            <path d="M8 18.5v-5h4v5" />
        </>
    ),
    customers: (
        <>
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 18c.5-3 2.5-4.5 5.5-4.5s5 1.5 5.5 4.5" />
            <path d="M15 5.5a2.5 2.5 0 0 1 0 5" />
            <path d="M15.5 14c2 .6 3.2 2 3.5 4" />
        </>
    ),
    barbers: (
        <>
            <circle cx="6" cy="6" r="2" />
            <circle cx="6" cy="14" r="2" />
            <path d="m8 7.5 8 8" />
            <path d="m8 12.5 8-8" />
        </>
    ),
    services: (
        <>
            <path d="M4 6h12" />
            <path d="M4 10h12" />
            <path d="M4 14h8" />
            <circle cx="16" cy="14" r="2" />
        </>
    ),
    commissions: (
        <>
            <circle cx="10" cy="10" r="6.5" />
            <path d="M12.2 7.2c-.6-.8-1.4-1.2-2.4-1.2-1.5 0-2.5.8-2.5 1.9 0 2.8 5 1.2 5 4 0 1.2-1.1 2.1-2.7 2.1-1.1 0-2.1-.4-2.8-1.3" />
            <path d="M10 4.5v11" />
        </>
    ),
    loyalty: (
        <>
            <rect x="3" y="4" width="14" height="12" rx="2" />
            <path d="M6 8h8" />
            <path d="M6 11h5" />
            <circle cx="14.5" cy="12.5" r="1.5" />
        </>
    ),
    availability: (
        <>
            <circle cx="10" cy="10" r="6.5" />
            <path d="M10 6.5V10l2.5 1.5" />
            <path d="M15 15.5 18.5 19" />
        </>
    ),
    control: (
        <>
            <rect x="3" y="4" width="14" height="12" rx="2" />
            <path d="M7 2.5v3" />
            <path d="M13 2.5v3" />
            <path d="M3 8h14" />
            <path d="m7 12 1.5 1.5L13 9" />
        </>
    ),
    audit: (
        <>
            <path d="M10 3 16 5.5v5c0 4-2.5 6.2-6 7.5-3.5-1.3-6-3.5-6-7.5v-5z" />
            <path d="m7.5 10 1.8 1.8 3.4-3.6" />
        </>
    ),
    booking: (
        <>
            <rect x="3.5" y="5" width="13" height="11" rx="2" />
            <path d="M7 3v4" />
            <path d="M13 3v4" />
            <path d="M3.5 9h13" />
        </>
    ),
    settings: (
        <>
            <circle cx="10" cy="10" r="2.5" />
            <path d="M10 3v2" />
            <path d="M10 15v2" />
            <path d="M3 10h2" />
            <path d="M15 10h2" />
            <path d="m5.2 5.2 1.4 1.4" />
            <path d="m13.4 13.4 1.4 1.4" />
            <path d="m14.8 5.2-1.4 1.4" />
            <path d="m6.6 13.4-1.4 1.4" />
        </>
    ),
};

export default function NavIcon({ name, className = '', ...props }: NavIconProps) {
    return (
        <svg
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.75"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className={`size-5 shrink-0 transition-colors ${className}`}
            {...props}
        >
            {paths[name]}
        </svg>
    );
}
