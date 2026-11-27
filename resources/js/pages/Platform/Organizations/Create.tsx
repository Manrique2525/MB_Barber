import FormField from '@/components/app/FormField';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformSharedProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

const base = '/sistema/organizaciones';

export default function PlatformOrganizationCreate({
    csrfToken,
    flash,
    platformAuth,
}: PlatformSharedProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.organizations.view')
            ? [{ label: 'Organizaciones', href: base }]
            : []),
        { label: 'Nueva organización' },
    ];
    const form = useForm({
        _token: csrfToken,
        name: '',
        slug: '',
        owner_email: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(base, { preserveScroll: true });
    };

    const errorMessage = flash.error ?? Object.values(form.errors)[0] ?? null;

    return (
        <PlatformLayout>
            <Head title="Nueva organización" />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            <section className="mb-6">
                <h2 className="text-lg leading-7 font-semibold text-gray-800 dark:text-white/90">
                    Nueva organización
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Registra una barbería en el directorio de plataforma y vincula a un usuario
                    existente como propietario. No se crean contraseñas, sucursales ni estados
                    comerciales adicionales.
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

            <form
                onSubmit={submit}
                className="tail-card overflow-hidden"
                aria-busy={form.processing}
            >
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Datos de la organización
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
                                autoComplete="organization"
                                maxLength={120}
                                autoFocus
                                required
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Identificador"
                            error={form.errors.slug}
                            hint="Opcional. Si se omite, se genera desde el nombre."
                        >
                            <input
                                type="text"
                                className="input"
                                value={form.data.slug}
                                onChange={(event) => form.setData('slug', event.target.value)}
                                pattern="[a-z0-9]+(-[a-z0-9]+)*"
                                maxLength={80}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Correo del propietario"
                            error={form.errors.owner_email}
                            hint="Debe corresponder a un usuario existente en la plataforma."
                            required
                        >
                            <input
                                type="email"
                                className="input"
                                value={form.data.owner_email}
                                onChange={(event) =>
                                    form.setData('owner_email', event.target.value)
                                }
                                autoComplete="email"
                                required
                            />
                        </FormField>
                    </div>
                </div>

                <div className="card-footer flex flex-wrap items-center justify-end gap-3">
                    <Link href={base} className="btn-secondary" aria-disabled={form.processing}>
                        Cancelar
                    </Link>
                    <button type="submit" className="btn-primary" disabled={form.processing}>
                        {form.processing ? 'Creando…' : 'Crear organización'}
                    </button>
                </div>
            </form>
        </PlatformLayout>
    );
}
