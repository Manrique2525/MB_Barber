import EmptyState from '@/components/app/EmptyState';
import CustomerLayout from '@/layouts/CustomerLayout';
import type { CustomerDashboardProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

export default function CustomerDashboard({ profiles, accountNotice }: CustomerDashboardProps) {
    return (
        <CustomerLayout>
            <Head title="Mis barberías" />

            <div className="max-w-4xl">
                <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                    Portal del cliente
                </p>
                <h1 className="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">
                    Mis barberías
                </h1>
                <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                    {accountNotice}
                </p>

                <section className="tail-card mt-8 overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Perfiles disponibles
                        </h2>
                    </div>
                    {profiles.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title="Sin perfiles activos"
                                description="Cuando una barbería te vincule a tu identidad global, aparecerá aquí."
                            />
                        </div>
                    ) : (
                        <div className="card-body grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                            {profiles.map((profile) => (
                                <article
                                    key={profile.customer_public_id}
                                    className="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900"
                                >
                                    <p className="text-sm text-gray-500 dark:text-gray-400">
                                        {profile.tenant.name}
                                    </p>
                                    <h3 className="mt-1 text-lg font-medium text-gray-800 dark:text-white/90">
                                        {profile.full_name}
                                    </h3>
                                    <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                        {profile.has_loyalty_card
                                            ? 'Tarjeta virtual activa'
                                            : 'Sin tarjeta virtual'}
                                    </p>
                                    <Link
                                        href={`/mi-cuenta/tiendas/${profile.tenant.slug}`}
                                        className="btn-secondary mt-4 inline-flex"
                                    >
                                        Entrar a esta barbería
                                    </Link>
                                </article>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </CustomerLayout>
    );
}
