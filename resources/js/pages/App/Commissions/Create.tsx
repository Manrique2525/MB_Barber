import PageHeader from '@/components/app/PageHeader';
import CommissionRuleForm from '@/components/forms/CommissionRuleForm';
import AppLayout from '@/layouts/AppLayout';
import type { CommissionCreateProps, SharedProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';

export default function CommissionsCreate({ options }: CommissionCreateProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/commissions`;

    return (
        <AppLayout>
            <Head title="Nueva regla de comisión" />
            <PageHeader
                eyebrow="Comisiones"
                title="Nueva regla"
                description="Registra una comisión fija o porcentual por barbero o por servicio."
            />
            <div className="mt-6">
                <CommissionRuleForm options={options} submitLabel="Crear regla" cancelHref={base} />
            </div>
        </AppLayout>
    );
}
