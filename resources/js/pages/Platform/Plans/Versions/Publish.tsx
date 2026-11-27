import FormField from '@/components/app/FormField';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformPlanCommercialSnapshot, PlatformPlanVersionPublishProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const base = '/sistema/planes';

function available(value: string | null): string {
    return value ?? 'Sin información disponible';
}

function CommercialSummary({ commercial }: { commercial: PlatformPlanCommercialSnapshot }) {
    return (
        <>
            <dl className="grid grid-cols-12 gap-4 md:gap-6">
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Precio mensual
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 tabular-nums dark:text-white/90">
                        {available(commercial.monthly_price_display)}
                    </dd>
                </div>
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Precio anual
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 tabular-nums dark:text-white/90">
                        {available(commercial.annual_price_display)}
                    </dd>
                </div>
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Moneda
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                        {available(commercial.currency_code)}
                    </dd>
                </div>
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Periodicidad
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                        {available(commercial.billing_period_label)}
                    </dd>
                </div>
            </dl>

            <div className="mt-5 border-t border-gray-200 pt-4 dark:border-gray-800">
                <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                    Límites registrados
                </p>
                {commercial.limits.length === 0 ? (
                    <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Esta versión no registra límites.
                    </p>
                ) : (
                    <ul className="mt-2 grid grid-cols-12 gap-3">
                        {commercial.limits.map((limit) => (
                            <li
                                className="col-span-12 rounded-xl border border-gray-200 p-3 text-sm text-gray-700 md:col-span-6 dark:border-gray-800 dark:text-gray-300"
                                key={limit.public_id}
                            >
                                <span className="font-medium text-gray-800 dark:text-white/90">
                                    {limit.feature_label}
                                </span>
                                <span className="mt-1 block text-gray-500 dark:text-gray-400">
                                    {limit.limit_value} {limit.limit_unit} ·{' '}
                                    {limit.enforcement_label}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

export default function PlatformPlanVersionPublish({
    plan,
    version,
    scopes,
    csrfToken,
    flash,
    errors,
    platformAuth,
}: PlatformPlanVersionPublishProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: plan.name, href: `${base}/${plan.public_id}` },
        { label: `Publicar ${version.label}` },
    ];
    const form = useForm({
        _token: csrfToken,
        scope: '',
        effective_at: '',
        notes: '',
        confirm: false,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(`${base}/${plan.public_id}/versiones/${version.public_id}/publicar`, {
            preserveScroll: true,
        });
    };

    const errorMessage =
        flash.error ?? Object.values(errors)[0] ?? Object.values(form.errors)[0] ?? null;
    const canPublish = version.status === 'draft' && plan.status !== 'archived';

    return (
        <PlatformLayout>
            <Head title={`Publicar versión: ${plan.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                    Publicar {version.label}
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    {version.summary}. La versión publicada queda inmutable y el alcance se registra
                    como evidencia.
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

            <div
                className="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
                role="note"
            >
                Confirmación requerida: esta acción no modifica suscripciones ni organizaciones.
                Sólo registra la publicación y el alcance elegido.
            </div>

            {!canPublish && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    Esta versión ya no puede publicarse. Sólo se pueden publicar versiones borrador
                    de planes activos.
                </div>
            )}

            <div className="tail-card mb-5 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Resumen comercial de la versión
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Revisa los datos que quedarán congelados antes de confirmar.
                        </p>
                    </div>
                </div>
                <div className="card-body">
                    <CommercialSummary commercial={version.commercial} />
                </div>
            </div>

            <form
                onSubmit={submit}
                className="tail-card overflow-hidden"
                aria-busy={form.processing}
            >
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Alcance de la publicación
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Debes elegir una opción explícitamente; no se aplica nada de forma
                            automática.
                        </p>
                    </div>
                </div>

                <fieldset
                    disabled={!canPublish}
                    className="card-body grid grid-cols-12 gap-4 md:gap-6"
                >
                    <div className="col-span-12">
                        <fieldset aria-describedby={form.errors.scope ? 'scope-error' : undefined}>
                            <legend className="label">Alcance</legend>
                            <div className="grid grid-cols-12 gap-3">
                                {scopes.map((scope) => (
                                    <label
                                        className={`col-span-12 cursor-pointer rounded-xl border p-4 md:col-span-4 ${
                                            form.data.scope === scope.value
                                                ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10'
                                                : 'border-gray-200 dark:border-gray-800'
                                        }`}
                                        key={scope.value}
                                    >
                                        <input
                                            type="radio"
                                            className="sr-only"
                                            name="scope"
                                            value={scope.value}
                                            checked={form.data.scope === scope.value}
                                            onChange={() => form.setData('scope', scope.value)}
                                            required
                                        />
                                        <span className="block text-sm font-medium text-gray-800 dark:text-white/90">
                                            {scope.label}
                                        </span>
                                        <span className="mt-1 block text-sm text-gray-500 dark:text-gray-400">
                                            {scope.description}
                                        </span>
                                    </label>
                                ))}
                            </div>
                            {form.errors.scope && (
                                <p
                                    id="scope-error"
                                    className="mt-2 text-sm text-red-600 dark:text-red-400"
                                    role="alert"
                                >
                                    {form.errors.scope}
                                </p>
                            )}
                            {!form.data.scope && (
                                <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                    Selecciona uno de los alcances disponibles antes de continuar.
                                </p>
                            )}
                        </fieldset>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Fecha indicada"
                            error={form.errors.effective_at}
                            hint="Obligatoria para el alcance inmediato. Formato AAAA-MM-DD."
                        >
                            <input
                                type="date"
                                className="input"
                                value={form.data.effective_at}
                                onChange={(event) =>
                                    form.setData('effective_at', event.target.value)
                                }
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        <FormField
                            label="Motivo de la publicación"
                            error={form.errors.notes}
                            hint="Mínimo 10 caracteres. Se conserva en el historial y en auditoría."
                            required
                        >
                            <textarea
                                className="input min-h-28"
                                value={form.data.notes}
                                onChange={(event) => form.setData('notes', event.target.value)}
                                maxLength={1000}
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                            <input
                                type="checkbox"
                                className="mt-0.5 size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500 dark:border-gray-700 dark:bg-gray-900"
                                checked={form.data.confirm}
                                onChange={(event) => form.setData('confirm', event.target.checked)}
                                aria-describedby={form.errors.confirm ? 'confirm-error' : undefined}
                                aria-invalid={form.errors.confirm ? true : undefined}
                            />
                            <span className="text-sm text-gray-700 dark:text-gray-300">
                                He revisado el alcance y confirmo que la publicación no aplicará
                                cambios automáticos a suscripciones ni organizaciones.
                            </span>
                        </label>
                        {form.errors.confirm && (
                            <p
                                id="confirm-error"
                                className="mt-2 text-sm text-red-600 dark:text-red-400"
                                role="alert"
                            >
                                {form.errors.confirm}
                            </p>
                        )}
                    </div>
                </fieldset>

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
                        disabled={
                            form.processing || !canPublish || !form.data.scope || !form.data.confirm
                        }
                    >
                        {form.processing ? 'Publicando…' : 'Confirmar publicación'}
                    </button>
                </div>
            </form>
        </PlatformLayout>
    );
}
