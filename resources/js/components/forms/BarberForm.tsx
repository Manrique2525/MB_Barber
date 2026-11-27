import FormField from '@/components/app/FormField';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import type { BarberRecord, MemberOption, SharedProps } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface BarberFormProps {
    barber?: BarberRecord;
    members: MemberOption[];
    submitLabel: string;
    cancelHref: string;
}

export default function BarberForm({ barber, members, submitLabel, cancelHref }: BarberFormProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/barbers`;

    const form = useForm({
        first_name: barber?.first_name ?? '',
        last_name: barber?.last_name ?? '',
        email: barber?.email ?? '',
        phone: barber?.phone ?? '',
        user_id:
            barber?.user_id === null || barber?.user_id === undefined ? '' : String(barber.user_id),
        is_active: barber?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (barber) {
            form.put(`${base}/${barber.public_id}`, { preserveScroll: true });
            return;
        }

        form.post(base, { preserveScroll: true });
    };

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Barbero
                </p>
                <h2 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Datos del barbero
                </h2>
            </div>

            <form onSubmit={submit} aria-busy={form.processing}>
                <div className="card-body grid grid-cols-12 gap-4 p-5 sm:p-6 md:gap-6">
                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Nombre" error={form.errors.first_name}>
                            <input
                                className="input"
                                value={form.data.first_name}
                                onChange={(event) => form.setData('first_name', event.target.value)}
                                maxLength={80}
                                autoFocus
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Apellidos" error={form.errors.last_name}>
                            <input
                                className="input"
                                value={form.data.last_name}
                                onChange={(event) => form.setData('last_name', event.target.value)}
                                maxLength={80}
                                required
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

                    <div className="col-span-12">
                        <AdvancedSelect
                            label="Usuario vinculado"
                            name="user_id"
                            placeholder="Sin usuario vinculado"
                            options={members.map((member) => ({
                                value: String(member.id),
                                label: `${member.name} (${member.email})`,
                            }))}
                            value={form.data.user_id}
                            onChange={(value) => form.setData('user_id', value ?? '')}
                            error={form.errors.user_id}
                            hint="Vincula una cuenta individual ya existente: solo miembros activos de la organización sin otro perfil de barbero. El alta con invitación sigue pendiente; no se crean contraseñas automáticas."
                        />
                    </div>

                    <label className="col-span-12 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.is_active}
                            onChange={(event) => form.setData('is_active', event.target.checked)}
                        />
                        Barbero activo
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
