import FormField from '@/components/app/FormField';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import AppLayout from '@/layouts/AppLayout';
import type { SharedProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { useId, type FormEvent } from 'react';

interface SettingPayload {
    public_id: string;
    branch_id: number | null;
    slot_interval_minutes: number;
    min_booking_notice_minutes: number;
    max_booking_horizon_days: number;
    cancellation_window_minutes: number;
    no_show_tolerance_minutes: number;
    allow_public_booking: boolean;
    default_assignment_mode: string;
    allow_midnight_crossing: boolean;
    is_active: boolean;
}
interface BranchRow {
    public_id: string;
    name: string;
    is_active: boolean;
    setting: SettingPayload | null;
}
interface Props extends SharedProps {
    globalSetting: SettingPayload | null;
    branches: BranchRow[];
    defaults: SettingPayload;
}

function SettingForm({
    initial,
    endpoint,
    label,
}: {
    initial: SettingPayload;
    endpoint: string;
    label: string;
}) {
    const form = useForm({ ...initial });
    const id = useId();
    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        form.put(endpoint, { preserveScroll: true });
    };
    return (
        <form onSubmit={onSubmit} aria-busy={form.processing} className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <div>
                    <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                        {label}
                    </h2>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Parámetros de reservación
                    </p>
                </div>
            </div>
            <div className="card-body">
                <div className="grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<number>
                            label="Intervalo de presentación"
                            placeholder="Seleccionar intervalo"
                            isClearable={false}
                            options={[5, 10, 15, 20, 30, 60].map((value) => ({
                                value,
                                label: `${value} minutos`,
                            }))}
                            value={form.data.slot_interval_minutes}
                            onChange={(value) => form.setData('slot_interval_minutes', value ?? 15)}
                            error={form.errors.slot_interval_minutes}
                        />
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <FormField
                            label="Anticipación mínima (min)"
                            error={form.errors.min_booking_notice_minutes}
                        >
                            <input
                                id={`${id}-notice`}
                                type="number"
                                className="input"
                                value={form.data.min_booking_notice_minutes}
                                onChange={(e) =>
                                    form.setData(
                                        'min_booking_notice_minutes',
                                        Number(e.target.value),
                                    )
                                }
                                min={0}
                                max={10080}
                            />
                        </FormField>
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <FormField
                            label="Horizonte máximo (días)"
                            error={form.errors.max_booking_horizon_days}
                        >
                            <input
                                id={`${id}-horizon`}
                                type="number"
                                className="input"
                                value={form.data.max_booking_horizon_days}
                                onChange={(e) =>
                                    form.setData('max_booking_horizon_days', Number(e.target.value))
                                }
                                min={1}
                                max={365}
                            />
                        </FormField>
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <FormField
                            label="Ventana cancelación (min)"
                            error={form.errors.cancellation_window_minutes}
                        >
                            <input
                                id={`${id}-cancellation`}
                                type="number"
                                className="input"
                                value={form.data.cancellation_window_minutes}
                                onChange={(e) =>
                                    form.setData(
                                        'cancellation_window_minutes',
                                        Number(e.target.value),
                                    )
                                }
                                min={0}
                                max={10080}
                            />
                        </FormField>
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <FormField
                            label="Tolerancia no-show (min)"
                            error={form.errors.no_show_tolerance_minutes}
                        >
                            <input
                                id={`${id}-tolerance`}
                                type="number"
                                className="input"
                                value={form.data.no_show_tolerance_minutes}
                                onChange={(e) =>
                                    form.setData(
                                        'no_show_tolerance_minutes',
                                        Number(e.target.value),
                                    )
                                }
                                min={0}
                                max={240}
                            />
                        </FormField>
                    </div>
                    <div className="col-span-12 sm:col-span-6 xl:col-span-4">
                        <AdvancedSelect<string>
                            label="Asignación por defecto"
                            placeholder="Seleccionar modo"
                            isClearable={false}
                            options={[
                                { value: 'manual', label: 'Manual' },
                                { value: 'automatic', label: 'Automática' },
                            ]}
                            value={form.data.default_assignment_mode}
                            onChange={(value) =>
                                form.setData('default_assignment_mode', value ?? 'manual')
                            }
                            error={form.errors.default_assignment_mode}
                        />
                    </div>
                </div>
            </div>
            <div className="card-footer flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap gap-4 text-sm text-gray-600 dark:text-gray-400">
                    <label className="inline-flex items-center gap-2">
                        <input
                            type="checkbox"
                            className="size-4 rounded-control border-gray-300 text-brand-500 focus:ring-brand-500/20"
                            checked={form.data.allow_public_booking}
                            onChange={(e) => form.setData('allow_public_booking', e.target.checked)}
                        />
                        Reserva pública
                    </label>
                    <label className="inline-flex items-center gap-2">
                        <input
                            type="checkbox"
                            className="size-4 rounded-control border-gray-300 text-brand-500 focus:ring-brand-500/20"
                            checked={form.data.allow_midnight_crossing}
                            onChange={(e) =>
                                form.setData('allow_midnight_crossing', e.target.checked)
                            }
                        />
                        Permitir cruce de medianoche
                    </label>
                    <label className="inline-flex items-center gap-2">
                        <input
                            type="checkbox"
                            className="size-4 rounded-control border-gray-300 text-brand-500 focus:ring-brand-500/20"
                            checked={form.data.is_active}
                            onChange={(e) => form.setData('is_active', e.target.checked)}
                        />
                        Activa
                    </label>
                </div>
                {(form.errors.allow_public_booking ||
                    form.errors.allow_midnight_crossing ||
                    form.errors.is_active) && (
                    <div className="flex flex-wrap gap-3" role="alert">
                        {form.errors.allow_public_booking && (
                            <span className="error-text text-[0.75rem]">
                                {form.errors.allow_public_booking}
                            </span>
                        )}
                        {form.errors.allow_midnight_crossing && (
                            <span className="error-text text-[0.75rem]">
                                {form.errors.allow_midnight_crossing}
                            </span>
                        )}
                        {form.errors.is_active && (
                            <span className="error-text text-[0.75rem]">
                                {form.errors.is_active}
                            </span>
                        )}
                    </div>
                )}
                <button type="submit" className="btn-primary" disabled={form.processing}>
                    {form.processing ? 'Guardando...' : 'Guardar'}
                </button>
            </div>
        </form>
    );
}

