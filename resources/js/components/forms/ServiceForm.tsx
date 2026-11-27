import FormField from '@/components/app/FormField';
import type { ServiceRecord, SharedProps } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface ServiceFormProps {
    service?: ServiceRecord;
    submitLabel: string;
    cancelHref: string;
}

export default function ServiceForm({ service, submitLabel, cancelHref }: ServiceFormProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/services`;
    const scale = tenant?.currency_scale ?? 2;
    const zeroPrice = `0${scale > 0 ? `.${'0'.repeat(scale)}` : ''}`;

    const form = useForm({
        name: service?.name ?? '',
        description: service?.description ?? '',
        duration_minutes: service?.duration_minutes.toString() ?? '30',
        buffer_before_minutes: service?.buffer_before_minutes?.toString() ?? '0',
        buffer_after_minutes: service?.buffer_after_minutes?.toString() ?? '0',
        price: service?.price ?? zeroPrice,
        tax_included: service?.tax_included ?? true,
        is_active: service?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (service) {
            form.put(`${base}/${service.public_id}`);
            return;
        }

        form.post(base);
    };

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Servicio
                </p>
                <h2 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Datos del servicio
                </h2>
            </div>

            <form onSubmit={submit} aria-busy={form.processing}>
                <div className="card-body grid grid-cols-12 gap-4 p-5 sm:p-6 md:gap-6">
                    <div className="col-span-12">
                        <FormField label="Nombre" error={form.errors.name} required>
                            <input
                                className="input"
                                value={form.data.name}
                                onChange={(event) => form.setData('name', event.target.value)}
                                maxLength={120}
                                autoFocus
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
                                maxLength={2000}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Duración (minutos)"
                            error={form.errors.duration_minutes}
                            required
                        >
                            <input
                                type="number"
                                className="input"
                                value={form.data.duration_minutes}
                                onChange={(event) =>
                                    form.setData('duration_minutes', event.target.value)
                                }
                                min={5}
                                max={480}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label={`Precio (${tenant?.currency_code ?? 'moneda'})`}
                            error={form.errors.price}
                            hint={`Moneda ${tenant?.currency_code ?? 'configurada'}, ${scale} ${scale === 1 ? 'decimal' : 'decimales'}. Se almacena en unidades menores.`}
                            required
                        >
                            <input
                                className="input"
                                inputMode="decimal"
                                value={form.data.price}
                                onChange={(event) => form.setData('price', event.target.value)}
                                placeholder={zeroPrice}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Buffer antes (min)"
                            error={form.errors.buffer_before_minutes}
                        >
                            <input
                                type="number"
                                className="input"
                                value={form.data.buffer_before_minutes}
                                onChange={(event) =>
                                    form.setData('buffer_before_minutes', event.target.value)
                                }
                                min={0}
                                max={480}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Buffer después (min)"
                            error={form.errors.buffer_after_minutes}
                        >
                            <input
                                type="number"
                                className="input"
                                value={form.data.buffer_after_minutes}
                                onChange={(event) =>
                                    form.setData('buffer_after_minutes', event.target.value)
                                }
                                min={0}
                                max={480}
                            />
                        </FormField>
                    </div>

                    <label className="col-span-12 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.tax_included}
                            onChange={(event) => form.setData('tax_included', event.target.checked)}
                        />
                        Impuesto incluido
                    </label>

                    <label className="col-span-12 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.is_active}
                            onChange={(event) => form.setData('is_active', event.target.checked)}
                        />
                        Servicio activo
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
