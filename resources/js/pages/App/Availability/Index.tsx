import PageHeader from '@/components/app/PageHeader';
import EmptyState from '@/components/app/EmptyState';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import DatePicker from '@/components/forms/DatePicker';
import AppLayout from '@/layouts/AppLayout';
import { todayCalendarDateInTimeZone } from '@/lib/date';
import type { SharedProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface Branch {
    public_id: string;
    name: string;
}

interface Barber {
    public_id: string;
    name: string;
}

interface Service {
    id: number;
    public_id: string;
    name: string;
    duration_minutes: number;
    buffer_before_minutes: number;
    buffer_after_minutes: number;
}

interface Slot {
    start_at_utc: string;
    end_at_utc: string;
    occupied_start_at_utc: string;
    occupied_end_at_utc: string;
    start_local: string;
    end_local: string;
}

interface BarberAvailability {
    public_id: string;
    name: string;
    slots: Slot[];
}

interface ServiceSummary {
    occupied_minutes: number;
    total_duration_minutes: number;
    buffer_before_minutes: number;
    buffer_after_minutes: number;
}

interface AvailabilityResult {
    timezone: string;
    service_summary: ServiceSummary;
    barbers: BarberAvailability[];
}

interface Props extends SharedProps {
    branches: Branch[];
    branch_timezones: Record<string, string>;
    barbers: Barber[];
    services: Service[];
    timezone: string;
    limitsToOwnBarber: boolean;
}

export default function AvailabilityIndex({
    branches,
    branch_timezones,
    barbers,
    services,
    timezone,
    limitsToOwnBarber,
}: Props) {
    const { tenant } = usePage<SharedProps>().props;
    const base = tenant ? `/app/${tenant.slug}` : '';
    const [branch, setBranch] = useState(branches[0]?.public_id ?? '');
    const [barber, setBarber] = useState(() =>
        limitsToOwnBarber ? (barbers[0]?.public_id ?? '') : '',
    );
    const effectiveTimezone = branch_timezones[branch] ?? timezone;
    const [date, setDate] = useState(() => todayCalendarDateInTimeZone(timezone));
    const [selected, setSelected] = useState<number[]>(services[0] ? [services[0].id] : []);
    const [loading, setLoading] = useState(false);
    const [result, setResult] = useState<AvailabilityResult | null>(null);
    const [error, setError] = useState<string | null>(null);

    const load = async () => {
        setLoading(true);
        setError(null);
        setResult(null);
        const params = new URLSearchParams({
            branch_public_id: branch,
            date,
            ...(barber ? { barber_public_id: barber } : {}),
        });
        selected.forEach((id) => params.append('service_ids[]', String(id)));

        try {
            const response = await fetch(`${base}/availability/slots?${params.toString()}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                setError(
                    response.status === 403
                        ? 'No tienes permiso para consultar esta disponibilidad.'
                        : response.status === 422
                          ? 'Los filtros seleccionados no son válidos.'
                          : 'No se pudo consultar la disponibilidad. Intenta de nuevo.',
                );
                return;
            }
            const json: unknown = await response.json();
            setResult(json as AvailabilityResult);
        } catch {
            setError('No se pudo consultar la disponibilidad. Intenta de nuevo.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <AppLayout>
            <Head title="Disponibilidad" />
            <PageHeader
                eyebrow="Agenda"
                title="Disponibilidad"
                description="Consulta disponibilidad real por sucursal, barbero, fecha y servicios. No crea reservaciones."
            />
            <div className="mt-6 grid grid-cols-12 items-start gap-4 md:gap-6">
                <div className="tail-card col-span-12 overflow-hidden lg:col-span-4">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Filtros de consulta
                        </h2>
                    </div>
                    <div className="card-body space-y-4 p-5 sm:p-6">
                        <AdvancedSelect<string>
                            label="Sucursal"
                            name="branch_public_id"
                            isClearable={false}
                            options={branches.map((item) => ({
                                value: item.public_id,
                                label: item.name,
                            }))}
                            value={branch}
                            onChange={(value) => setBranch(value ?? '')}
                        />

                        <AdvancedSelect<string>
                            label="Barbero"
                            name="barber_public_id"
                            placeholder={
                                limitsToOwnBarber ? 'Solo tu perfil' : 'Todos los barberos activos'
                            }
                            isDisabled={limitsToOwnBarber}
                            options={barbers.map((item) => ({
                                value: item.public_id,
                                label: item.name,
                            }))}
                            value={barber || null}
                            onChange={(value) => setBarber(value ?? '')}
                        />

                        <DatePicker
                            label="Fecha"
                            name="date"
                            value={date}
                            onChange={(value) => setDate(value ?? '')}
                        />

                        <AdvancedSelect<number>
                            isMulti
                            label="Servicios"
                            name="service_ids"
                            isClearable={false}
                            placeholder="Seleccionar servicios"
                            options={services.map((item) => ({
                                value: item.id,
                                label: `${item.name} (${item.duration_minutes} min)`,
                            }))}
                            value={selected}
                            onChange={setSelected}
                        />

                        <button
                            type="button"
                            className="btn-primary w-full"
                            onClick={() => void load()}
                            disabled={loading || !branch || !date || selected.length === 0}
                        >
                            {loading ? 'Consultando...' : 'Consultar disponibilidad'}
                        </button>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            Zona horaria efectiva de la sucursal: {effectiveTimezone}
                        </p>
                        {error && (
                            <p className="error-text" role="alert">
                                {error}
                            </p>
                        )}
                        {loading && (
                            <p className="text-sm text-gray-500 dark:text-gray-400" role="status">
                                Consultando disponibilidad...
                            </p>
                        )}
                    </div>
                    <div className="card-footer border-t border-gray-200 text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
                        La consulta no crea reservaciones.
                    </div>
                </div>

                <section
                    aria-busy={loading}
                    className="tail-card col-span-12 overflow-hidden lg:col-span-8"
                >
                    <div className="card-header flex items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Resultados
                        </h2>
                        <span className="text-sm text-gray-500 dark:text-gray-400">
                            {result ? `${result.barbers.length} barberos` : 'Sin consultar'}
                        </span>
                    </div>
                    <div className="card-body p-5 sm:p-6">
                        {!result ? (
                            <EmptyState
                                title="Sin consultar"
                                description="Selecciona filtros y consulta disponibilidad."
                                compact
                            />
                        ) : result.barbers.length === 0 ? (
                            <EmptyState
                                title="Sin resultados"
                                description="No hay barberos disponibles con los filtros seleccionados."
                                compact
                            />
                        ) : (
                            <div className="space-y-5">
                                <div className="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm leading-6 text-gray-600 dark:border-gray-800 dark:bg-white/5 dark:text-gray-400">
                                    Zona efectiva:{' '}
                                    <span className="font-medium text-gray-800 dark:text-white/90">
                                        {result.timezone}
                                    </span>{' '}
                                    · Ocupación estimada:{' '}
                                    <span className="font-medium text-gray-800 tabular-nums dark:text-white/90">
                                        {result.service_summary?.occupied_minutes} min
                                    </span>{' '}
                                    (servicio {result.service_summary?.total_duration_minutes} +
                                    buffer antes {result.service_summary?.buffer_before_minutes} +
                                    buffer después {result.service_summary?.buffer_after_minutes})
                                </div>
                                {result.barbers.map((item) => (
                                    <div
                                        key={item.public_id}
                                        className="border-b border-gray-200 pb-4 last:border-0 last:pb-0 dark:border-gray-800"
                                    >
                                        <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                            {item.name}
                                        </p>
                                        <div className="mt-2 flex flex-wrap gap-2">
                                            {item.slots.length === 0 ? (
                                                <span className="text-sm text-gray-500 dark:text-gray-400">
                                                    Sin horarios disponibles.
                                                </span>
                                            ) : (
                                                item.slots.map((slot) => (
                                                    <span
                                                        key={slot.start_at_utc}
                                                        className="status-badge status-neutral tabular-nums"
                                                    >
                                                        {slot.start_local} - {slot.end_local}
                                                    </span>
                                                ))
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
