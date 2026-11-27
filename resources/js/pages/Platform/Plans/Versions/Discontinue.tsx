import FormField from '@/components/app/FormField';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformPlanCommercialSnapshot, PlatformPlanVersionDiscontinueProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const base = '/sistema/planes';

function CommercialSummary({ commercial }: { commercial: PlatformPlanCommercialSnapshot }) {
    return (
        <div className="mt-3 rounded-xl border border-gray-200 p-3 dark:border-gray-800">
            <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                Datos comerciales inmutables
            </p>
            <p className="mt-2 text-sm text-gray-700 tabular-nums dark:text-gray-300">
                {commercial.monthly_price_display ?? 'Sin información disponible'} ·{' '}
                {commercial.annual_price_display ?? 'Sin información disponible'} ·{' '}
                {commercial.billing_period_label ?? 'Sin información disponible'}
            </p>
        </div>
    );
}

export default function PlatformPlanVersionDiscontinue({
    plan,
    version,
    csrfToken,
    flash,
    errors,
    platformAuth,
}: PlatformPlanVersionDiscontinueProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: plan.name, href: `${base}/${plan.public_id}` },
        { label: `Descontinuar ${version.label}` },
    ];
    const form = useForm({
        _token: csrfToken,
        reason: '',
        confirm: false,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(`${base}/${plan.public_id}/versiones/${version.public_id}/descontinuar`, {
            preserveScroll: true,
        });
    };

    const errorMessage =
        flash.error ?? Object.values(errors)[0] ?? Object.values(form.errors)[0] ?? null;
    const canDiscontinue = version.status === 'published';

    return (
        <PlatformLayout>
            <Head title={`Descontinuar versión: ${plan.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                    Descontinuar {version.label}
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    {version.summary}. La versión permanece en el historial y deja de estar
                    disponible para nuevas asignaciones.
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
                Confirmación requerida: no se eliminan versiones ni se modifica el historial.
                Tampoco se afectan suscripciones ni organizaciones existentes.
            </div>

            {!canDiscontinue && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    Esta versión ya no puede descontinuarse. Sólo pueden descontinuarse versiones
                    publicadas.
                </div>
            )}

            <div className="tail-card mb-5 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                        Resumen de la versión
                    </h3>
                </div>
                <div className="card-body">
                    <p className="text-sm text-gray-700 dark:text-gray-300">
                        {version.notes ?? 'Sin notas registradas.'}
                    </p>
                    <CommercialSummary commercial={version.commercial} />
                </div>
            </div>

            <form
                onSubmit={submit}
                className="tail-card overflow-hidden"
                aria-busy={form.processing}
            >
                <fieldset disabled={!canDiscontinue} className="card-body grid grid-cols-12 gap-4">
                    <div className="col-span-12">
                        <FormField
                            label="Motivo de la descontinuación"
                            error={form.errors.reason}
                            hint="Mínimo 10 caracteres. Se conserva en auditoría con actor y fecha."
                            required
                        >
                            <textarea
                                className="input min-h-28"
                                value={form.data.reason}
                                onChange={(event) => form.setData('reason', event.target.value)}
                                maxLength={500}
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
                                Confirmo que la versión quedará inmutable, conservará su historial y
                                no afectará suscripciones ni organizaciones existentes.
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
                            form.processing ||
                            !canDiscontinue ||
                            form.data.reason === '' ||
                            !form.data.confirm
                        }
                    >
                        {form.processing ? 'Descontinuando…' : 'Confirmar descontinuación'}
                    </button>
                </div>
            </form>
        </PlatformLayout>
    );
}
