import DeleteButton from '@/components/app/DeleteButton';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import BarberStatusToggle from '@/components/barbers/BarberStatusToggle';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { BarberShowProps, SharedProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';

export default function BarberShow({ barber, services }: BarberShowProps) {
    const { tenant, permissions, flash } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/barbers`;
    const canUpdate = permissions.includes('barbers.update');
    const canDelete = permissions.includes('barbers.delete');
    const canManageSchedules = permissions.includes('barber_schedules.manage');
    const canManageTimeOffs = permissions.includes('barber_time_offs.manage');

    return (
        <AppLayout>
            <Head title={barber.full_name} />

            <PageHeader
                eyebrow="Operación"
                title={barber.full_name}
                description="Perfil operativo del barbero. La desactivación no altera cuentas de acceso ni membresías."
                actions={
                    <div className="flex flex-wrap gap-2">
                        {canUpdate && (
                            <ButtonLink href={`${base}/${barber.public_id}/edit`}>
                                Editar
                            </ButtonLink>
                        )}
                        {canUpdate && (
                            <ButtonLink
                                href={`${base}/${barber.public_id}/services`}
                                variant="secondary"
                            >
                                Servicios
                            </ButtonLink>
                        )}
                        {canManageSchedules && (
                            <ButtonLink
                                href={`${base}/${barber.public_id}/schedules`}
                                variant="secondary"
                            >
                                Horarios
                            </ButtonLink>
                        )}
                        {canManageTimeOffs && (
                            <ButtonLink
                                href={`${base}/${barber.public_id}/time-offs`}
                                variant="secondary"
                            >
                                Ausencias
                            </ButtonLink>
                        )}
                        <ButtonLink href={base} variant="secondary">
                            Volver
                        </ButtonLink>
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

            <div className="mt-6 grid grid-cols-12 gap-4 md:gap-6">
                <section className="tail-card col-span-12 overflow-hidden xl:col-span-7">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Información general
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Datos del perfil
                            </p>
                        </div>
                    </div>
                    <div className="card-body">
                        <dl className="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500 dark:text-gray-400">Nombre</dt>
                                <dd className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                                    {barber.first_name}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500 dark:text-gray-400">
                                    Apellidos
                                </dt>
                                <dd className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                                    {barber.last_name}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500 dark:text-gray-400">
                                    Correo electrónico
                                </dt>
                                <dd className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                                    {barber.email ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500 dark:text-gray-400">
                                    Teléfono
                                </dt>
                                <dd className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                                    {barber.phone ?? '—'}
                                </dd>
                            </div>
                        </dl>
                        <div className="mt-5 border-t border-gray-200 pt-5 dark:border-gray-800">
                            <p className="text-sm text-gray-500 dark:text-gray-400">Estado</p>
                            <div className="mt-2">
                                <StatusBadge active={barber.is_active} />
                            </div>
                        </div>
                    </div>
                </section>

                <aside className="col-span-12 flex flex-col gap-4 md:gap-6 xl:col-span-5">
                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <div>
                                <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                    Estado del perfil
                                </h2>
                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    {services.length}{' '}
                                    {services.length === 1
                                        ? 'servicio asignado'
                                        : 'servicios asignados'}
                                </p>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="flex flex-wrap gap-2">
                                {canUpdate && (
                                    <BarberStatusToggle
                                        href={`${base}/${barber.public_id}/toggle`}
                                        name={barber.full_name}
                                        isActive={barber.is_active}
                                    />
                                )}
                                {canDelete && (
                                    <DeleteButton
                                        href={`${base}/${barber.public_id}`}
                                        label={barber.full_name}
                                        resource="barbero"
                                    />
                                )}
                            </div>
                        </div>
                    </section>

                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Servicios asignados
                            </h2>
                        </div>
                        <div className="card-body">
                            {services.length === 0 ? (
                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                    Este barbero aún no tiene servicios asignados.
                                </p>
                            ) : (
                                <ul className="flex flex-wrap gap-2">
                                    {services.map((service) => (
                                        <li
                                            key={service.public_id}
                                            className="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700 dark:border-gray-800 dark:text-gray-300"
                                        >
                                            <span>{service.name}</span>
                                            {!service.is_active && (
                                                <span className="ml-2 text-xs text-amber-600 dark:text-amber-400">
                                                    Inactivo
                                                </span>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </section>

                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Cuenta vinculada
                            </h2>
                        </div>
                        <div className="card-body">
                            {barber.user === null ? (
                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                    Este perfil no tiene una cuenta de usuario vinculada.
                                </p>
                            ) : (
                                <div>
                                    <p className="text-base font-medium text-gray-800 dark:text-white/90">
                                        {barber.user.name}
                                    </p>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        {barber.user.email}
                                    </p>
                                </div>
                            )}
                        </div>
                    </section>

                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Metadatos
                            </h2>
                        </div>
                        <div className="card-body">
                            <dl className="space-y-3 text-sm">
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-gray-500 dark:text-gray-400">Registrado</dt>
                                    <dd className="text-gray-800 dark:text-white/90">
                                        {formatDate(barber.created_at)}
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-gray-500 dark:text-gray-400">
                                        Actualizado
                                    </dt>
                                    <dd className="text-gray-800 dark:text-white/90">
                                        {formatDate(barber.updated_at)}
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-gray-500 dark:text-gray-400">
                                        Identificador
                                    </dt>
                                    <dd className="font-mono text-xs text-gray-800 dark:text-white/90">
                                        {barber.public_id}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </section>
                </aside>
            </div>
        </AppLayout>
    );
}

function formatDate(value: string | null): string {
    if (!value) return '—';

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '—';

    return new Intl.DateTimeFormat('es-MX', { dateStyle: 'medium' }).format(date);
}
