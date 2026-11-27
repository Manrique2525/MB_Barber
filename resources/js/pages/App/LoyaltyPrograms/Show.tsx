import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import { confirmAction } from '@/services/alerts';
import type { LoyaltyProgramShowProps, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';

export default function LoyaltyProgramShow({
    program,
    history,
    can_update,
}: LoyaltyProgramShowProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/loyalty-programs`;

    const details = [
        { label: 'Código', value: program.code },
        { label: 'Descripción', value: program.description ?? 'Sin descripción' },
        { label: 'Creado', value: program.created_at ?? '—' },
        { label: 'Actualizado', value: program.updated_at ?? '—' },
    ];

    const indicators = [
        { label: 'Cuentas creadas', value: program.accounts_count },
        { label: 'Tarjetas vinculadas', value: program.cards_count },
        { label: 'Movimientos registrados', value: program.ledger_entries_count },
    ];

    const pending = [
        { label: 'Relación con servicios', decision: 'D-08' },
        { label: 'Condiciones de participación', decision: 'D-15' },
        { label: 'Acumulación de puntos', decision: 'D-08' },
        { label: 'Redención de puntos', decision: 'D-08' },
        { label: 'Vigencia y vencimiento', decision: 'D-08' },
        { label: 'Promociones y descuentos', decision: 'D-09' },
        { label: 'Retención y eliminación de datos', decision: 'D-20' },
    ];

    const toggle = async () => {
        await confirmAction({
            title: program.is_active ? '¿Desactivar el programa?' : '¿Activar el programa?',
            description: 'Esta acción no modifica movimientos ni reglas de puntos.',
            confirmLabel: program.is_active ? 'Desactivar' : 'Activar',
            onConfirm: () => router.patch(`${base}/${program.public_id}/toggle`),
        });
    };

    return (
        <AppLayout>
            <Head title={`Programa ${program.name}`} />
            <PageHeader
                eyebrow="Programas de lealtad"
                title={program.name}
                description="Detalle de la configuración aprobada, indicadores reales y trazabilidad de cambios."
                actions={
                    can_update ? (
                        <>
                            <ButtonLink
                                href={`${base}/${program.public_id}/edit`}
                                variant="secondary"
                            >
                                Editar programa
                            </ButtonLink>
                            <button type="button" className="btn-secondary" onClick={toggle}>
                                {program.is_active ? 'Desactivar' : 'Activar'}
                            </button>
                            <DeleteButton
                                href={`${base}/${program.public_id}`}
                                label={program.name}
                                resource="programa"
                            />
                        </>
                    ) : undefined
                }
            />

            <section className="tail-card overflow-hidden">
                <div className="card-header flex items-center justify-between border-b border-gray-200 dark:border-gray-800">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Configuración
                    </h2>
                    <StatusBadge active={program.is_active} />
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
            </section>

            <section className="mt-6 grid gap-3 sm:grid-cols-3">
                {indicators.map((indicator) => (
                    <div className="stats-small" key={indicator.label}>
                        <p className="stats-small-label">{indicator.label}</p>
                        <p className="stats-small-value mt-2">{indicator.value}</p>
                    </div>
                ))}
            </section>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Configuración pendiente
                    </h2>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        No se muestran datos personales de clientes ni saldos calculados.
                    </p>
                </div>
                <div className="card-body p-0">
                    <div className="table-wrap">
                        <table className="w-full min-w-[560px]">
                            <caption className="sr-only">Reglas pendientes de decisión</caption>
                            <thead className="table-head">
                                <tr>
                                    <th scope="col" className="px-5 py-4">
                                        Ámbito
                                    </th>
                                    <th scope="col" className="px-5 py-4">
                                        Estado
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {pending.map((item) => (
                                    <tr className="table-row" key={item.label}>
                                        <td className="table-cell">{item.label}</td>
                                        <td className="table-cell whitespace-nowrap text-gray-500 dark:text-gray-400">
                                            Pendiente · {item.decision}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Historial de cambios
                    </h2>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Últimos 10 eventos de auditoría del programa.
                    </p>
                </div>
                {history.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title="Sin cambios registrados"
                            description="Todavía no hay eventos de auditoría para este programa."
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[640px]">
                                <caption className="sr-only">
                                    Historial de cambios del programa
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

            <Link href={base} className="btn-secondary mt-6">
                Volver al listado
            </Link>
        </AppLayout>
    );
}
