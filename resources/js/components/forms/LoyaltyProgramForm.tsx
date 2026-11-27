import FormField from '@/components/app/FormField';
import type { LoyaltyProgramRecord, SharedProps } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface LoyaltyProgramFormProps {
    program?: LoyaltyProgramRecord;
    submitLabel: string;
    cancelHref: string;
}

export default function LoyaltyProgramForm({
    program,
    submitLabel,
    cancelHref,
}: LoyaltyProgramFormProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/loyalty-programs`;

    const form = useForm({
        name: program?.name ?? '',
        code: program?.code ?? '',
        description: program?.description ?? '',
        is_active: program?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (program) {
            form.put(`${base}/${program.public_id}`, { preserveScroll: true });
            return;
        }

        form.post(base, { preserveScroll: true });
    };

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Programas de lealtad
                </p>
                <h2 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Configuración aprobada
                </h2>
            </div>

            <form onSubmit={submit} aria-busy={form.processing}>
                <div className="card-body grid grid-cols-12 gap-4 p-5 sm:p-6 md:gap-6">
                    <div className="col-span-12 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/25 dark:text-amber-200">
                        Solo se administra identidad, descripción y estado del programa. Puntos,
                        canjes, vigencia, promociones y reglas por servicio permanecen pendientes de
                        decisión.
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Nombre" error={form.errors.name} required>
                            <input
                                className="input"
                                value={form.data.name}
                                onChange={(event) => form.setData('name', event.target.value)}
                                maxLength={80}
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Código"
                            error={form.errors.code}
                            hint="Letras mayúsculas, números, guiones y guiones bajos. Debe ser único en la organización."
                            required
                        >
                            <input
                                className="input uppercase"
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData('code', event.target.value.toUpperCase())
                                }
                                maxLength={40}
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        <FormField label="Descripción" error={form.errors.description}>
                            <textarea
                                className="textarea"
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData('description', event.target.value)
                                }
                                maxLength={1000}
                                rows={4}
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
                        Programa activo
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
