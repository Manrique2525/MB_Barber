import type { ReactNode } from 'react';

interface TechCardProps {
    index: string;
    title: string;
    children: ReactNode;
}

export default function TechCard({ index, title, children }: TechCardProps) {
    return (
        <article className="tail-card overflow-hidden p-5 shadow-theme-sm transition-shadow hover:shadow-theme-lg sm:p-6">
            <p className="text-xs leading-4 font-medium tracking-[0.06em] text-brand-600 uppercase dark:text-brand-400">
                {index}
            </p>
            <h3 className="mt-3 text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                {title}
            </h3>
            <p className="mt-1.5 text-sm leading-6 text-gray-500 dark:text-gray-400">{children}</p>
        </article>
    );
}
