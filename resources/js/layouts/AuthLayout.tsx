import ThemeSelect from '@/components/ui/ThemeSelect';
import Wordmark from '@/components/ui/Wordmark';
import type { PropsWithChildren } from 'react';

interface AuthLayoutProps extends PropsWithChildren {
    title: string;
    description?: string;
}

export default function AuthLayout({ title, description, children }: AuthLayoutProps) {
    return (
        <div className="min-h-screen bg-[#F9FAFB] dark:bg-[#101828]">
            <a href="#contenido" className="skip-link">
                Saltar al contenido
            </a>

            <header className="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
                <div className="site-container flex h-16 items-center justify-between gap-4">
                    <Wordmark />
                    <ThemeSelect />
                </div>
            </header>

            <main
                id="contenido"
                className="site-container flex min-h-[calc(100vh-4rem)] items-start justify-center py-8 sm:py-12"
            >
                <div className="w-full max-w-[520px] rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-sm sm:p-8 dark:border-gray-800 dark:bg-white/3">
                    <div className="mb-6">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            Acceso
                        </p>
                        <h1 className="mt-2 text-title-lg font-semibold text-gray-800 dark:text-white/90">
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                                {description}
                            </p>
                        )}
                    </div>

                    {children}

                    <div className="mt-8 border-t border-gray-200 pt-5 text-center text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
                        Uso interno · MB Barber
                    </div>
                </div>
            </main>
        </div>
    );
}
