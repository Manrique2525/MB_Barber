import PageHeader from '@/components/app/PageHeader';
import ServiceForm from '@/components/forms/ServiceForm';
import AppLayout from '@/layouts/AppLayout';
import type { SharedProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

const formCardClass = [
    'tail-card mt-8 w-full max-w-5xl overflow-hidden',
    '[&>section]:rounded-none [&>section]:border-0 [&>section]:bg-transparent [&>section]:shadow-none',
    '[&_.card-header]:border-b [&_.card-header]:border-gray-200 [&_.card-header]:p-5 sm:[&_.card-header]:p-6 dark:[&_.card-header]:border-gray-800',
    '[&_.card-body]:p-5 sm:[&_.card-body]:p-6',
    '[&_.card-footer]:flex [&_.card-footer]:flex-wrap [&_.card-footer]:items-center [&_.card-footer]:gap-3 [&_.card-footer]:p-5 sm:[&_.card-footer]:p-6',
    '[&_.input]:rounded-[10px] [&_.input]:border-gray-300 [&_.input]:shadow-theme-xs [&_.input]:focus:border-brand-300 [&_.input]:focus:ring-3 [&_.input]:focus:ring-brand-500/20 dark:[&_.input]:border-gray-700',
    '[&_.textarea]:rounded-[10px] [&_.textarea]:border-gray-300 [&_.textarea]:shadow-theme-xs [&_.textarea]:focus:border-brand-300 [&_.textarea]:focus:ring-3 [&_.textarea]:focus:ring-brand-500/20 dark:[&_.textarea]:border-gray-700',
    '[&_form_button]:h-10 [&_form_a]:h-10',
].join(' ');

export default function ServiceCreate() {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/services`;
    const scale = tenant?.currency_scale ?? 2;

    return (
        <AppLayout>
            <Head title="Nuevo servicio" />

            <PageHeader
                eyebrow="Catálogo"
                title="Nuevo servicio"
                description={`El nombre debe ser único dentro de la organización. El precio usa ${scale} ${scale === 1 ? 'decimal' : 'decimales'} según la moneda configurada.`}
                actions={
                    <Link href={base} className="btn-quiet">
                        Volver
                    </Link>
                }
            />

            <div className={formCardClass}>
                <ServiceForm submitLabel="Crear servicio" cancelHref={base} />
            </div>
        </AppLayout>
    );
}
