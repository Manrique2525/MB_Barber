import FormField from '@/components/app/FormField';
import type { CustomerRecord, SharedProps } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface CustomerFormProps {
    customer?: CustomerRecord;
    submitLabel: string;
    cancelHref: string;
}

export default function CustomerForm({ customer, submitLabel, cancelHref }: CustomerFormProps) {
    const { tenant, flash } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/customers`;

    const form = useForm({
        first_name: customer?.first_name ?? '',
        last_name: customer?.last_name ?? '',
        email: customer?.email ?? '',
        phone: customer?.phone ?? '',
        notes: customer?.notes ?? '',
        user_id:
            customer?.user_id === null || customer?.user_id === undefined
                ? ''
                : String(customer.user_id),
        is_active: customer?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (customer) {
            form.put(`${base}/${customer.public_id}`);
            return;
        }

        form.post(base);
    };

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Cliente
                </p>
                <h2 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Datos del cliente
                </h2>
            </div>

            <form onSubmit={submit} aria-busy={form.processing}>
                <div className="card-body grid grid-cols-12 gap-4 p-5 sm:p-6 md:gap-6">
                    {flash.duplicateCandidates && flash.duplicateCandidates.length > 0 && (
                        <div
                            role="status"
                            className="status-warning col-span-12 rounded-xl border p-4 text-sm leading-6"
                        >
                            <p className="font-medium">Posibles duplicados detectados</p>
                            <ul className="mt-2 list-disc space-y-1 pl-5">
                                {flash.duplicateCandidates.map((candidate) => (
                                    <li key={candidate.public_id}>
                                        {candidate.full_name} — coincidencia por{' '}
                                        {candidate.signals.join(', ')}.
                                    </li>
                                ))}
                            </ul>
                            <p className="mt-2">
                                No se fusionó ningún registro. La fusión requiere revisión
                                administrativa.
                            </p>
                        </div>
                    )}

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Nombre" error={form.errors.first_name} required>
                            <input
                                className="input"
                                value={form.data.first_name}
                                onChange={(event) => form.setData('first_name', event.target.value)}
                                maxLength={80}
                                autoFocus
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Apellidos" error={form.errors.last_name} required>
                            <input
                                className="input"
                                value={form.data.last_name}
                                onChange={(event) => form.setData('last_name', event.target.value)}
                                maxLength={80}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Correo electrónico" error={form.errors.email}>
                            <input
                                type="email"
                                className="input"
                                value={form.data.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                                maxLength={255}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Teléfono" error={form.errors.phone}>
                            <input
                                className="input"
                                value={form.data.phone}
                                onChange={(event) => form.setData('phone', event.target.value)}
                                maxLength={40}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Vincular usuario"
                            error={form.errors.user_id}
                            hint="ID del usuario global. Opcional; máximo un perfil por usuario en esta barbería."
                        >
                            <input
                                type="number"
                                className="input"
                                value={form.data.user_id}
                                onChange={(event) => form.setData('user_id', event.target.value)}
                                min={1}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        <FormField label="Notas" error={form.errors.notes}>
                            <textarea
                                className="textarea"
                                value={form.data.notes}
                                onChange={(event) => form.setData('notes', event.target.value)}
                                maxLength={2000}
                            />
                        </FormField>
                    </div>

                    <label className="col-span-12 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.is_active}
                            onChange={(event) => form.setData('is_active', event.target.checked)}
                        />
                        Cliente activo
                    </label>
                </div>

                <div className="card-footer flex flex-wrap items-center gap-2 border-t border-gray-200 dark:border-gray-800">
                    <button type="submit" className="btn-primary" disabled={form.processing}>
                        {form.processing ? 'Guardando...' : submitLabel}
                    </button>
                    <Link href={cancelHref} className="btn-secondary">
                        Cancelar
                    </Link>
                </div>
            </form>
        </section>
    );
}
