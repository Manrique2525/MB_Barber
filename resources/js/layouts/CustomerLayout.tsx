import FlashMessages from '@/components/app/FlashMessages';
import ThemeSelect from '@/components/ui/ThemeSelect';
import Wordmark from '@/components/ui/Wordmark';
import type { SharedProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

export default function CustomerLayout({ children }: PropsWithChildren) {
    const { customerAuth } = usePage<SharedProps>().props;

    return (
        <div className="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-white/90">
            <header className="border-b border-gray-200 bg-white/90 backdrop-blur dark:border-gray-800 dark:bg-gray-900/80">
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-8">
                    <Wordmark href="/mi-cuenta" variant="sidebar" ariaLabel="Ir a mi cuenta" />
                    <div className="flex items-center gap-3">
                        <ThemeSelect />
                        {customerAuth !== null && customerAuth !== undefined && (
                            <>
                                <span className="hidden text-sm text-gray-500 sm:inline dark:text-gray-400">
                                    {customerAuth.name}
                                </span>
                                <button
                                    type="button"
                                    className="btn-quiet"
                                    onClick={() => router.post('/mi-cuenta/logout')}
                                >
                                    Salir
                                </button>
                            </>
                        )}
                    </div>
                </div>
            </header>

            <main className="mx-auto w-full max-w-6xl px-5 py-8 sm:px-8">
                <div className="mb-6">
                    <FlashMessages />
                </div>
                {children}
            </main>

            <footer className="mx-auto w-full max-w-6xl px-5 pb-8 text-xs text-gray-500 sm:px-8 dark:text-gray-500">
                <Link href="/" className="hover:text-brand-600 dark:hover:text-brand-400">
                    Volver al inicio
                </Link>
            </footer>
        </div>
    );
}
