import StatusBadge from '@/components/app/StatusBadge';
import type { AppointmentCareAction, AppointmentCareItem } from '@/types';
import { Link } from '@inertiajs/react';

const statusTone: Record<string, 'success' | 'warning' | 'danger' | 'info' | 'neutral'> = {
    pending: 'warning',
    confirmed: 'info',
    checked_in: 'warning',
    in_service: 'info',
    completed: 'success',
    cancelled: 'neutral',
    no_show: 'danger',
};

const formatPrice = (price: AppointmentCareItem['estimated_price']) =>
    `${price.currency} ${new Intl.NumberFormat('es-ES', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(price.minor / 100)}`;

export default function AppointmentLifecycleCard({ item }: { item: AppointmentCareItem }) {
    const enabledActions = item.actions.filter(
        (action): action is AppointmentCareAction & { href: string } =>
            action.enabled && action.href !== null,
    );
    const disabledActions = item.actions.filter((action) => !action.enabled);
    const services =
        item.services.length > 0
            ? item.services.map((service) => service.name).join(', ')
            : 'Sin servicios registrados';

    return (
        <li className="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p className="text-lg font-semibold text-gray-900 tabular-nums dark:text-white">
                        {item.time}–{item.end_time}
                    </p>
                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {item.date} · {item.timezone}
                        {item.timezone_origin === 'branch' ? ' (sucursal)' : ' (espacio)'}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <StatusBadge tone={statusTone[item.status] ?? 'neutral'}>
                        {item.status_label}
                    </StatusBadge>
                    <span className="text-xs text-gray-500 dark:text-gray-400">
                        {item.section_label}
                    </span>
                </div>
            </div>

            <p className="mt-3 text-sm font-medium text-gray-800 dark:text-gray-100">
                {item.customer?.display_name ?? 'Cita sin cliente asociado'}
            </p>
            <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">
                {item.barber?.name ?? 'Sin barbero asignado'} ·{' '}
                {item.branch?.name ?? 'Sin sucursal'} · {services}
            </p>
            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{item.reason}</p>

            {item.customer !== null && item.customer.email !== null && (
                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {item.customer.email}
                    {item.customer.phone ? ` · ${item.customer.phone}` : ''}
                </p>
            )}

            {item.pending_services.length > 0 && (
                <p className="mt-2 text-xs font-medium text-orange-700 dark:text-orange-300">
                    Pendientes: {item.pending_services.join(', ')}
                </p>
            )}

            {item.notes && (
                <p className="mt-2 text-sm whitespace-pre-wrap text-gray-600 dark:text-gray-300">
                    {item.notes}
                </p>
            )}

            <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Seguimiento registrado
                    </p>
                    {item.timeline.length === 0 ? (
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Sin marcas de estado registradas.
                        </p>
                    ) : (
                        <ul className="mt-2 space-y-1 text-sm text-gray-600 dark:text-gray-300">
                            {item.timeline.map((entry) => (
                                <li key={entry.key}>
                                    {entry.label} · {entry.date} {entry.time}
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
                <div>
                    <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Importe estimado
                    </p>
                    <p className="mt-2 text-sm font-medium text-gray-800 dark:text-gray-100">
                        {formatPrice(item.estimated_price)}
                    </p>
                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {item.estimated_price.notice}
                    </p>
                </div>
            </div>

            {item.cancellation_reason && (
                <p className="mt-3 text-sm text-gray-600 dark:text-gray-300">
                    Motivo de cancelación: {item.cancellation_reason}
                </p>
            )}

            <div className="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                <div className="flex flex-wrap gap-2">
                    {enabledActions.map((action) => (
                        <Link
                            key={action.key}
                            href={action.href}
                            className="btn-secondary px-3 py-1.5 text-xs"
                            preserveScroll
                        >
                            {action.label}
                        </Link>
                    ))}
                </div>

                {disabledActions.length > 0 && (
                    <details className="group mt-3">
                        <summary className="cursor-pointer text-xs font-medium text-gray-500 dark:text-gray-400">
                            {disabledActions.length} acciones no ejecutables · ver motivos
                        </summary>
                        <ul className="mt-2 grid grid-cols-1 gap-2 md:grid-cols-2">
                            {disabledActions.map((action) => (
                                <li
                                    key={action.key}
                                    className="rounded-lg bg-gray-50 px-3 py-2 text-xs dark:bg-gray-900/40"
                                >
                                    <span
                                        className="font-semibold text-gray-700 dark:text-gray-200"
                                        aria-disabled="true"
                                    >
                                        {action.label}
                                    </span>
                                    <span className="mt-1 block text-gray-500 dark:text-gray-400">
                                        {action.reason}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </details>
                )}
            </div>
        </li>
    );
}
