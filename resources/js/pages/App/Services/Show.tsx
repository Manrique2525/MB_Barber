import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ServiceStatusToggle from '@/components/services/ServiceStatusToggle';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { ServiceShowProps, SharedProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';

export default function ServicesShow({ service, barbers, can_view_barbers }: ServiceShowProps) {
    const { tenant, permissions, flash } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/services`;
    const barbersBase = tenant === null ? '' : `/app/${tenant.slug}/barbers`;
    const canUpdate = permissions.includes('services.update');

    const details = [
        { label: 'Precio', value: service.price_display },
        { label: 'Impuesto', value: service.tax_included ? 'Incluido' : 'No incluido' },
        { label: 'Duración', value: formatDuration(service.duration_minutes) },
        { label: 'Buffer antes', value: `${service.buffer_before_minutes} min` },
        { label: 'Buffer después', value: `${service.buffer_after_minutes} min` },
        { label: 'Creado', value: formatDate(service.created_at) },
        { label: 'Actualizado', value: formatDate(service.updated_at) },
    ];

    return (
        <AppLayout>
            <Head title={service.name} />

            <PageHeader
                eyebrow="Catálogo"
                title={service.name}
                description="Detalle del servicio. Los cambios de estado no afectan reservaciones existentes."
                actions={
                    <div className="flex flex-wrap gap-2">
                        {canUpdate && (
                            <ButtonLink href={`${base}/${service.public_id}/edit`}>
                                Editar servicio
                            </ButtonLink>
                        )}
                        <Link href={base} className="btn-secondary">
                            Volver al catálogo
                        </Link>
                    </div>
                }
            />

            {flash?.error && (
                <p
                    className="tail-card mt-6 border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300"
                    role="alert"
                >
                    {flash.error}
                </p>
            )}

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <section className="tail-card p-5 sm:p-6 lg:col-span-2">
                    <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                        Información del servicio
                    </h2>

                    <dl className="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        {details.map((detail) => (
                            <div
                                className="rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-800"
                                key={detail.label}
                            >
                                <dt className="text-xs font-medium tracking-[0.04em] text-gray-500 uppercase dark:text-gray-400">
                                    {detail.label}
                                </dt>
                                <dd className="mt-1 text-sm font-medium text-gray-800 tabular-nums dark:text-white/90">
                                    {detail.value}
                                </dd>
                            </div>
                        ))}
                    </dl>

                    <div className="mt-6">
                        <h3 className="text-sm font-medium text-gray-800 dark:text-white/90">
                            Descripción
                        </h3>
                        <p className="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-400">
                            {service.description ?? 'Sin descripción.'}
                        </p>
                    </div>
                </section>

                <section className="tail-card p-5 sm:p-6">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Estado
                        </h2>
                        <StatusBadge active={service.is_active} />
                    </div>

                    <p className="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-400">
                        Identificador público:{' '}
                        <span className="font-mono text-xs">{service.public_id}</span>
                    </p>

                    {canUpdate && (
                        <div className="mt-5">
                            <ServiceStatusToggle
                                href={`${base}/${service.public_id}/toggle`}
                                name={service.name}
                                isActive={service.is_active}
                            />
                        </div>
                    )}
                </section>
            </div>

            {can_view_barbers && (
                <section className="tail-card mt-6 overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Barberos asignados
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {barbers.length === 0
                                    ? 'Este servicio aún no tiene barberos asignados.'
                                    : `${barbers.length} ${barbers.length === 1 ? 'barbero puede' : 'barberos pueden'} realizar este servicio.`}
                            </p>
                        </div>
                    </div>
                    {barbers.length > 0 && (
                        <ul className="divide-y divide-gray-100 dark:divide-gray-800">
                            {barbers.map((barber) => (
                                <li
                                    key={barber.public_id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                                >
                                    <Link
                                        href={`${barbersBase}/${barber.public_id}`}
                                        className="font-medium text-gray-800 hover:underline dark:text-white/90"
                                    >
                                        {barber.full_name}
                                    </Link>
                                    <StatusBadge active={barber.is_active} />
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}
        </AppLayout>
    );
}

function formatDuration(minutes: number): string {
    if (minutes < 60) return `${minutes} min`;

    const hours = Math.floor(minutes / 60);
    const remaining = minutes % 60;

    return remaining === 0 ? `${hours} h` : `${hours} h ${remaining} min`;
}

function formatDate(value: string | null): string {
    if (!value) return '—';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('es-MX', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}
