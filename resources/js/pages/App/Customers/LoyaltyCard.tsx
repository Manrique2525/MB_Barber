import LoyaltyCardScanner from '@/components/app/LoyaltyCardScanner';
import PageHeader from '@/components/app/PageHeader';
import { confirmAction } from '@/services/alerts';
import AppLayout from '@/layouts/AppLayout';
import type { LoyaltyCardProps, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import QRCode from 'qrcode';
import { useEffect, useState } from 'react';

export default function CustomerLoyaltyCard({
    customer,
    card,
    token,
    loyaltyPending,
}: LoyaltyCardProps) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const appBase = tenant === null ? '' : `/app/${tenant.slug}`;
    const base = `${appBase}/customers`;
    const canManage = permissions.includes('loyalty_cards.manage');
    const canValidate = permissions.includes('loyalty_cards.validate');
    const [visibleToken, setVisibleToken] = useState<string | null>(token);
    const [qr, setQr] = useState<string | null>(null);
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        setVisibleToken(token);
        setCopied(false);
    }, [token]);

    useEffect(() => {
        if (visibleToken === null) {
            setQr(null);
            return;
        }

        let active = true;
        QRCode.toDataURL(visibleToken, {
            width: 320,
            margin: 2,
            color: { dark: '#111827', light: '#FFFFFF' },
        })
            .then((url) => {
                if (active) setQr(url);
            })
            .catch(() => {
                if (active) setQr(null);
            });

        return () => {
            active = false;
        };
    }, [visibleToken]);

    const issue = () => router.post(`${base}/${customer.public_id}/loyalty-card`);

    const rotate = async () => {
        await confirmAction({
            title: '¿Rotar el código de la tarjeta?',
            description:
                'El código actual dejará de ser válido. Deberás mostrar el nuevo código al cliente.',
            confirmLabel: 'Rotar código',
            onConfirm: () => router.patch(`${base}/${customer.public_id}/loyalty-card/rotate`),
        });
    };

    const copy = async () => {
        if (visibleToken === null) return;
        try {
            await navigator.clipboard.writeText(visibleToken);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };

    const dismissToken = () => {
        setVisibleToken(null);
        setQr(null);
        setCopied(false);
    };

    return (
        <AppLayout>
            <Head title={`Tarjeta de ${customer.full_name}`} />

            <PageHeader
                eyebrow="Clientes"
                title={`Tarjeta de ${customer.full_name}`}
                description="Una tarjeta por cliente y barbería. El código QR es opaco y solo se almacena su hash."
                actions={
                    <Link href={base} className="btn-quiet">
                        Volver
                    </Link>
                }
            />

            <div className="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            {card === null ? 'Tarjeta no emitida' : 'Tarjeta virtual'}
                        </h2>
                    </div>
                    <div className="card-body p-5 sm:p-6">
                        {card === null ? (
                            <div className="rounded-2xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                                <p className="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                    Emitir una tarjeta genera un código QR único para este perfil.
                                </p>
                                {canManage && (
                                    <button
                                        type="button"
                                        className="btn-primary mt-4"
                                        onClick={issue}
                                    >
                                        Emitir tarjeta
                                    </button>
                                )}
                            </div>
                        ) : (
                            <div className="grid gap-6 sm:grid-cols-[220px_minmax(0,1fr)] sm:items-center">
                                <div className="flex justify-center rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-white">
                                    {qr === null ? (
                                        <div className="flex size-44 items-center justify-center text-center text-xs text-gray-500">
                                            QR disponible al emitir o rotar el código.
                                        </div>
                                    ) : (
                                        <img
                                            src={qr}
                                            alt="Código QR de la tarjeta"
                                            className="size-44"
                                        />
                                    )}
                                </div>
                                <div className="space-y-4">
                                    {visibleToken !== null && (
                                        <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
                                            <p className="text-xs font-medium tracking-[0.04em] text-amber-800 uppercase dark:text-amber-300">
                                                Código mostrado una sola vez
                                            </p>
                                            <code className="mt-2 block text-sm break-all text-amber-900 dark:text-amber-200">
                                                {visibleToken}
                                            </code>
                                            <p className="mt-2 text-xs leading-5 text-amber-800 dark:text-amber-300">
                                                Muéstralo al cliente ahora. Si se pierde, rota la
                                                tarjeta: no se puede recuperar.
                                            </p>
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                <button
                                                    type="button"
                                                    className="btn-secondary"
                                                    onClick={copy}
                                                >
                                                    {copied ? 'Copiado' : 'Copiar código'}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="btn-quiet"
                                                    onClick={dismissToken}
                                                >
                                                    Ya entregué el código
                                                </button>
                                            </div>
                                        </div>
                                    )}
                                    <dl className="grid gap-3 text-sm">
                                        <div>
                                            <dt className="text-gray-500 dark:text-gray-400">
                                                Identificador
                                            </dt>
                                            <dd className="font-medium text-gray-800 dark:text-white/90">
                                                {card.public_id}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-gray-500 dark:text-gray-400">
                                                Sufijo del código
                                            </dt>
                                            <dd className="font-medium text-gray-800 dark:text-white/90">
                                                •••• {card.token_hint}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-gray-500 dark:text-gray-400">
                                                Emitida
                                            </dt>
                                            <dd className="font-medium text-gray-800 dark:text-white/90">
                                                {card.issued_at ?? '—'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-gray-500 dark:text-gray-400">
                                                Última rotación
                                            </dt>
                                            <dd className="font-medium text-gray-800 dark:text-white/90">
                                                {card.rotated_at ?? '—'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt className="text-gray-500 dark:text-gray-400">
                                                Perfiles fusionados
                                            </dt>
                                            <dd className="font-medium text-gray-800 dark:text-white/90">
                                                {card.merged_customer_count}
                                            </dd>
                                        </div>
                                    </dl>
                                    {canManage && (
                                        <button
                                            type="button"
                                            className="btn-secondary"
                                            onClick={rotate}
                                        >
                                            Rotar código
                                        </button>
                                    )}
                                </div>
                            </div>
                        )}
                    </div>
                </section>

                <aside className="tail-card h-fit overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Límites de la decisión
                        </h2>
                    </div>
                    <div className="card-body space-y-3 p-5 text-sm leading-6 text-gray-500 sm:p-6 dark:text-gray-400">
                        <p>{loyaltyPending}</p>
                        <p>
                            La tarjeta identifica al cliente dentro de esta barbería. No comparte
                            saldos ni programas con otras organizaciones.
                        </p>
                        <p>
                            Si el cliente pierde el código, rota la tarjeta. No se guarda el código
                            original.
                        </p>
                    </div>
                </aside>
            </div>

            {canValidate && <LoyaltyCardScanner endpoint={`${appBase}/loyalty-card/validate`} />}
        </AppLayout>
    );
}
