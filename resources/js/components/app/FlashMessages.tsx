import { isFlashAnnounced } from '@/services/alerts';
import type { SharedProps } from '@/types';
import { usePage } from '@inertiajs/react';

export default function FlashMessages() {
    const { flash } = usePage<SharedProps>().props;
    const showSuccess = Boolean(flash.success && !isFlashAnnounced(flash.success));
    const showError = Boolean(flash.error && !isFlashAnnounced(flash.error));

    if (!showSuccess && !showError) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3">
            {flash.success && showSuccess && (
                <div
                    className="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 p-4 text-sm leading-6 text-green-700 shadow-theme-xs dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-400"
                    role="status"
                >
                    <span
                        aria-hidden="true"
                        className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-300"
                    >
                        <svg viewBox="0 0 20 20" fill="none" className="size-3">
                            <path
                                d="m4.5 10.5 3.25 3.25L15.5 6"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />
                        </svg>
                    </span>
                    <span>{flash.success}</span>
                </div>
            )}
            {flash.error && showError && (
                <div
                    className="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-6 text-red-700 shadow-theme-xs dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400"
                    role="alert"
                >
                    <span
                        aria-hidden="true"
                        className="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300"
                    >
                        <svg viewBox="0 0 20 20" fill="none" className="size-3">
                            <path
                                d="M10 5.5v5.25M10 14h.01"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                            />
                        </svg>
                    </span>
                    <span>{flash.error}</span>
                </div>
            )}
        </div>
    );
}
