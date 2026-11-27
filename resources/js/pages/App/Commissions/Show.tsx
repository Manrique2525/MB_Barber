import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { CommissionShowProps, SharedProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

export default function CommissionsShow({ rule, history, can_update }: CommissionShowProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/commissions`;

    const details = [
        {
            label: 'Aplicación',
            value: rule.target_type === 'barber' ? 'Por barbero' : 'Por servicio',
        },
        {
            label: rule.barber ? 'Barbero' : rule.service ? 'Servicio' : 'Destino',
            value: rule.barber?.full_name ?? rule.service?.name ?? rule.target_label,
        },
        {
            label: 'Tipo de comisión',
            value: rule.calculation_type === 'fixed' ? 'Importe fijo' : 'Porcentual',
        },
        { label: 'Valor configurado', value: rule.value_display },
    ];

    return (
        <AppLayout>
            <Head title="Detalle de la regla de comisión" />
            <PageHeader
                eyebrow="Comisiones"
                title={rule.target_label}
                description="Detalle de la regla y trazabilidad de los cambios registrados."
                actions={
                    can_update ? (
                        <ButtonLink href={`${base}/${rule.public_id}/edit`}>
                            Editar regla
                        </ButtonLink>
                    ) : undefined
                }
            />

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header flex items-center justify-between border-b border-gray-200 dark:border-gray-800">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Configuración
                    </h2>
                    <StatusBadge active={rule.is_active} />
                </div>
                <div className="card-body grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
                    {details.map((detail) => (
                        <div key={detail.label}>
                            <p className="text-xs font-medium tracking-[0.04em] text-gray-500 uppercase dark:text-gray-400">
                                {detail.label}
                            </p>
                            <p className="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">
                                {detail.value}
                            </p>
                        </div>
                    ))}
                </div>
                <div className="card-footer border-t border-gray-200 px-5 py-4 sm:px-6">
                    <p className="text-sm text-gray-500 dark:text-gray-400">
                        El cálculo y la prioridad de la regla continúan sujetos a las decisiones
                        D-04 y D-05. Este detalle no modifica operaciones históricas.
                    </p>
                    <Link href={base} className="btn-secondary mt-3">
                        Volver al listado
                    </Link>
                </div>
            </section>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Historial de cambios
                    </h2>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Últimos 10 eventos disponibles en la auditoría de la organización.
                    </p>
                </div>
                {history.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title="Sin cambios registrados"
                            description="Todavía no hay eventos de auditoría para esta regla."
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[640px]">
                                <caption className="sr-only">
                                    Historial de cambios de la regla
                                </caption>
                                <thead className="table-head">
                                    <tr>
                                        <th scope="col" className="px-5 py-4">
                                            Evento
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Responsable
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Resultado
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Fecha
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {history.map((event, index) => (
                                        <tr className="table-row" key={`${event.action}-${index}`}>
                                            <td className="table-cell font-medium">
                                                {event.action_label}
                                            </td>
                                            <td className="table-cell">{event.user ?? '—'}</td>
                                            <td className="table-cell">{event.result}</td>
                                            <td className="table-cell whitespace-nowrap text-gray-500 dark:text-gray-400">
                                                {event.created_at ?? '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </section>
        </AppLayout>
    );
}
