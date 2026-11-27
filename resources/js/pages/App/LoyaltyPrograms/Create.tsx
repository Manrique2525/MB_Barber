import LoyaltyProgramForm from '@/components/forms/LoyaltyProgramForm';
import PageHeader from '@/components/app/PageHeader';
import AppLayout from '@/layouts/AppLayout';
import type { SharedProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';

export default function LoyaltyProgramCreate() {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/loyalty-programs`;

    return (
        <AppLayout>
            <Head title="Nuevo programa de lealtad" />
            <PageHeader
                eyebrow="Programas de lealtad"
                title="Nuevo programa"
                description="Registra un programa por organización sin activar reglas comerciales pendientes."
            />

            <div className="max-w-4xl">
                <LoyaltyProgramForm submitLabel="Crear programa" cancelHref={base} />
            </div>
        </AppLayout>
    );
}
