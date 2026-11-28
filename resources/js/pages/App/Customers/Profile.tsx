import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { CustomerProfileProps, SharedProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';

type TabKey = 'general' | 'visitas' | 'compras' | 'lealtad' | 'cronologia';

const tabs: Array<{ key: TabKey; label: string }> = [
    { key: 'general', label: 'Información' },
    { key: 'visitas', label: 'Visitas y servicios' },
    { key: 'compras', label: 'Compras' },
    { key: 'lealtad', label: 'Lealtad' },
    { key: 'cronologia', label: 'Cronología' },
];

function Detail({ label, value }: { label: string; value: string | null | undefined }) {
    return (
        <div>
            <dt className="text-xs tracking-[0.04em] text-gray-500 uppercase dark:text-gray-400">
                {label}
            </dt>
            <dd className="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">
                {value || '—'}
            </dd>
        </div>
    );
}

function Card({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="tail-card overflow-hidden">
            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                <h2 className="text-base font-medium text-gray-800 dark:text-white/90">{title}</h2>
            </div>
            <div className="card-body p-5 sm:p-6">{children}</div>
        </section>
    );
}

export default function CustomerProfile({ profile }: CustomerProfileProps) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const [tab, setTab] = useState<TabKey>('general');
    const base = tenant === null ? '' : `/app/${tenant.slug}/customers`;
    const { customer, access, visits, services, commercial, loyalty, timeline, filters } = profile;

    const canUpdate = permissions.includes('customers.update');
    const canDelete = permissions.includes('customers.delete');

    const urlFor = (overrides: Record<string, number>) => {
        const params = new URLSearchParams();

        if (filters.branch !== null) {
            params.set('branch', filters.branch);
        }

        params.set('page', String(overrides.page ?? filters.page));
        params.set('services_page', String(overrides.services_page ?? filters.services_page));
        params.set('events_page', String(overrides.events_page ?? filters.events_page));
        params.set('loyalty_page', String(overrides.loyalty_page ?? filters.loyalty_page));

        return `${base}/${customer.public_id}?${params.toString()}`;
    };

    const rankingLabel = (
        ranking: { name: string | null; count: number; ambiguous: boolean } | null,
    ) => {
        if (ranking === null) return 'Sin datos';
        if (ranking.ambiguous || ranking.name === null) {
            return `No determinado (${ranking.count} registros empatados)`;
        }

        return `${ranking.name} (${ranking.count})`;
    };

    return (
        <AppLayout>
            <Head title={`Perfil de ${customer.full_name}`} />

            <PageHeader
                eyebrow="Clientes"
                title={`Perfil de ${customer.full_name}`}
                description="Ficha integral construida solo con registros reales del tenant."
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Link href={base} className="btn-quiet">
                            Volver
                        </Link>
                        {canUpdate && (
                            <ButtonLink href={`${base}/${customer.public_id}/edit`}>
                                Editar
                            </ButtonLink>
                        )}
                        {canUpdate && (
                            <ButtonLink href={`${base}/${customer.public_id}/loyalty-card`}>
                                Tarjeta
                            </ButtonLink>
                        )}
                        {canDelete && (
                            <ButtonLink href={`${base}/${customer.public_id}/duplicates`}>
                                Duplicados
                            </ButtonLink>
                        )}
                    </div>
                }
            />

            <div className="mt-6 flex flex-wrap items-center gap-3">
                <StatusBadge active={customer.is_active} />
                <span className="text-sm text-gray-500 dark:text-gray-400">
                    {visits.completed} visitas completadas
                </span>
                <span className="text-sm text-gray-500 dark:text-gray-400">
                    Zona horaria: {access.timezone}
                </span>
            </div>

            <div className="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card title="Última visita">
                    <p className="text-xl font-semibold text-gray-800 dark:text-white">
                        {visits.last_visit
                            ? `${visits.last_visit.date} ${visits.last_visit.time}`
                            : 'Sin visitas'}
                    </p>
                </Card>
                <Card title="Próxima cita">
                    <p className="text-xl font-semibold text-gray-800 dark:text-white">
                        {visits.next_appointment
                            ? `${visits.next_appointment.date} ${visits.next_appointment.time}`
                            : 'Sin cita programada'}
                    </p>
                </Card>
                <Card title="Frecuencia">
                    <p className="text-xl font-semibold text-gray-800 dark:text-white">
                        {visits.frequency}
                    </p>
                </Card>
                <Card title="Historial comercial">
                    <p className="text-xl font-semibold text-gray-800 dark:text-white">
                        No disponible
                    </p>
                </Card>
            </div>

            <div className="mt-8" role="tablist" aria-label="Secciones del perfil">
                <div className="flex flex-wrap gap-2 border-b border-gray-200 dark:border-gray-800">
                    {tabs.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            role="tab"
                            aria-selected={tab === item.key}
                            className={`rounded-t-lg px-4 py-2 text-sm font-medium transition ${
                                tab === item.key
                                    ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                                    : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'
                            }`}
                            onClick={() => setTab(item.key)}
                        >
                            {item.label}
                        </button>
                    ))}
                </div>
            </div>

            <div className="mt-6 space-y-6" role="tabpanel">
                {tab === 'general' && (
                    <>
                        <Card title="Datos del cliente">
                            <dl className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                                <Detail label="Correo" value={customer.email} />
                                <Detail label="Teléfono" value={customer.phone} />
                                <Detail label="Cliente desde" value={customer.created_at} />
                                <Detail label="Usuario vinculado" value={customer.user?.name} />
                                <Detail
                                    label="Perfiles fusionados"
                                    value={String(customer.merged_profile_count)}
                                />
                                <Detail
                                    label="Tarjeta de lealtad"
                                    value={
                                        customer.has_loyalty_card === null
                                            ? 'Consulta restringida'
                                            : customer.has_loyalty_card
                                              ? 'Emitida'
                                              : 'No emitida'
                                    }
                                />
                            </dl>
                            {customer.notes && (
                                <p className="mt-6 rounded-xl bg-gray-50 p-4 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">
                                    {customer.notes}
                                </p>
                            )}
                        </Card>

                        <Card title="Preferencias observadas">
                            <dl className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                                <Detail
                                    label="Barbero más frecuente"
                                    value={rankingLabel(visits.favorite_barber)}
                                />
                                <Detail
                                    label="Sucursal más visitada"
                                    value={rankingLabel(visits.most_visited_branch)}
                                />
                                <Detail
                                    label="Servicios más solicitados"
                                    value={
                                        visits.most_requested_services.length === 0
                                            ? 'Sin datos'
                                            : visits.most_requested_services
                                                  .map(
                                                      (service) =>
                                                          `${service.name} (${service.count})`,
                                                  )
                                                  .join(', ')
                                    }
                                />
                            </dl>
                            <p className="mt-5 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                Se infieren solo de citas completadas. Si hay empate o hay menos de
                                dos visitas, se marca como no determinado.
                            </p>
                        </Card>

                        <Card title="Alcance de la consulta">
                            <dl className="grid gap-5 sm:grid-cols-2">
                                <Detail label="Permiso base" value={access.base_permission} />
                                <Detail
                                    label="Datos de lealtad"
                                    value={access.loyalty_visible ? 'Visibles' : 'Restringidos'}
                                />
                                <Detail
                                    label="Restricciones por sucursal"
                                    value="Ninguna configurada"
                                />
                                <Detail label="Ámbito" value={access.data_scope} />
                            </dl>
                        </Card>
                    </>
                )}

                {tab === 'visitas' && (
                    <>
                        <Card title="Resumen de visitas">
                            <dl className="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                                <Detail
                                    label="Citas registradas"
                                    value={String(visits.total_appointments)}
                                />
                                <Detail label="Completadas" value={String(visits.completed)} />
                                <Detail label="Canceladas" value={String(visits.cancelled)} />
                                <Detail label="No shows" value={String(visits.no_show)} />
                                <Detail
                                    label="Días desde la última visita"
                                    value={
                                        visits.recency_days === null
                                            ? 'Sin datos'
                                            : String(visits.recency_days)
                                    }
                                />
                                <Detail
                                    label="Promedio entre visitas"
                                    value={
                                        visits.average_days_between_visits === null
                                            ? 'Sin datos'
                                            : `${visits.average_days_between_visits} días`
                                    }
                                />
                                <Detail
                                    label="Última visita"
                                    value={
                                        visits.last_visit
                                            ? `${visits.last_visit.date} ${visits.last_visit.time}`
                                            : '—'
                                    }
                                />
                                <Detail
                                    label="Próxima cita"
                                    value={
                                        visits.next_appointment
                                            ? `${visits.next_appointment.date} ${visits.next_appointment.time}`
                                            : '—'
                                    }
                                />
                            </dl>
                        </Card>

                        <section className="tail-card overflow-hidden">
                            <div className="card-header border-b border-gray-200 dark:border-gray-800">
                                <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                    Historial de servicios
                                </h2>
                            </div>
                            {services.data.length === 0 ? (
                                <div className="p-5 sm:p-6">
                                    <EmptyState
                                        title="Sin servicios registrados"
                                        description="Las citas completadas con servicios aparecerán aquí."
                                    />
                                </div>
                            ) : (
                                <div className="card-body p-0">
                                    <div className="table-wrap">
                                        <table className="w-full min-w-[760px]">
                                            <caption className="sr-only">
                                                Servicios realizados
                                            </caption>
                                            <thead className="table-head">
                                                <tr>
                                                    <th scope="col" className="px-5 py-4">
                                                        Fecha
                                                    </th>
                                                    <th scope="col" className="px-5 py-4">
                                                        Servicio
                                                    </th>
                                                    <th scope="col" className="px-5 py-4">
                                                        Barbero
                                                    </th>
                                                    <th scope="col" className="px-5 py-4">
                                                        Sucursal
                                                    </th>
                                                    <th scope="col" className="px-5 py-4">
                                                        Precio de catálogo
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {services.data.map((service) => (
                                                    <tr className="table-row" key={service.key}>
                                                        <td className="table-cell">
                                                            {service.date} {service.time}
                                                        </td>
                                                        <td className="table-cell">
                                                            {service.service}
                                                        </td>
                                                        <td className="table-cell">
                                                            {service.barber ?? '—'}
                                                        </td>
                                                        <td className="table-cell">
                                                            {service.branch ?? '—'}
                                                        </td>
                                                        <td className="table-cell">
                                                            {service.catalog_price}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            )}
                            <div className="px-5 pb-5 sm:px-6 sm:pb-6">
                                <Pagination
                                    current_page={services.current_page}
                                    last_page={services.last_page}
                                    from={services.from}
                                    to={services.to}
                                    total={services.total}
                                    urlFor={(page) => urlFor({ services_page: page })}
                                />
                                <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                    Los importes son referencias de catálogo, no comprobantes de
                                    cobro.
                                </p>
                            </div>
                        </section>
                    </>
                )}

                {tab === 'compras' && (
                    <Card title="Historial comercial">
                        <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                            {commercial.notice} {commercial.unavailable_metrics[0]?.reason}
                        </div>
                        <ul className="mt-5 grid gap-3 sm:grid-cols-2">
                            {commercial.unavailable_metrics.map((metric) => (
                                <li
                                    key={metric.key}
                                    className="rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                                >
                                    <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                        {metric.label}
                                    </p>
                                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        No disponible
                                    </p>
                                </li>
                            ))}
                        </ul>
                    </Card>
                )}

                {tab === 'lealtad' && (
                    <Card title="Lealtad">
                        {!loyalty.available ? (
                            <EmptyState title="Datos no disponibles" description={loyalty.notice} />
                        ) : (
                            <>
                                <p className="text-sm text-gray-600 dark:text-gray-300">
                                    {loyalty.notice}
                                </p>
                                {loyalty.program && (
                                    <p className="mt-3 text-sm font-medium text-gray-800 dark:text-white/90">
                                        Programa: {loyalty.program.name}
                                    </p>
                                )}
                                {loyalty.summary && (
                                    <dl className="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-5">
                                        <Detail
                                            label="Disponibles"
                                            value={String(loyalty.summary.available_points)}
                                        />
                                        <Detail
                                            label="Por vencer"
                                            value={String(loyalty.summary.expiring_points)}
                                        />
                                        <Detail
                                            label="Próximo vencimiento"
                                            value={loyalty.summary.nearest_expiration_date}
                                        />
                                        <Detail
                                            label="Históricos"
                                            value={String(loyalty.summary.historical_points)}
                                        />
                                        <Detail
                                            label="Revertidos"
                                            value={String(loyalty.summary.reverted_points)}
                                        />
                                    </dl>
                                )}
                                <div className="mt-6">
                                    <h3 className="text-sm font-medium text-gray-800 dark:text-white/90">
                                        Movimientos
                                    </h3>
                                    {loyalty.history.data.length === 0 ? (
                                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                            No hay movimientos registrados.
                                        </p>
                                    ) : (
                                        <ul className="mt-3 divide-y divide-gray-100 dark:divide-gray-800">
                                            {loyalty.history.data.map((movement, index) => (
                                                <li
                                                    key={`${movement.date}-${index}`}
                                                    className="py-3"
                                                >
                                                    <div className="flex flex-wrap justify-between gap-2">
                                                        <span className="text-sm text-gray-700 dark:text-gray-300">
                                                            {movement.description}
                                                        </span>
                                                        <span className="text-sm font-medium text-gray-800 dark:text-white/90">
                                                            +{movement.credited_points} / -
                                                            {movement.debited_points}
                                                        </span>
                                                    </div>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                    <Pagination
                                        current_page={loyalty.history.current_page}
                                        last_page={loyalty.history.last_page}
                                        from={loyalty.history.from}
                                        to={loyalty.history.to}
                                        total={loyalty.history.total}
                                        urlFor={(page) => urlFor({ loyalty_page: page })}
                                    />
                                </div>
                            </>
                        )}
                    </Card>
                )}

                {tab === 'cronologia' && (
                    <section className="tail-card overflow-hidden">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Cronología del cliente
                            </h2>
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            {timeline.data.length === 0 ? (
                                <EmptyState
                                    title="Sin eventos"
                                    description="No hay citas, servicios ni movimientos visibles para este cliente."
                                />
                            ) : (
                                <ol className="space-y-4">
                                    {timeline.data.map((event) => (
                                        <li
                                            key={event.key}
                                            className="rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                                        {event.description}
                                                    </p>
                                                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                        {event.date} {event.time} · {event.type}
                                                    </p>
                                                </div>
                                                <span className="text-xs font-medium text-gray-600 dark:text-gray-300">
                                                    {event.status}
                                                </span>
                                            </div>
                                            {event.points && (
                                                <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                    +{event.points.credited} / -
                                                    {event.points.debited} puntos
                                                </p>
                                            )}
                                        </li>
                                    ))}
                                </ol>
                            )}
                            <Pagination
                                current_page={timeline.current_page}
                                last_page={timeline.last_page}
                                from={timeline.from}
                                to={timeline.to}
                                total={timeline.total}
                                urlFor={(page) => urlFor({ events_page: page })}
                            />
                        </div>
                    </section>
                )}
            </div>
        </AppLayout>
    );
}
