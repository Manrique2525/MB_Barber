import StatusBadge from '@/components/app/StatusBadge';
import AuthLayout from '@/layouts/AuthLayout';
import type { SelectTenantProps } from '@/types';
import { Head, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

export default function SelectTenant({ tenants, user }: SelectTenantProps) {
    const [tenantId, setTenantId] = useState<number | null>(null);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (tenantId !== null) {
            router.post('/select-tenant', { tenant_id: tenantId });
        }
    };

    return (
        <AuthLayout
            title="Selecciona un tenant"
            description={`${user.name} tiene acceso a ${tenants.length} espacio${tenants.length === 1 ? '' : 's'} activo${tenants.length === 1 ? '' : 's'}. La selección debe ser explícita.`}
        >
            <Head title="Seleccionar tenant" />

            <form onSubmit={submit} className="space-y-5">
                <div>
                    <p className="mb-3 text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                        Espacios disponibles
                    </p>
                    <div className="space-y-2">
                        {tenants.map((tenant) => {
                            const selected = tenantId === tenant.id;

                            return (
                                <button
                                    key={tenant.id}
                                    type="button"
                                    aria-pressed={selected}
                                    onClick={() => setTenantId(tenant.id)}
                                    className={`flex w-full items-center justify-between gap-3 rounded-xl border px-4 py-3 text-left transition ${
                                        selected
                                            ? 'border-brand-500 bg-brand-50 dark:bg-brand-500/10'
                                            : 'border-gray-200 bg-white hover:border-brand-300 dark:border-gray-800 dark:bg-white/3 dark:hover:border-brand-800'
                                    }`}
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate text-sm font-medium text-gray-800 dark:text-white/90">
                                            {tenant.name}
                                        </span>
                                        <span className="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                            /{tenant.slug}
                                        </span>
                                    </span>
                                    <StatusBadge tone="info">{tenant.role}</StatusBadge>
                                </button>
                            );
                        })}
                    </div>
                </div>

                <button type="submit" className="btn-primary w-full" disabled={tenantId === null}>
                    Continuar
                </button>
            </form>
        </AuthLayout>
    );
}
