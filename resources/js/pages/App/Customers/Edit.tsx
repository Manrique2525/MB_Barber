import PageHeader from '@/components/app/PageHeader';
import CustomerForm from '@/components/forms/CustomerForm';
import AppLayout from '@/layouts/AppLayout';
import type { CustomerEditProps, SharedProps } from '@/types';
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

export default function CustomerEdit({ customer }: CustomerEditProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/customers`;

    return (
        <AppLayout>
            <Head title={`Editar ${customer.full_name}`} />

            <PageHeader
                eyebrow="Operación"
                title={`Editar ${customer.full_name}`}
                description="Actualiza el perfil local. Los correos y teléfonos se vuelven a normalizar al guardar."
                actions={
                    <Link href={base} className="btn-quiet">
                        Volver
                    </Link>
                }
            />

            <div className={formCardClass}>
                <CustomerForm customer={customer} submitLabel="Guardar cambios" cancelHref={base} />
            </div>
        </AppLayout>
    );
}
