import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import FormField from '@/components/app/FormField';
import PageHeader from '@/components/app/PageHeader';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import DatePicker from '@/components/forms/DatePicker';
import AppLayout from '@/layouts/AppLayout';
import type { SharedProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface Branch {
    public_id: string;
    name: string;
}

interface Schedule {
    public_id: string;
    branch: { public_id: string | null; name: string | null };
    day_of_week: number;
    start_time_local: string;
    end_time_local: string;
    crosses_midnight: boolean;
    is_active: boolean;
    effective_from: string | null;
    effective_until: string | null;
}

interface Props extends SharedProps {
    barber: { public_id: string; full_name: string; is_active: boolean };
    branches: Branch[];
    branch_timezones: Record<string, string>;
    timezone: string;
    schedules: Schedule[];
}

const days = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

export default function SchedulesIndex({
    barber,
    branches,
    branch_timezones,
    timezone,
    schedules,
}: Props) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const base = tenant ? `/app/${tenant.slug}` : '';
    const canManage = permissions.includes('barber_schedules.manage');
    const form = useForm({
        branch_public_id: branches[0]?.public_id ?? '',
        day_of_week: 1,
        start_time_local: '09:00',
        end_time_local: '18:00',
        crosses_midnight: false,
        is_active: true,
        effective_from: '',
        effective_until: '',
    });
    const effectiveTimezone = branch_timezones[form.data.branch_public_id] ?? timezone;

    const create = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            effective_from: data.effective_from || null,
            effective_until: data.effective_until || null,
        }));
        form.post(`${base}/barbers/${barber.public_id}/schedules`, { preserveScroll: true });
    };

    return (
        <AppLayout>
            <Head title={`Horarios - ${barber.full_name}`} />
            <PageHeader
                eyebrow="Agenda"
                title={`Horarios de ${barber.full_name}`}
                description="Horarios locales por sucursal. Convención ISO: lunes=1 ... domingo=7."
            />
            <div className="mt-6 grid grid-cols-12 items-start gap-4 md:gap-6">
                {canManage && (
                    <form
                        onSubmit={create}
                        aria-busy={form.processing}
                        className="tail-card col-span-12 overflow-hidden xl:col-span-4"
                    >
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Nuevo horario
                            </h2>
                        </div>
                        <div className="card-body space-y-4 p-5 sm:p-6">
                            <AdvancedSelect<string>
                                label="Sucursal"
                                required
                                isClearable={false}
                                options={branches.map((branch) => ({
                                    value: branch.public_id,
                                    label: branch.name,
                                }))}
                                value={form.data.branch_public_id || null}
                                onChange={(value) => form.setData('branch_public_id', value ?? '')}
                                error={form.errors.branch_public_id}
                            />
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                Zona horaria efectiva de la sucursal: {effectiveTimezone}
                            </p>

                            <AdvancedSelect<number>
                                label="Día"
                                required
                                isClearable={false}
                                options={[1, 2, 3, 4, 5, 6, 7].map((day) => ({
                                    value: day,
                                    label: days[day],
                                }))}
                                value={form.data.day_of_week}
                                onChange={(value) => form.setData('day_of_week', value ?? 1)}
                                error={form.errors.day_of_week}
                            />

                            <div className="grid grid-cols-2 gap-4">
                                <FormField
                                    label="Inicio"
                                    error={form.errors.start_time_local}
                                    required
                                >
                                    <input
                                        type="time"
                                        className="input"
                                        value={form.data.start_time_local}
                                        onChange={(event) =>
                                            form.setData('start_time_local', event.target.value)
                                        }
                                    />
                                </FormField>
                                <FormField label="Fin" error={form.errors.end_time_local} required>
                                    <input
                                        type="time"
                                        className="input"
                                        value={form.data.end_time_local}
                                        onChange={(event) =>
                                            form.setData('end_time_local', event.target.value)
                                        }
                                    />
                                </FormField>
                            </div>

                            <div className="grid grid-cols-2 gap-4">
                                <DatePicker
                                    label="Vigente desde"
                                    name="effective_from"
                                    value={form.data.effective_from}
                                    onChange={(value) =>
                                        form.setData('effective_from', value ?? '')
                                    }
                                    error={form.errors.effective_from}
                                />
                                <DatePicker
                                    label="Vigente hasta"
                                    name="effective_until"
                                    value={form.data.effective_until}
                                    onChange={(value) =>
                                        form.setData('effective_until', value ?? '')
                                    }
                                    error={form.errors.effective_until}
                                />
                            </div>

                            <div className="flex flex-wrap gap-4">
                                <label className="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                                    <input
                                        type="checkbox"
                                        className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                                        checked={form.data.crosses_midnight}
                                        onChange={(event) =>
                                            form.setData('crosses_midnight', event.target.checked)
                                        }
                                    />
                                    Cruza medianoche
                                </label>
                                <label className="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                                    <input
                                        type="checkbox"
                                        className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                                        checked={form.data.is_active}
                                        onChange={(event) =>
                                            form.setData('is_active', event.target.checked)
                                        }
                                    />
                                    Activo
                                </label>
                            </div>
                            {(form.errors.crosses_midnight || form.errors.is_active) && (
                                <div className="flex flex-wrap gap-3" role="alert">
                                    {form.errors.crosses_midnight && (
                                        <span className="error-text text-[0.75rem]">
                                            {form.errors.crosses_midnight}
                                        </span>
                                    )}
                                    {form.errors.is_active && (
                                        <span className="error-text text-[0.75rem]">
                                            {form.errors.is_active}
                                        </span>
                                    )}
                                </div>
                            )}
                        </div>
                        <div className="card-footer flex justify-end border-t border-gray-200 dark:border-gray-800">
                            <button
                                type="submit"
                                className="btn-primary"
                                disabled={form.processing}
                            >
                                {form.processing ? 'Agregando...' : 'Agregar'}
                            </button>
                        </div>
                    </form>
                )}

                <div className="col-span-12 min-w-0 xl:col-span-8">
                    <section className="tail-card overflow-hidden">
                        <div className="card-header flex items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Horarios
                            </h2>
                            <span className="text-sm text-gray-500 tabular-nums dark:text-gray-400">
                                {schedules.length} registrados
                            </span>
                        </div>
                        {schedules.length === 0 ? (
                            <EmptyState
                                title="Sin horarios registrados"
                                description="Agrega un horario para completar la agenda del barbero."
                                compact
                            />
                        ) : (
                            <div className="table-wrap">
                                <table className="w-full min-w-[700px]">
                                    <caption className="sr-only">Horarios del barbero</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Día
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Sucursal
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Horario
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Vigencia
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Estado
                                            </th>
                                            {canManage && (
                                                <th scope="col" className="px-5 py-4">
                                                    Acciones
                                                </th>
                                            )}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {schedules.map((schedule) => (
                                            <tr className="table-row" key={schedule.public_id}>
                                                <td className="table-cell">
                                                    {days[schedule.day_of_week]}
                                                </td>
                                                <td className="table-cell">
                                                    {schedule.branch?.name ?? '—'}
                                                </td>
                                                <td className="table-cell whitespace-nowrap">
                                                    {schedule.start_time_local} -{' '}
                                                    {schedule.end_time_local}
                                                    {schedule.crosses_midnight ? ' (+1 día)' : ''}
                                                </td>
                                                <td className="table-cell whitespace-nowrap">
                                                    {schedule.effective_from || '—'} /{' '}
                                                    {schedule.effective_until || '—'}
                                                </td>
                                                <td className="table-cell">
                                                    <span
                                                        className={`status-badge ${schedule.is_active ? 'status-success' : 'status-neutral'}`}
                                                    >
                                                        {schedule.is_active ? 'Activo' : 'Inactivo'}
                                                    </span>
                                                </td>
                                                {canManage && (
                                                    <td className="table-cell">
                                                        <DeleteButton
                                                            href={`${base}/barbers/${barber.public_id}/schedules/${schedule.public_id}`}
                                                            label={`${days[schedule.day_of_week]} ${schedule.start_time_local}`}
                                                            resource="horario"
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
