import CustomerLoyalty from '@/components/customer/CustomerLoyalty';
import CustomerLayout from '@/layouts/CustomerLayout';
import type { CustomerShopProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

export default function CustomerShop({
    tenant,
    profile,
    card,
    loyaltyNotice,
    loyalty,
}: CustomerShopProps) {
    return (
        <CustomerLayout>
            <Head title={`Mi perfil en ${tenant.name}`} />

            <div className="max-w-4xl">
                <Link href="/mi-cuenta" className="btn-quiet">
                    Volver a mis barberías
                </Link>

                <div className="mt-6">
                    <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                        {tenant.name}
                    </p>
                    <h1 className="mt-1 text-2xl font-semibold text-gray-800 dark:text-white/90">
                        Mi perfil
                    </h1>
                </div>

                <div className="mt-8 grid gap-5 lg:grid-cols-2">
                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Datos visibles
                            </h2>
                        </div>
                        <dl className="card-body space-y-4 p-5 text-sm sm:p-6">
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Nombre</dt>
                                <dd className="mt-1 font-medium text-gray-800 dark:text-white/90">
                                    {profile.full_name}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Correo</dt>
                                <dd className="mt-1 font-medium text-gray-800 dark:text-white/90">
                                    {profile.email ?? 'No registrado'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-gray-500 dark:text-gray-400">Cliente desde</dt>
                                <dd className="mt-1 font-medium text-gray-800 dark:text-white/90">
                                    {profile.created_at ?? '—'}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Tarjeta virtual
                            </h2>
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            {card === null ? (
                                <p className="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                    Esta barbería aún no ha emitido una tarjeta.
                                </p>
                            ) : (
                                <div className="rounded-2xl border border-brand-200 bg-brand-50 p-5 dark:border-brand-500/30 dark:bg-brand-500/10">
                                    <p className="text-xs tracking-[0.16em] text-brand-700 uppercase dark:text-brand-300">
                                        CódigoVisible
                                    </p>
                                    <p className="mt-3 text-2xl font-semibold tracking-[0.3em] text-brand-800 dark:text-brand-200">
                                        •••• {card.token_hint}
                                    </p>
                                    <p className="mt-3 text-xs text-brand-700 dark:text-brand-300">
                                        Emitida: {card.issued_at ?? '—'}
                                    </p>
                                </div>
                            )}
                            <p className="mt-4 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                {loyaltyNotice}
                            </p>
                        </div>
                    </section>
                </div>

                <section className="mt-10" aria-labelledby="customer-loyalty-title">
                    <div className="mb-4">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            Lealtad
                        </p>
                        <h2
                            id="customer-loyalty-title"
                            className="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90"
                        >
                            Mis puntos
                        </h2>
                    </div>
                    <CustomerLoyalty loyalty={loyalty} />
                </section>
            </div>
        </CustomerLayout>
    );
}
