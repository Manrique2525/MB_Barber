import PageHeader from '@/components/app/PageHeader';
import { confirmAction } from '@/services/alerts';
import AppLayout from '@/layouts/AppLayout';
import type { CustomerDuplicatesProps, SharedProps } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function CustomerDuplicates({
    source,
    candidates,
    canMerge,
    blockedNotice,
}: CustomerDuplicatesProps) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/customers`;
    const form = useForm({
        destination_public_id: '',
        reason: '',
        idempotency_key: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        void confirmAction({
            title: '¿Fusionar estos perfiles?',
            description:
                'El perfil origen se conservará como referencia. La operación es auditada.',
            confirmLabel: 'Fusionar',
            onConfirm: () => form.post(`${base}/${source.public_id}/merge`),
        });
    };

    return (
        <AppLayout>
            <Head title={`Duplicados de ${source.full_name}`} />

            <PageHeader
                eyebrow="Clientes"
                title={`Duplicados de ${source.full_name}`}
                description="La coincidencia exacta solo genera candidatos. La fusión es manual, auditada y exclusiva de esta organización."
                actions={
                    <Link href={`${base}/${source.public_id}/edit`} className="btn-quiet">
                        Volver
                    </Link>
                }
            />

            <div className="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Perfiles candidatos
                        </h2>
                    </div>
                    {candidates.length === 0 ? (
                        <div className="card-body p-5 sm:p-6">
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                No hay candidatos con los datos actuales del perfil.
                            </p>
                        </div>
                    ) : (
                        <div className="card-body grid gap-4 p-5 sm:p-6">
                            {candidates.map((candidate) => (
                                <article
                                    key={candidate.public_id}
                                    className="rounded-2xl border border-gray-200 p-5 dark:border-gray-800"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h3 className="font-medium text-gray-800 dark:text-white/90">
                                                {candidate.full_name}
                                            </h3>
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                Coincidencia por {candidate.signals.join(', ')}.
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            className="btn-secondary"
                                            disabled={!canMerge || form.processing}
                                            onClick={() => {
                                                form.setData(
                                                    'destination_public_id',
                                                    candidate.public_id,
                                                );
                                                document
                                                    .getElementById('merge-form')
                                                    ?.scrollIntoView({
                                                        behavior: 'smooth',
                                                    });
                                            }}
                                        >
                                            Seleccionar
                                        </button>
                                    </div>
                                    <dl className="mt-4 grid gap-3 text-xs text-gray-500 sm:grid-cols-3 dark:text-gray-400">
                                        <div>
                                            <dt>Cuenta global</dt>
                                            <dd className="mt-1 font-medium text-gray-800 dark:text-white/90">
                                                {candidate.has_global_account
                                                    ? 'Vinculada'
                                                    : 'Invitado'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt>Tarjeta</dt>
                                            <dd className="mt-1 font-medium text-gray-800 dark:text-white/90">
                                                {candidate.has_loyalty_card
                                                    ? 'Presente'
                                                    : 'Sin tarjeta'}
                                            </dd>
                                        </div>
                                        <div>
                                            <dt>Reservaciones</dt>
                                            <dd className="mt-1 font-medium text-gray-800 dark:text-white/90">
                                                {candidate.appointments_count}
                                            </dd>
                                        </div>
                                    </dl>
                                </article>
                            ))}
                        </div>
                    )}
                </section>

                <aside className="tail-card h-fit overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Fusionar perfiles
                        </h2>
                    </div>
                    <form
                        id="merge-form"
                        onSubmit={submit}
                        className="card-body space-y-4 p-5 sm:p-6"
                    >
                        {!canMerge && (
                            <p className="status-warning rounded-xl border p-3 text-sm">
                                Necesitas permiso para eliminar clientes y autorizar la fusión.
                            </p>
                        )}
                        <label className="block">
                            <span className="label">Perfil destino</span>
                            <select
                                className="input"
                                value={form.data.destination_public_id}
                                onChange={(event) =>
                                    form.setData('destination_public_id', event.target.value)
                                }
                                disabled={!canMerge}
                            >
                                <option value="">Selecciona un candidato</option>
                                {candidates.map((candidate) => (
                                    <option key={candidate.public_id} value={candidate.public_id}>
                                        {candidate.full_name}
                                    </option>
                                ))}
                            </select>
                            {form.errors.destination_public_id && (
                                <span className="mt-1 block text-xs text-red-600 dark:text-red-400">
                                    {form.errors.destination_public_id}
                                </span>
                            )}
                        </label>
                        <label className="block">
                            <span className="label">Motivo</span>
                            <textarea
                                className="textarea"
                                value={form.data.reason}
                                onChange={(event) => form.setData('reason', event.target.value)}
                                maxLength={500}
                                disabled={!canMerge}
                            />
                            {form.errors.reason && (
                                <span className="mt-1 block text-xs text-red-600 dark:text-red-400">
                                    {form.errors.reason}
                                </span>
                            )}
                        </label>
                        <label className="block">
                            <span className="label">Clave de idempotencia</span>
                            <input
                                className="input"
                                value={form.data.idempotency_key}
                                onChange={(event) =>
                                    form.setData('idempotency_key', event.target.value)
                                }
                                maxLength={80}
                                disabled={!canMerge}
                                placeholder="Opcional"
                            />
                        </label>
                        <button
                            type="submit"
                            className="btn-primary w-full"
                            disabled={
                                !canMerge ||
                                form.processing ||
                                form.data.destination_public_id === ''
                            }
                        >
                            {form.processing ? 'Fusionando...' : 'Fusionar en el destino'}
                        </button>
                        <p className="text-xs leading-5 text-gray-500 dark:text-gray-400">
                            {blockedNotice}
                        </p>
                    </form>
                </aside>
            </div>
        </AppLayout>
    );
}
