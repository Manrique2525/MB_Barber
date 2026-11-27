import FormField from '@/components/app/FormField';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformPlanDiscontinueProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const base = '/sistema/planes';

export default function PlatformPlanDiscontinue({
    plan,
    csrfToken,
    flash,
    errors,
    platformAuth,
}: PlatformPlanDiscontinueProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: plan.name, href: `${base}/${plan.public_id}` },
        { label: 'Descontinuar' },
    ];
    const form = useForm({
        _token: csrfToken,
        reason: '',
        confirm: false,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(`${base}/${plan.public_id}/descontinuar`, {
            preserveScroll: true,
        });
    };

    const errorMessage =
        flash.error ?? Object.values(errors)[0] ?? Object.values(form.errors)[0] ?? null;
    const canDiscontinue = plan.status !== 'discontinued';

    return (
        <PlatformLayout>
            <Head title={`Descontinuar plan: ${plan.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                    Descontinuar {plan.name}
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    El plan dejará de estar disponible para nuevas asignaciones. Sus versiones y su
                    historial se conservan sin eliminarse.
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
                Confirmación requerida: no se eliminan organizaciones, suscripciones ni versiones.
                Las versiones publicadas pasan a estado descontinuado y no admiten nuevas
                asignaciones.
            </div>

            {!canDiscontinue && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    Este plan ya está descontinuado.
                </div>
            )}

            <div className="tail-card mb-5 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                        Estado actual
                    </h3>
                </div>
                <div className="card-body">
                    <dl className="grid grid-cols-12 gap-4 md:gap-6">
                        <div className="col-span-12 sm:col-span-6">
                            <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                Identificador
                            </dt>
                            <dd className="mt-1 font-mono text-sm text-gray-800 dark:text-white/90">
                                {plan.public_id}
                            </dd>
                        </div>
                        <div className="col-span-12 sm:col-span-6">
                            <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                Versión vigente
                            </dt>
                            <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                {plan.published_version === null
                                    ? 'Sin versión publicada'
                                    : `${plan.published_version.summary} (${plan.published_version.version})`}
                            </dd>
                        </div>
                    </dl>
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
                                Confirmo que descontinuar el plan no elimina registros ni modifica
                                suscripciones u organizaciones existentes.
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
