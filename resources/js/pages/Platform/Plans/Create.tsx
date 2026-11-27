import FormField from '@/components/app/FormField';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformPlanFormProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const base = '/sistema/planes';

export default function PlatformPlanCreate({
    csrfToken,
    flash,
    platformAuth,
}: PlatformPlanFormProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: 'Nuevo plan' },
    ];
    const form = useForm({
        _token: csrfToken,
        name: '',
        key: '',
        description: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(base, { preserveScroll: true });
    };

    const errorMessage = flash.error ?? Object.values(form.errors)[0] ?? null;

    return (
        <PlatformLayout>
            <Head title="Nuevo plan" />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                    Nuevo plan
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Registra un contenedor estable en el catálogo. Los precios, límites y beneficios
                    quedan fuera de este módulo hasta contar con decisiones aprobadas.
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
                Este alta no crea suscripciones, no modifica organizaciones y no aplica el plan a
                ningún tenant.
            </div>

            <form
                onSubmit={submit}
                className="tail-card overflow-hidden"
                aria-busy={form.processing}
            >
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Datos del plan
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            El identificador público se asigna automáticamente.
                        </p>
                    </div>
                </div>

                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Nombre" error={form.errors.name} required>
                            <input
                                type="text"
                                className="input"
                                value={form.data.name}
                                onChange={(event) => form.setData('name', event.target.value)}
                                maxLength={120}
                                autoFocus
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Identificador"
                            error={form.errors.key}
                            hint="Opcional. Si se omite, se genera desde el nombre."
                        >
                            <input
                                type="text"
                                className="input"
                                value={form.data.key}
                                onChange={(event) => form.setData('key', event.target.value)}
                                pattern="[a-z0-9]+(-[a-z0-9]+)*"
                                maxLength={80}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12">
                        <FormField
                            label="Descripción"
                            error={form.errors.description}
                            hint="Texto interno para identificar el propósito del plan."
                        >
                            <textarea
                                className="input min-h-24"
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData('description', event.target.value)
                                }
                                maxLength={1000}
                            />
                        </FormField>
                    </div>
                </div>

                <div className="card-footer flex flex-wrap items-center justify-end gap-3">
                    <Link href={base} className="btn-secondary" aria-disabled={form.processing}>
                        Cancelar
                    </Link>
                    <button type="submit" className="btn-primary" disabled={form.processing}>
                        {form.processing ? 'Creando…' : 'Crear plan'}
                    </button>
                </div>
            </form>
        </PlatformLayout>
    );
}
