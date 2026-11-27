import LoyaltyProgramForm from '@/components/forms/LoyaltyProgramForm';
import PageHeader from '@/components/app/PageHeader';
import AppLayout from '@/layouts/AppLayout';
import type { LoyaltyProgramEditProps, SharedProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';

export default function LoyaltyProgramEdit({ program }: LoyaltyProgramEditProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/loyalty-programs`;

    return (
        <AppLayout>
            <Head title={`Editar ${program.name}`} />
            <PageHeader
                eyebrow="Programas de lealtad"
                title={`Editar ${program.name}`}
                description="Actualiza la identidad y el estado del programa. No se modifican movimientos ni saldos."
            />

            <div className="max-w-4xl">
                <LoyaltyProgramForm
                    program={program}
                    submitLabel="Guardar cambios"
                    cancelHref={`${base}/${program.public_id}`}
                />
            </div>
        </AppLayout>
    );
}
