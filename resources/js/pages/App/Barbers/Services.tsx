import PageHeader from '@/components/app/PageHeader';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { BarberServicesProps, SharedProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function BarberServices({
    barber,
    services,
    assigned_service_ids,
}: BarberServicesProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/barbers`;
    const detailHref = `${base}/${barber.public_id}`;

    const form = useForm({
        services: assigned_service_ids,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.put(`${detailHref}/services`, { preserveScroll: true });
    };

    const toggleService = (publicId: string) => {
        const selected = form.data.services.includes(publicId)
            ? form.data.services.filter((id) => id !== publicId)
            : [...form.data.services, publicId];

        form.setData('services', selected);
    };

    return (
        <AppLayout>
            <Head title={`Servicios de ${barber.full_name}`} />

            <PageHeader
                eyebrow="Operación"
                title={`Servicios de ${barber.full_name}`}
                description="Define qué servicios puede realizar este barbero. La asignación es por organización; no modifica precios, duraciones ni comisiones."
                actions={
                    <ButtonLink href={detailHref} variant="secondary">
                        Volver al perfil
                    </ButtonLink>
                }
            />

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Catálogo asignable
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {form.data.services.length}{' '}
                            {form.data.services.length === 1
                                ? 'servicio seleccionado'
                                : 'servicios seleccionados'}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            className="btn-quiet px-3 py-1.5 text-xs"
                            onClick={() =>
                                form.setData(
                                    'services',
                                    services.map((service) => service.public_id),
                                )
                            }
                            disabled={form.processing}
                        >
                            Seleccionar todos
                        </button>
                        <button
                            type="button"
                            className="btn-quiet px-3 py-1.5 text-xs"
                            onClick={() => form.setData('services', [])}
                            disabled={form.processing}
                        >
                            Quitar todos
                        </button>
                    </div>
                </div>

                <form onSubmit={submit} aria-busy={form.processing}>
                    <div className="card-body p-0">
                        {flash?.error && (
                            <p
                                className="mx-5 mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300"
                                role="alert"
                            >
                                {flash.error}
                            </p>
                        )}
                        {form.errors.services && (
                            <p
                                className="mx-5 mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300"
                                role="alert"
                            >
                                {form.errors.services}
                            </p>
                        )}

                        {services.length === 0 ? (
                            <div className="p-5 sm:p-6">
                                <p className="text-sm text-gray-500 dark:text-gray-400">
                                    No hay servicios disponibles en esta organización.
                                </p>
                            </div>
                        ) : (
                            <ul className="divide-y divide-gray-100 dark:divide-gray-800">
                                {services.map((service) => {
                                    const checked = form.data.services.includes(service.public_id);

                                    return (
                                        <li
                                            key={service.public_id}
                                            className="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                                        >
                                            <label className="flex flex-1 cursor-pointer items-start gap-3">
                                                <input
                                                    type="checkbox"
                                                    className="mt-1 size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                                                    checked={checked}
                                                    onChange={() =>
                                                        toggleService(service.public_id)
                                                    }
                                                    disabled={form.processing}
                                                />
                                                <span>
                                                    <span className="block font-medium text-gray-800 dark:text-white/90">
                                                        {service.name}
                                                        {!service.is_active && (
                                                            <span className="ml-2 text-xs text-amber-600 dark:text-amber-400">
                                                                Servicio inactivo
                                                            </span>
                                                        )}
                                                    </span>
                                                    <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                        {service.price_display} ·{' '}
                                                        {service.public_id}
                                                    </span>
                                                </span>
                                            </label>
                                            <span
                                                className={`rounded-full px-2.5 py-1 text-xs font-medium ${
                                                    checked
                                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                                                        : 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400'
                                                }`}
                                            >
                                                {checked ? 'Asignado' : 'Disponible'}
                                            </span>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </div>

                    <div className="card-footer flex flex-wrap items-center gap-2 border-t border-gray-200 dark:border-gray-800">
                        <button type="submit" className="btn-primary" disabled={form.processing}>
                            {form.processing ? 'Guardando…' : 'Guardar asignación'}
                        </button>
                        <ButtonLink href={detailHref} variant="secondary">
                            Cancelar
                        </ButtonLink>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
