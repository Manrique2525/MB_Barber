import FormField from '@/components/app/FormField';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformPlanVersionFormProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const base = '/sistema/planes';

type LimitDraft = {
    feature_key: string;
    limit_value: string;
    limit_unit: string;
    enforcement: 'hard' | 'soft';
};

export default function PlatformPlanVersionCreate({
    plan,
    commercial,
    csrfToken,
    flash,
    errors,
    platformAuth,
}: PlatformPlanVersionFormProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: plan.name, href: `${base}/${plan.public_id}` },
        { label: 'Nueva versión' },
    ];
    const form = useForm({
        _token: csrfToken,
        summary: '',
        notes: '',
        monthly_price: '',
        annual_price: '',
        currency_code: commercial.currency_code,
        billing_period: 'monthly',
        limits: [] as LimitDraft[],
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(`${base}/${plan.public_id}/versiones`, { preserveScroll: true });
    };

    const errorMessage =
        flash.error ?? Object.values(errors)[0] ?? Object.values(form.errors)[0] ?? null;
    const planArchived = plan.status === 'archived';

    const updateLimit = (index: number, patch: Partial<LimitDraft>) => {
        const limits = form.data.limits.map((limit, current) =>
            current === index ? { ...limit, ...patch } : limit,
        );

        form.setData('limits', limits);
    };

    const addLimit = () => {
        const definition = commercial.limits.find(
            (option) => !form.data.limits.some((limit) => limit.feature_key === option.value),
        );

        if (definition === undefined) {
            return;
        }

        form.setData('limits', [
            ...form.data.limits,
            {
                feature_key: definition.value,
                limit_value: '',
                limit_unit: definition.unit ?? '',
                enforcement: definition.enforcement ?? 'soft',
            },
        ]);
    };

    const removeLimit = (index: number) => {
        form.setData(
            'limits',
            form.data.limits.filter((_, current) => current !== index),
        );
    };

    const selectLimit = (index: number, value: string) => {
        const definition = commercial.limits.find((option) => option.value === value);

        updateLimit(index, {
            feature_key: value,
            limit_unit: definition?.unit ?? '',
            enforcement: definition?.enforcement ?? 'soft',
        });
    };

    return (
        <PlatformLayout>
            <Head title={`Nueva versión: ${plan.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                    Nueva versión
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Guarda un registro inmutable con precios, moneda, periodicidad y límites. Los
                    límites son datos descriptivos: no activan bloqueos ni cobros automáticos.
                </p>
            </section>

            {errorMessage && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    {errorMessage}
                </div>
            )}

            {planArchived && (
                <div
                    className="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
                    role="note"
                >
                    El plan está archivado. No pueden crearse versiones nuevas.
                </div>
            )}

            <form
                onSubmit={submit}
                className="tail-card overflow-hidden"
                aria-busy={form.processing}
            >
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Datos de la versión
                        </h3>
                        <p className="mt-1 font-mono text-xs text-gray-500 dark:text-gray-400">
                            {plan.key}
                        </p>
                    </div>
                </div>

                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12">
                        <FormField label="Resumen" error={form.errors.summary} required>
                            <input
                                type="text"
                                className="input"
                                value={form.data.summary}
                                onChange={(event) => form.setData('summary', event.target.value)}
                                maxLength={160}
                                autoFocus
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        <FormField
                            label="Notas"
                            error={form.errors.notes}
                            hint="Describe qué cambia esta versión sin introducir reglas operativas no autorizadas."
                        >
                            <textarea
                                className="input min-h-28"
                                value={form.data.notes}
                                onChange={(event) => form.setData('notes', event.target.value)}
                                maxLength={1000}
                            />
                        </FormField>
                    </div>
                </div>

                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Comercialización
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Los importes se capturan en {commercial.currency_code} con dos
                            decimales.
                        </p>
                    </div>
                </div>

                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Precio mensual"
                            error={form.errors.monthly_price}
                            hint="Usa 0.00 para planes gratuitos."
                            required
                        >
                            <input
                                type="text"
                                className="input tabular-nums"
                                inputMode="decimal"
                                pattern="^\d{1,15}(\.\d{1,2})?$"
                                value={form.data.monthly_price}
                                onChange={(event) =>
                                    form.setData('monthly_price', event.target.value)
                                }
                                placeholder="0.00"
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Precio anual"
                            error={form.errors.annual_price}
                            hint="Se registra de forma explícita; no se calcula desde el precio mensual."
                            required
                        >
                            <input
                                type="text"
                                className="input tabular-nums"
                                inputMode="decimal"
                                pattern="^\d{1,15}(\.\d{1,2})?$"
                                value={form.data.annual_price}
                                onChange={(event) =>
                                    form.setData('annual_price', event.target.value)
                                }
                                placeholder="0.00"
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Moneda"
                            hint="MXN es la única moneda permitida en el MVP."
                        >
                            <input
                                type="text"
                                className="input"
                                value={commercial.currency_code}
                                readOnly
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Periodicidad"
                            error={form.errors.billing_period}
                            hint="La periodicidad queda congelada en esta versión."
                            required
                        >
                            <select
                                className="input"
                                value={form.data.billing_period}
                                onChange={(event) =>
                                    form.setData('billing_period', event.target.value)
                                }
                                required
                            >
                                {commercial.billing_periods.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </FormField>
                    </div>
                </div>

                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Límites de la versión
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Cada límite conserva su unidad y enforcement. No se aplican avisos ni
                            bloqueos operativos desde esta pantalla.
                        </p>
                    </div>
                </div>

                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    {form.data.limits.length === 0 && (
                        <div className="col-span-12">
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                Esta versión no registra límites. Puedes añadir los que
                                correspondan.
                            </p>
                        </div>
                    )}

                    {form.data.limits.map((limit, index) => {
                        const definition = commercial.limits.find(
                            (option) => option.value === limit.feature_key,
                        );

                        return (
                            <div
                                className="col-span-12 rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                                key={`${limit.feature_key}-${index}`}
                            >
                                <div className="grid grid-cols-12 gap-4 md:gap-6">
                                    <div className="col-span-12 sm:col-span-6">
                                        <FormField
                                            label="Límite"
                                            error={form.errors[`limits.${index}.feature_key`]}
                                            required
                                        >
                                            <select
                                                className="input"
                                                value={limit.feature_key}
                                                onChange={(event) =>
                                                    selectLimit(index, event.target.value)
                                                }
                                                required
                                            >
                                                {commercial.limits.map((option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                        disabled={
                                                            option.value !== limit.feature_key &&
                                                            form.data.limits.some(
                                                                (current) =>
                                                                    current.feature_key ===
                                                                    option.value,
                                                            )
                                                        }
                                                    >
                                                        {option.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </FormField>
                                    </div>

                                    <div className="col-span-12 sm:col-span-6">
                                        <FormField
                                            label="Valor"
                                            error={form.errors[`limits.${index}.limit_value`]}
                                            hint="Entero no negativo."
                                            required
                                        >
                                            <input
                                                type="number"
                                                className="input tabular-nums"
                                                min={0}
                                                max={1000000000}
                                                step={1}
                                                value={limit.limit_value}
                                                onChange={(event) =>
                                                    updateLimit(index, {
                                                        limit_value: event.target.value,
                                                    })
                                                }
                                                required
                                            />
                                        </FormField>
                                    </div>

                                    <div className="col-span-12 sm:col-span-6">
                                        <FormField
                                            label="Unidad"
                                            error={form.errors[`limits.${index}.limit_unit`]}
                                            hint="Se deriva del tipo de límite y se conserva en la versión."
                                            required
                                        >
                                            <input
                                                type="text"
                                                className="input"
                                                value={limit.limit_unit}
                                                readOnly
                                                required
                                            />
                                        </FormField>
                                    </div>

                                    <div className="col-span-12 sm:col-span-6">
                                        <fieldset
                                            aria-describedby={
                                                form.errors[`limits.${index}.enforcement`]
                                                    ? `limit-enforcement-${index}-error`
                                                    : undefined
                                            }
                                        >
                                            <legend className="label">Enforcement</legend>
                                            <div className="grid grid-cols-2 gap-3">
                                                {(['hard', 'soft'] as const).map((value) => {
                                                    const allowed =
                                                        definition?.enforcement === value;

                                                    return (
                                                        <label
                                                            className={`cursor-pointer rounded-xl border p-3 text-sm ${
                                                                limit.enforcement === value
                                                                    ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10'
                                                                    : 'border-gray-200 dark:border-gray-800'
                                                            } ${allowed ? '' : 'opacity-50'}`}
                                                            key={value}
                                                        >
                                                            <input
                                                                type="radio"
                                                                className="sr-only"
                                                                name={`limit-enforcement-${index}`}
                                                                value={value}
                                                                checked={
                                                                    limit.enforcement === value
                                                                }
                                                                disabled={!allowed}
                                                                onChange={() =>
                                                                    updateLimit(index, {
                                                                        enforcement: value,
                                                                    })
                                                                }
                                                            />
                                                            {value === 'hard' ? 'Hard' : 'Soft'}
                                                        </label>
                                                    );
                                                })}
                                            </div>
                                            {form.errors[`limits.${index}.enforcement`] && (
                                                <p
                                                    id={`limit-enforcement-${index}-error`}
                                                    className="mt-2 text-sm text-red-600 dark:text-red-400"
                                                    role="alert"
                                                >
                                                    {form.errors[`limits.${index}.enforcement`]}
                                                </p>
                                            )}
                                        </fieldset>
                                    </div>
                                </div>

                                <div className="mt-4 flex justify-end">
                                    <button
                                        type="button"
                                        className="btn-secondary"
                                        onClick={() => removeLimit(index)}
                                        disabled={form.processing}
                                    >
                                        Quitar límite
                                    </button>
                                </div>
                            </div>
                        );
                    })}

                    {form.errors.limits && (
                        <p
                            className="col-span-12 text-sm text-red-600 dark:text-red-400"
                            role="alert"
                        >
                            {form.errors.limits}
                        </p>
                    )}

                    <div className="col-span-12">
                        <button
                            type="button"
                            className="btn-secondary"
                            onClick={addLimit}
                            disabled={
                                form.processing ||
                                form.data.limits.length >= commercial.limits.length
                            }
                        >
                            Añadir límite
                        </button>
                    </div>
                </div>

                <div className="card-footer flex flex-wrap items-center justify-end gap-3">
                    <Link
                        href={`${base}/${plan.public_id}`}
                        className="btn-secondary"
                        aria-disabled={form.processing}
                    >
                        Cancelar
                    </Link>
                    <button
                        type="submit"
                        className="btn-primary"
                        disabled={form.processing || planArchived}
                    >
                        {form.processing ? 'Guardando…' : 'Guardar versión'}
                    </button>
                </div>
            </form>
        </PlatformLayout>
    );
}