export default function BookingSettingsEdit({ globalSetting, branches, defaults }: Props) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const base = tenant ? `/app/${tenant.slug}` : '';
    const canManage = permissions.includes('booking_settings.manage');
    const initial = globalSetting ?? defaults;
    return (
        <AppLayout>
            <Head title="Configuración de agenda" />
            <PageHeader
                eyebrow="Agenda"
                title="Configuración de reservaciones"
                description="Configuración global por tenant y override opcional por sucursal. Los cambios no alteran reservas existentes."
            />
            <div className="grid grid-cols-12 gap-4 md:gap-6">
                {canManage ? (
                    <div className="col-span-12">
                        <SettingForm
                            initial={initial as any}
                            label="Configuración global"
                            endpoint={`${base}/booking-settings`}
                        />
                    </div>
                ) : (
                    <div className="tail-card col-span-12 overflow-hidden">
                        <div className="card-body text-sm text-gray-500 dark:text-gray-400">
                            No tienes permiso para editar la configuración global.
                        </div>
                    </div>
                )}
                <section className="tail-card col-span-12 overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Overrides por sucursal
                        </h2>
                    </div>
                    <div className="card-body">
                        <div className="grid grid-cols-12 gap-4 md:gap-6">
                            {branches.map((b) => (
                                <div
                                    key={b.public_id}
                                    className="col-span-12 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/5"
                                >
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="text-base font-medium text-gray-800 dark:text-white/90">
                                            {b.name}{' '}
                                            {!b.is_active && (
                                                <span className="text-sm text-gray-500 dark:text-gray-400">
                                                    (inactiva)
                                                </span>
                                            )}
                                        </p>
                                        <StatusBadge tone={b.setting ? 'success' : 'neutral'}>
                                            {b.setting ? 'Override' : 'Global'}
                                        </StatusBadge>
                                    </div>
                                    {canManage ? (
                                        <div className="mt-4">
                                            <SettingForm
                                                initial={(b.setting ?? defaults) as any}
                                                label={
                                                    b.setting
                                                        ? 'Override activo'
                                                        : 'Usa configuración global (guardar crea override)'
                                                }
                                                endpoint={`${base}/booking-settings/branches/${b.public_id}`}
                                            />
                                        </div>
                                    ) : (
                                        <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">
                                            {b.setting
                                                ? 'Override configurado.'
                                                : 'Hereda configuración global.'}
                                        </p>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
