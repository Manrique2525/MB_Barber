import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import FormField from '@/components/app/FormField';
import PageHeader from '@/components/app/PageHeader';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import AppLayout from '@/layouts/AppLayout';
import type { SharedProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Branch {
    public_id: string;
    name: string;
}

interface TimeOff {
    public_id: string;
    branch: { public_id: string; name: string } | null;
    type: string;
    start_at_utc: string;
    end_at_utc: string;
    start_local: string;
    end_local: string;
    local_timezone: string;
    reason: string | null;
}

interface Props extends SharedProps {
    barber: { public_id: string; full_name: string; is_active: boolean };
    branches: Branch[];
    timezone: string;
    timeOffs: TimeOff[];
}

const types: Record<string, string> = {
    day_off: 'Día libre',
    vacation: 'Vacaciones',
    sick_leave: 'Incapacidad',
    personal: 'Personal',
    block: 'Bloqueo administrativo',
    exception: 'Excepción',
};

export default function TimeOffsIndex({ barber, branches, timezone, timeOffs }: Props) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const base = tenant ? `/app/${tenant.slug}` : '';
    const canManage = permissions.includes('barber_time_offs.manage');
    const form = useForm({
        branch_public_id: '',
        type: 'day_off',
        start_at_local: '',
        end_at_local: '',
        local_timezone: timezone,
        reason: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            branch_public_id: data.branch_public_id || null,
            start_at_local: data.start_at_local.replace('T', ' ') + ':00',
            end_at_local: data.end_at_local.replace('T', ' ') + ':00',
            reason: data.reason || null,
        }));
        form.post(`${base}/barbers/${barber.public_id}/time-offs`, { preserveScroll: true });
    };

    return (
        <AppLayout>
            <Head title={`Ausencias - ${barber.full_name}`} />
            <PageHeader
                eyebrow="Agenda"
                title={`Ausencias de ${barber.full_name}`}
                description="Registra descansos, vacaciones, bloqueos y excepciones. Los horarios se interpretan en la zona horaria indicada."
            />
            <div className="mt-6 grid grid-cols-12 items-start gap-4 md:gap-6">
                {canManage && (
                    <form
                        onSubmit={submit}
                        aria-busy={form.processing}
                        className="tail-card col-span-12 overflow-hidden xl:col-span-4"
                    >
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Nueva ausencia
                            </h2>
                        </div>
                        <div className="card-body space-y-4 p-5 sm:p-6">
                            <AdvancedSelect<string>
                                label="Tipo"
                                required
                                isClearable={false}
                                options={Object.entries(types).map(([value, label]) => ({
                                    value,
                                    label,
                                }))}
                                value={form.data.type}
                                onChange={(value) => form.setData('type', value ?? 'day_off')}
                                error={form.errors.type}
                            />

                            <AdvancedSelect<string>
                                label="Sucursal (opcional)"
                                placeholder="Todas / no aplica"
                                options={branches.map((branch) => ({
                                    value: branch.public_id,
                                    label: branch.name,
                                }))}
                                value={form.data.branch_public_id || null}
                                onChange={(value) => form.setData('branch_public_id', value ?? '')}
                                error={form.errors.branch_public_id}
                            />

                            <FormField
                                label="Inicio local"
                                error={form.errors.start_at_local}
                                required
                            >
                                <input
                                    type="datetime-local"
                                    className="input"
                                    value={form.data.start_at_local}
                                    onChange={(event) =>
                                        form.setData('start_at_local', event.target.value)
                                    }
                                />
                            </FormField>
                            <FormField label="Fin local" error={form.errors.end_at_local} required>
                                <input
                                    type="datetime-local"
                                    className="input"
                                    value={form.data.end_at_local}
                                    onChange={(event) =>
                                        form.setData('end_at_local', event.target.value)
                                    }
                                />
                            </FormField>
                            <label className="block">
                                <span className="label">Zona horaria</span>
                                <input
                                    className="input"
                                    value={form.data.local_timezone}
                                    onChange={(event) =>
                                        form.setData('local_timezone', event.target.value)
                                    }
                                />
                                {form.errors.local_timezone && (
                                    <span className="error-text block text-[0.75rem]" role="alert">
                                        {form.errors.local_timezone}
                                    </span>
                                )}
                            </label>
                            <label className="block">
                                <span className="label">Motivo interno</span>
                                <input
                                    className="input"
                                    value={form.data.reason}
                                    onChange={(event) => form.setData('reason', event.target.value)}
                                    maxLength={255}
                                />
                                {form.errors.reason && (
                                    <span className="error-text block text-[0.75rem]" role="alert">
                                        {form.errors.reason}
                                    </span>
                                )}
                            </label>
                        </div>
                        <div className="card-footer flex justify-end border-t border-gray-200 dark:border-gray-800">
                            <button
                                type="submit"
                                className="btn-primary"
                                disabled={form.processing}
                            >
                                {form.processing ? 'Registrando...' : 'Registrar'}
                            </button>
                        </div>
                    </form>
                )}

                <div className="col-span-12 min-w-0 xl:col-span-8">
                    <section className="tail-card overflow-hidden">
                        <div className="card-header flex items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Ausencias
                            </h2>
                            <span className="text-sm text-gray-500 tabular-nums dark:text-gray-400">
                                {timeOffs.length} registradas
                            </span>
                        </div>
                        {timeOffs.length === 0 ? (
                            <EmptyState
                                title="Sin ausencias registradas"
                                description="Registra una ausencia para bloquear horarios del barbero."
                                compact
                            />
                        ) : (
                            <div className="table-wrap">
                                <table className="w-full min-w-[760px]">
                                    <caption className="sr-only">Ausencias del barbero</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Tipo
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Inicio local
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Fin local
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Sucursal
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Motivo
                                            </th>
                                            {canManage && (
                                                <th scope="col" className="px-5 py-4">
                                                    Acciones
                                                </th>
                                            )}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {timeOffs.map((timeOff) => (
                                            <tr className="table-row" key={timeOff.public_id}>
                                                <td className="table-cell">
                                                    <span className="status-badge status-info">
                                                        {types[timeOff.type] ?? timeOff.type}
                                                    </span>
                                                </td>
                                                <td className="table-cell whitespace-nowrap">
                                                    {timeOff.start_local}
                                                </td>
                                                <td className="table-cell whitespace-nowrap">
                                                    {timeOff.end_local}
                                                </td>
                                                <td className="table-cell">
                                                    {timeOff.branch?.name ?? '—'}
                                                </td>
                                                <td className="table-cell">
                                                    {timeOff.reason ?? '—'}
                                                </td>
                                                {canManage && (
                                                    <td className="table-cell">
                                                        <DeleteButton
                                                            href={`${base}/barbers/${barber.public_id}/time-offs/${timeOff.public_id}`}
                                                            label={`${types[timeOff.type] ?? timeOff.type} ${timeOff.start_local}`}
                                                            resource="ausencia"
                                                            gender="feminine"
                                                        />
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </div>
            </div>
        </AppLayout>
    );
}
