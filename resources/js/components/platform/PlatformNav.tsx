import NavIcon from '@/components/app/NavIcon';
import { Link } from '@inertiajs/react';
import type { PlatformNavItem } from './platformNavigation';
import { isPlatformNavItemActive } from './platformNavigation';

interface PlatformNavProps {
    items: PlatformNavItem[];
    current: string;
    label: string;
    onNavigate?: () => void;
}

export default function PlatformNav({ items, current, label, onNavigate }: PlatformNavProps) {
    return (
        <nav aria-label={label} className="flex flex-col gap-1">
            {items.map((item) => {
                const active = isPlatformNavItemActive(item, current);

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        onClick={onNavigate}
                        aria-current={active ? 'page' : undefined}
                        className={`group/menu-item nav-item ${active ? 'nav-item-active' : ''}`}
                    >
                        <NavIcon name={item.icon} className="nav-icon" />
                        <span className="truncate">{item.label}</span>
                    </Link>
                );
            })}
        </nav>
    );
}
