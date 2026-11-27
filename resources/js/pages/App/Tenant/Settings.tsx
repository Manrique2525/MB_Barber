import FormField from '@/components/app/FormField';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import AppLayout from '@/layouts/AppLayout';
import type { SharedProps, TenantSettingsProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

type TimezonePreview = {
    identifier: string;
    detail: string;
};

function timezonePreview(value: string): TimezonePreview {
    const identifier = value.trim();

    if (identifier === '') {
        return {
            identifier: 'Sin zona configurada',
            detail: 'Las sucursales heredadas también quedarán sin zona efectiva.',
        };
    }

    try {
        return {
            identifier,
            detail: new Intl.DateTimeFormat('es-MX', {
                dateStyle: 'medium',
                timeStyle: 'short',
                timeZone: identifier,
            }).format(new Date()),
        };
    } catch {
        return { identifier, detail: 'El identificador seleccionado no es válido.' };
    }
}

export default function TenantSettings({ settings, slugs }: TenantSettingsProps) {
    const { tenant, permissions, flash } = usePage<SharedProps>().props;
    const canUpdate = permissions.includes('tenant.update');

    const form = useForm({
        name: settings.name,
        slug: settings.slug,
    });

    const timezoneForm = useForm({
        timezone: settings.timezone ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.put(`/app/${tenant?.slug ?? settings.slug}/settings`, { preserveScroll: true });
    };

    const submitTimezone = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        timezoneForm.put(`/app/${tenant?.slug ?? settings.slug}/settings/timezone`, {
            preserveScroll: true,
        });
    };

    const preview = timezonePreview(timezoneForm.data.timezone);

    return (
        <AppLayout>
            <Head title="Configuración del tenant" />

            <PageHeader
                eyebrow="Espacio activo"
                title="Configuración del tenant"
                description="El nombre, la dirección pública y la zona horaria son editables. Las sucursales sin zona propia heredan la zona de la organización."
            />

            <div className="grid grid-cols-12 gap-4 md:gap-6">
                {canUpdate ? (
                    <form
                        onSubmit={submit}
                        aria-busy={form.processing}
                        className="tail-card col-span-12 overflow-hidden xl:col-span-7"
                    >
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <div>
                                <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                    Identidad del tenant
                                </h2>
                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Datos generales
                                </p>
                            </div>
                        </div>
                        <div className="card-body">
                            <div className="grid grid-cols-12 gap-4 md:gap-6">
                                <div className="col-span-12 sm:col-span-6">
                                    <FormField label="Nombre" error={form.errors.name} required>
                                        <input
                                            className="input"
                                            value={form.data.name}
                                            onChange={(event) =>
                                                form.setData('name', event.target.value)
                                            }
                                            maxLength={120}
                                        />
                                    </FormField>
                                </div>
                                <div className="col-span-12 sm:col-span-6">
                                    <FormField
                                        label="Slug público"
                                        error={form.errors.slug}
                                        hint="Minúsculas, números y guiones. El cambio conserva el slug anterior como alias."
                                        required
                                    >
                                        <input
                                            className="input"
                                            value={form.data.slug}
                                            onChange={(event) =>
                                                form.setData('slug', event.target.value)
                                            }
                                            maxLength={80}
                                        />
                                    </FormField>
                                </div>
                            </div>
                        </div>
                        <div className="card-footer flex justify-end">
                            <button
                                type="submit"
                                className="btn-primary"
                                disabled={form.processing}
                            >
                                {form.processing ? 'Guardando...' : 'Guardar cambios'}
                            </button>
                        </div>
                    </form>
                ) : (
                    <section className="tail-card col-span-12 overflow-hidden xl:col-span-7">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <div>
                                <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                    {settings.name}
                                </h2>
                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Datos generales
                                </p>
                            </div>
                        </div>
                        <div className="card-body">
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                /{settings.slug}
                            </p>
                            <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                No tienes permiso para modificar la configuración.
                            </p>
                        </div>
                    </section>
                )}

                <section className="tail-card col-span-12 overflow-hidden xl:col-span-7">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Zona horaria de la organización
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Valor heredado por las sucursales sin zona propia
                            </p>
                        </div>
                        <div className="ml-auto">
                            <StatusBadge tone={settings.timezone === null ? 'warning' : 'success'}>
                                {settings.timezone === null ? 'Sin definir' : 'Definida'}
                            </StatusBadge>
                        </div>
                    </div>

                    {canUpdate ? (
                        <form
                            onSubmit={submitTimezone}
                            aria-busy={timezoneForm.processing}
                            className="card-body"
                        >
                            <div className="grid grid-cols-12 gap-4 md:gap-6">
                                <div className="col-span-12 sm:col-span-6">
                                    <FormField
                                        label="Zona horaria actual"
                                        hint="Se muestra tal como está guardada en la organización."
                                    >
                                        <p className="font-mono text-sm text-gray-800 dark:text-white/90">
                                            {settings.timezone ?? 'Sin zona configurada'}
                                        </p>
                                    </FormField>
                                </div>
                                <div className="col-span-12 sm:col-span-6">
                                    <FormField
                                        label="Nueva zona horaria"
                                        error={timezoneForm.errors.timezone}
                                        hint="Identificador IANA, por ejemplo America/Mexico_City. Dejarlo vacío restablece UTC."
                                    >
                                        <input
                                            className="input font-mono"
                                            list="tenant-timezone-options"
                                            value={timezoneForm.data.timezone}
                                            onChange={(event) =>
                                                timezoneForm.setData('timezone', event.target.value)
                                            }
                                            placeholder="America/Mexico_City"
                                            maxLength={64}
                                            aria-describedby="tenant-timezone-help tenant-timezone-warning tenant-timezone-preview"
                                        />
                                        <datalist id="tenant-timezone-options">
                                            <option value="America/Mexico_City" />
                                            <option value="America/Tijuana" />
                                            <option value="America/Cancun" />
                                            <option value="America/Chihuahua" />
                                            <option value="America/Mazatlan" />
                                            <option value="America/Monterrey" />
                                            <option value="America/New_York" />
                                            <option value="America/Chicago" />
                                            <option value="Europe/Madrid" />
                                        </datalist>
                                    </FormField>
                                </div>
                            </div>

                            <div
                                id="tenant-timezone-help"
                                className="mt-4 rounded-xl border border-brand-200 bg-brand-50/70 p-4 text-sm text-brand-900 dark:border-brand-800 dark:bg-brand-950/30 dark:text-brand-100"
                            >
                                Las sucursales sin zona propia heredan este valor automáticamente.
                                No se guarda una copia de la zona en cada sucursal.
                            </div>
                            <p
                                id="tenant-timezone-warning"
                                className="mt-3 text-sm text-amber-700 dark:text-amber-400"
                            >
                                Advertencia: las sucursales con configuración propia no se modifican
                                y conservan su zona horaria.
                            </p>

                            <dl
                                id="tenant-timezone-preview"
                                className="mt-4 grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 sm:grid-cols-2 dark:border-gray-800 dark:bg-white/[0.03]"
                            >
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Vista previa
                                    </dt>
                                    <dd className="mt-1 font-mono text-sm text-gray-800 dark:text-white/90">
                                        {preview.identifier}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Hora local estimada
                                    </dt>
                                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                        {preview.detail}
                                    </dd>
                                </div>
                            </dl>

                            {(timezoneForm.processing || timezoneForm.recentlySuccessful) && (
                                <p
                                    role="status"
                                    className="mt-4 text-sm text-gray-600 dark:text-gray-300"
                                >
                                    {timezoneForm.processing
                                        ? 'Guardando zona horaria...'
                                        : 'Zona horaria guardada correctamente.'}
                                </p>
                            )}
                            {flash.error && (
                                <p
                                    role="alert"
                                    className="mt-4 text-sm text-red-600 dark:text-red-400"
                                >
                                    {flash.error}
                                </p>
                            )}

                            <div className="card-footer mt-4 flex justify-end border-t border-gray-200 pt-4 dark:border-gray-800">
                                <button
                                    type="submit"
                                    className="btn-primary"
                                    disabled={timezoneForm.processing}
                                >
                                    {timezoneForm.processing
                                        ? 'Guardando zona...'
                                        : 'Guardar zona horaria'}
                                </button>
                            </div>
                        </form>
                    ) : (
                        <div className="card-body">
                            <p className="font-mono text-sm text-gray-800 dark:text-white/90">
                                {settings.timezone ?? 'Sin zona configurada'}
                            </p>
                            <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Las sucursales sin zona propia heredan este valor. No tienes permiso
                                para modificarlo.
                            </p>
                        </div>
                    )}
                </section>

                <aside className="col-span-12 flex flex-col gap-4 md:gap-6 xl:col-span-5">
                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Moneda
                            </h2>
                        </div>
                        <div className="card-body">
                            <p className="text-title-lg font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                {settings.currency_code}
                            </p>
                            <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Escala {settings.currency_scale}. Los importes se almacenan en
                                unidades menores.
                            </p>
                        </div>
                    </section>

                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Historial de slugs
                            </h2>
                        </div>
                        <div className="card-body p-0">
                            <ul className="divide-y divide-gray-100 dark:divide-gray-800">
                                {slugs.map((record) => (
                                    <li
                                        key={`${record.slug}-${record.created_at ?? 'sin-fecha'}`}
                                        className="flex items-center px-5 py-4 text-sm"
                                    >
                                        <span className="font-medium text-gray-800 dark:text-white/90">
                                            /{record.slug}
                                        </span>
                                        <div className="ml-auto">
                                            <StatusBadge tone="neutral">{record.state}</StatusBadge>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </section>
                </aside>
            </div>
        </AppLayout>
    );
}
