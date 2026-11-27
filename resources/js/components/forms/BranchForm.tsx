import FormField from '@/components/app/FormField';
import type { BranchOrganizationSummary, BranchRecord, SharedProps } from '@/types';
import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface BranchFormProps {
    branch?: BranchRecord;
    organization: BranchOrganizationSummary;
    submitLabel: string;
    cancelHref: string;
}

export default function BranchForm({
    branch,
    organization,
    submitLabel,
    cancelHref,
}: BranchFormProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/branches`;

    const form = useForm({
        name: branch?.name ?? '',
        address: branch?.address ?? '',
        phone: branch?.phone ?? '',
        timezone: branch?.timezone ?? '',
        is_active: branch?.is_active ?? true,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (branch) {
            form.put(`${base}/${branch.public_id}`);
            return;
        }

        form.post(base);
    };

    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Sucursal
                </p>
                <h2 className="mt-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Datos de la sucursal
                </h2>
            </div>

            <form onSubmit={submit} aria-busy={form.processing}>
                <div className="card-body grid grid-cols-12 gap-4 p-5 sm:p-6 md:gap-6">
                    <div className="col-span-12 sm:col-span-6">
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

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Dirección" error={form.errors.address}>
                            <input
                                className="input"
                                value={form.data.address}
                                onChange={(event) => form.setData('address', event.target.value)}
                                maxLength={255}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField label="Teléfono" error={form.errors.phone}>
                            <input
                                className="input"
                                value={form.data.phone}
                                onChange={(event) => form.setData('phone', event.target.value)}
                                maxLength={40}
                            />
                        </FormField>
                    </div>

                    <div className="col-span-12 sm:col-span-6">
                        <FormField
                            label="Zona horaria (IANA)"
                            error={form.errors.timezone}
                            hint="Opcional. Si se deja vacía, hereda la zona horaria de la organización."
                        >
                            <input
                                className="input"
                                value={form.data.timezone}
                                onChange={(event) => form.setData('timezone', event.target.value)}
                                maxLength={64}
                                placeholder="Identificador IANA"
                                aria-describedby="branch-timezone-summary"
                            />
                        </FormField>
                    </div>

                    <div
                        id="branch-timezone-summary"
                        className="tail-card col-span-12 overflow-hidden"
                    >
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h3 className="text-sm font-medium text-gray-800 dark:text-white/90">
                                Zona horaria efectiva
                            </h3>
                        </div>
                        <div className="card-body p-4 sm:p-5">
                            <dl className="grid grid-cols-12 gap-3 text-sm">
                                <div className="col-span-12 sm:col-span-6">
                                    <dt className="text-xs text-gray-500 dark:text-gray-400">
                                        Zona propia de la sucursal
                                    </dt>
                                    <dd className="mt-1 font-mono text-xs break-all text-gray-800 dark:text-gray-200">
                                        {branch?.timezone ?? 'Sin zona propia'}
                                    </dd>
                                </div>
                                <div className="col-span-12 sm:col-span-6">
                                    <dt className="text-xs text-gray-500 dark:text-gray-400">
                                        Zona de la organización
                                    </dt>
                                    <dd className="mt-1 font-mono text-xs break-all text-gray-800 dark:text-gray-200">
                                        {organization.timezone ?? 'Sin zona configurada'}
                                    </dd>
                                </div>
                                <div className="col-span-12 sm:col-span-6">
                                    <dt className="text-xs text-gray-500 dark:text-gray-400">
                                        Zona efectiva
                                    </dt>
                                    <dd className="mt-1 font-mono text-xs break-all text-gray-800 dark:text-gray-200">
                                        {branch === undefined
                                            ? 'Se definirá al guardar'
                                            : (branch.timezone_effective ?? 'Sin zona disponible')}
                                    </dd>
                                </div>
                                <div className="col-span-12 sm:col-span-6">
                                    <dt className="text-xs text-gray-500 dark:text-gray-400">
                                        Origen
                                    </dt>
                                    <dd className="mt-1 text-xs text-gray-800 dark:text-gray-200">
                                        {branch?.timezone_origin_label ?? 'Sin zona'}
                                    </dd>
                                </div>
                            </dl>
                            {branch?.timezone_message !== null && branch?.timezone_message && (
                                <p className="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                    {branch.timezone_message}
                                </p>
                            )}
                            <p className="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                Dejar el campo vacío significa heredar la zona horaria de la
                                organización. Puedes establecer una zona propia o volver a
                                heredarla.
                            </p>
                        </div>
                    </div>

                    <label className="col-span-12 inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.is_active}
                            onChange={(event) => form.setData('is_active', event.target.checked)}
                        />
                        Sucursal activa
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
