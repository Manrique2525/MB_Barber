import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';

type ButtonLinkVariant = 'primary' | 'secondary' | 'tertiary' | 'danger' | 'quiet';

type ButtonLinkProps = ComponentProps<typeof Link> & {
    children: ReactNode;
    variant?: ButtonLinkVariant;
    showArrow?: boolean;
};

const variants: Record<ButtonLinkVariant, string> = {
    primary: 'btn-primary',
    secondary: 'btn-secondary',
    tertiary: 'btn-tertiary',
    danger: 'btn-danger',
    quiet: 'btn-tertiary',
};

export default function ButtonLink({
    children,
    className = '',
    variant = 'primary',
    showArrow = false,
    ...props
}: ButtonLinkProps) {
    return (
        <Link {...props} className={`group ${variants[variant]} ${className}`}>
            {children}
            {showArrow && (
                <span
                    aria-hidden="true"
                    className="text-sm leading-none transition-transform duration-150 group-hover:translate-x-0.5"
                >
                    →
                </span>
            )}
        </Link>
    );
}
