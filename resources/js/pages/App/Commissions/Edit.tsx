import PageHeader from '@/components/app/PageHeader';
import CommissionRuleForm from '@/components/forms/CommissionRuleForm';
import AppLayout from '@/layouts/AppLayout';
import type { CommissionEditProps, SharedProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';

export default function CommissionsEdit({ rule, options }: CommissionEditProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/commissions`;

    return (
        <AppLayout>
            <Head title="Editar regla de comisión" />
            <PageHeader
                eyebrow="Comisiones"
                title="Editar regla"
                description="Actualiza la configuración de la regla sin modificar comisiones históricas."
            />
            <div className="mt-6">
                <CommissionRuleForm
                    rule={rule}
                    options={options}
                    submitLabel="Guardar cambios"
                    cancelHref={base}
                />
            </div>
        </AppLayout>
    );
}
