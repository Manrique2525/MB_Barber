import type { CheckState } from '@/types';

interface StatusCardProps {
    label: string;
    value: string;
    detail: string;
    state?: CheckState;
}

export default function StatusCard({ label, value, detail, state = 'ok' }: StatusCardProps) {
    return (
        <article className="tail-card overflow-hidden p-5 shadow-theme-sm sm:p-6">
            <div className="flex items-start justify-between gap-3">
                <p className="text-sm leading-6 font-medium text-gray-500 dark:text-gray-400">
                    {label}
                </p>
                <span
                    aria-hidden="true"
                    className={`mt-1 size-2 rounded-full ${
                        state === 'ok'
                            ? 'bg-green-500 ring-4 ring-green-50 dark:ring-green-500/15'
                            : 'bg-orange-500 ring-4 ring-orange-50 dark:ring-orange-500/15'
                    }`}
                />
            </div>
            <p className="mt-3 text-[1.375rem] leading-7 font-semibold text-gray-800 tabular-nums dark:text-white/90">
                {value}
            </p>
            <p className="mt-1.5 text-sm leading-5 text-gray-500 dark:text-gray-400">{detail}</p>
        </article>
    );
}
