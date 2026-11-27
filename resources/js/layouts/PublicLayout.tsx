import SiteFooter from '@/components/layout/SiteFooter';
import SiteHeader from '@/components/layout/SiteHeader';
import type { PropsWithChildren } from 'react';

export default function PublicLayout({ children }: PropsWithChildren) {
    return (
        <div className="min-h-screen bg-[#F9FAFB] dark:bg-[#101828]">
            <a href="#contenido" className="skip-link">
                Saltar al contenido
            </a>

            <SiteHeader />

            <main id="contenido" className="min-h-[calc(100vh-8rem)]">
                {children}
            </main>

            <SiteFooter />
        </div>
    );
}
