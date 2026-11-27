import FormField from '@/components/app/FormField';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import type {
    CommissionCalculationType,
    CommissionRuleOptionGroup,
    CommissionRuleRecord,
    CommissionTargetType,
    SharedProps,
} from '@/types';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface CommissionRuleFormProps {
    rule?: CommissionRuleRecord;
    options: CommissionRuleOptionGroup;
    submitLabel: string;
    cancelHref: string;
}

export default function CommissionRuleForm({
    rule,
    options,
    submitLabel,
    cancelHref,
}: CommissionRuleFormProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/commissions`;

    const form = useForm({
        target_type: (rule?.target_type ?? 'barber') as CommissionTargetType,
        calculation_type: (rule?.calculation_type ?? 'fixed') as CommissionCalculationType,
        barber_id: rule?.barber?.public_id ?? '',
        service_id: rule?.service?.public_id ?? '',
        fixed_amount: rule?.value ?? '',
        rate_bps:
            rule?.rate_bps === null || rule?.rate_bps === undefined ? '' : String(rule.rate_bps),
        is_active: rule?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (rule) {
            form.put(`${base}/${rule.public_id}`, { preserveScroll: true });
            return;
        }

        form.post(base, { preserveScroll: true });
    };

    const targetOptions =
        form.data.target_type === 'barber'
            ? options.barbers.map((barber) => ({
                  value: barber.public_id,
                  label: `${barber.label}${barber.is_active ? '' : ' (inactivo)'}`,
                  description: 'Barbero de la organización',
              }))
            : options.services.map((service) => ({
                  value: service.public_id,
                  label: `${service.label}${service.is_active ? '' : ' (inactivo)'}`,
                  description: 'Servicio del catálogo',
              }));

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Comisiones
                </p>
                <h2 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Regla de comisión
                </h2>
            </div>

            <form onSubmit={submit} aria-busy={form.processing}>
                <div className="card-body grid grid-cols-12 gap-4 p-5 sm:p-6 md:gap-6">
                    <div className="col-span-12 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/25 dark:text-amber-200">
                        Se administra la configuración de la regla. El cálculo, la prioridad y la
                        liquidación permanecen sujetos a las decisiones D-04 y D-05; no se aplican
                        importes a operaciones históricas.
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Aplicar por" error={form.errors.target_type} required>
                            <select
                                className="input"
                                value={form.data.target_type}
                                onChange={(event) => {
                                    const targetType = event.target.value as CommissionTargetType;
                                    form.setData('target_type', targetType);
                                    form.setData('barber_id', '');
                                    form.setData('service_id', '');
                                }}
                                required
                            >
                                <option value="barber">Barbero</option>
                                <option value="service">Servicio</option>
                            </select>
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Tipo de comisión"
                            error={form.errors.calculation_type}
                            required
                        >
                            <select
                                className="input"
                                value={form.data.calculation_type}
                                onChange={(event) => {
                                    const calculationType = event.target
                                        .value as CommissionCalculationType;
                                    form.setData('calculation_type', calculationType);
                                    form.setData('fixed_amount', '');
                                    form.setData('rate_bps', '');
                                }}
                                required
                            >
                                <option value="fixed">Importe fijo</option>
                                <option value="percentage">Porcentaje</option>
                            </select>
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        {form.data.target_type === 'barber' ? (
                            <AdvancedSelect
                                label="Barbero"
                                name="barber_id"
                                placeholder="Selecciona un barbero"
                                options={targetOptions}
                                value={form.data.barber_id}
                                onChange={(value) => form.setData('barber_id', value ?? '')}
                                error={form.errors.barber_id}
                                noResultsMessage="No hay barberos disponibles."
                                required
                            />
                        ) : (
                            <AdvancedSelect
                                label="Servicio"
                                name="service_id"
                                placeholder="Selecciona un servicio"
                                options={targetOptions}
                                value={form.data.service_id}
                                onChange={(value) => form.setData('service_id', value ?? '')}
                                error={form.errors.service_id}
                                noResultsMessage="No hay servicios disponibles."
                                required
                            />
                        )}
                    </div>

                    {form.data.calculation_type === 'fixed' ? (
                        <div className="col-span-12 sm:col-span-6">
                            <FormField
                                label="Importe fijo"
                                error={form.errors.fixed_amount}
                                hint="Se guarda en unidades menores enteras según la moneda de la organización."
                                required
                            >
                                <input
                                    className="input"
                                    inputMode="decimal"
                                    value={form.data.fixed_amount}
                                    onChange={(event) =>
                                        form.setData('fixed_amount', event.target.value)
                                    }
                                    placeholder="0.00"
                                    required
                                />
                            </FormField>
                        </div>
                    ) : (
                        <div className="col-span-12 sm:col-span-6">
                            <FormField
                                label="Porcentaje (puntos base)"
                                error={form.errors.rate_bps}
                                hint="100 puntos base equivalen a 1%. Rango permitido: 1 a 10000."
                                required
                            >
                                <input
                                    type="number"
                                    className="input"
                                    value={form.data.rate_bps}
                                    onChange={(event) =>
                                        form.setData('rate_bps', event.target.value)
                                    }
                                    min={1}
                                    max={10000}
                                    step={1}
                                    required
                                />
                            </FormField>
                        </div>
                    )}

                    <label className="col-span-12 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.is_active}
                            onChange={(event) => form.setData('is_active', event.target.checked)}
                        />
                        Regla activa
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
