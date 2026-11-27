import EmptyState from '@/components/app/EmptyState';
import StatusBadge from '@/components/app/StatusBadge';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformDashboardProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const resultTones = {
    success: 'success',
    failure: 'danger',
    denied: 'warning',
} as const;

function dateFormatter(timeZone: string): Intl.DateTimeFormat {
    return new Intl.DateTimeFormat('es-MX', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone,
    });
}

function formatDate(value: string | null, formatter: Intl.DateTimeFormat): string {
    if (value === null) {
        return 'Sin información disponible';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? 'Sin información disponible' : formatter.format(date);
}

export default function PlatformDashboard({
    platformAuth,
    platform,
    metrics,
    errors,
    flash,
}: PlatformDashboardProps) {
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    const formatter = dateFormatter(metrics.time_zone);
    const numberFormatter = new Intl.NumberFormat('es-MX');
    const errorMessage = flash.error ?? Object.values(errors)[0] ?? null;
    const canViewOrganizations =
        platformAuth?.permissions.includes('platform.organizations.view') ?? false;
    const canViewAudit = platformAuth?.permissions.includes('platform.audit.view') ?? false;
    const canViewAdmins = platformAuth?.permissions.includes('platform.admins.view') ?? false;
    const canViewPlans = platformAuth?.permissions.includes('platform.plans.view') ?? false;
    const hasModuleLinks = canViewOrganizations || canViewAudit || canViewAdmins || canViewPlans;
    const catalog = metrics.catalog;
    const catalogPublishedVersions =
        catalog?.billing_periods.reduce((total, item) => total + item.value, 0) ?? 0;

    return (
        <PlatformLayout>
            <Head title="Panel de plataforma" />

            <PlatformBreadcrumbs items={[{ label: 'Plataforma' }, { label: 'Resumen' }]} />

            <section className="mb-6">
                <h2 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                    Panel ejecutivo
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Información real de plataforma con corte generado el{' '}
                    {formatDate(metrics.generated_at, formatter)}. Zona horaria:{' '}
                    <span className="font-mono">{metrics.time_zone}</span>.
                </p>
            </section>

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Actualizando información del panel…
                </div>
            )}

            {errorMessage && (
                <div
                    className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300"
                    role="alert"
                >
                    {errorMessage}
                </div>
            )}

            <section aria-labelledby="indicadores" className="mb-6">
                <h3
                    id="indicadores"
                    className="mb-4 text-base leading-6 font-semibold text-gray-800 dark:text-white/90"
                >
                    Indicadores
                </h3>
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {metrics.metrics.map((metric) => (
                        <article
                            className="tail-card p-5"
                            key={metric.key}
                            title={metric.description}
                        >
                            <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                {metric.label}
                            </p>
                            <p className="mt-3 text-3xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                {numberFormatter.format(metric.value)}
                            </p>
                            <p className="mt-2 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                {metric.description}
                            </p>
                        </article>
                    ))}
                </div>
            </section>

            {catalog !== null && (
                <section
                    aria-labelledby="catalogo-planes"
                    className="tail-card mb-6 overflow-hidden"
                >
                    <div className="card-header flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3
                                id="catalogo-planes"
                                className="text-base leading-6 font-medium text-gray-800 dark:text-white/90"
                            >
                                Catálogo de planes
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Estado real del catálogo S2, sin suscripciones, ingresos ni
                                comparaciones históricas.
                            </p>
                        </div>
                        {canViewPlans && (
                            <Link
                                href="/sistema/planes"
                                className="text-sm text-brand-600 hover:underline dark:text-brand-400"
                                preserveScroll
                            >
                                Ver catálogo
                            </Link>
                        )}
                    </div>

                    <div className="card-body space-y-6 p-5 sm:p-6">
                        <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
                            {catalog.metrics.map((metric) => (
                                <article
                                    className="rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/[0.02]"
                                    key={metric.key}
                                    title={metric.description}
                                >
                                    <p className="text-xs leading-5 font-medium text-gray-500 dark:text-gray-400">
                                        {metric.label}
                                    </p>
                                    <p className="mt-2 text-2xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                        {numberFormatter.format(metric.value)}
                                    </p>
                                </article>
                            ))}
                        </div>

                        <div className="grid grid-cols-12 gap-4 md:gap-6">
                            <div className="col-span-12 lg:col-span-7">
                                <h4 className="text-sm font-medium text-gray-800 dark:text-white/90">
                                    Versiones publicadas por periodicidad
                                </h4>
                                {catalogPublishedVersions === 0 ? (
                                    <div className="mt-3">
                                        <EmptyState
                                            compact
                                            title="Sin versiones publicadas"
                                            description="Todavía no hay versiones publicadas para distribuir por periodicidad."
                                        />
                                    </div>
                                ) : (
                                    <ul className="mt-3 space-y-3">
                                        {catalog.billing_periods.map((period) => {
                                            const percentage =
                                                catalogPublishedVersions === 0
                                                    ? 0
                                                    : Math.round(
                                                          (period.value /
                                                              catalogPublishedVersions) *
                                                              100,
                                                      );

                                            return (
                                                <li key={period.key}>
                                                    <div className="flex items-center justify-between gap-3 text-sm">
                                                        <span className="text-gray-700 dark:text-gray-300">
                                                            {period.label}
                                                        </span>
                                                        <span className="text-gray-800 tabular-nums dark:text-white/90">
                                                            {numberFormatter.format(period.value)} ·{' '}
                                                            {percentage}%
                                                        </span>
                                                    </div>
                                                    <div className="mt-2 h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">
                                                        <div
                                                            className="h-full rounded-full bg-brand-500"
                                                            style={{ width: `${percentage}%` }}
                                                        />
                                                    </div>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}
                            </div>

                            <div className="col-span-12 lg:col-span-5">
                                <h4 className="text-sm font-medium text-gray-800 dark:text-white/90">
                                    Clasificación de precios
                                </h4>
                                <div className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                                    <div className="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
                                        <p className="text-xs text-gray-500 dark:text-gray-400">
                                            Gratuitos
                                        </p>
                                        <p className="mt-1 text-xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                            {numberFormatter.format(catalog.pricing.free)}
                                        </p>
                                    </div>
                                    <div className="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
                                        <p className="text-xs text-gray-500 dark:text-gray-400">
                                            De pago
                                        </p>
                                        <p className="mt-1 text-xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                            {numberFormatter.format(catalog.pricing.paid)}
                                        </p>
                                    </div>
                                    <div className="rounded-xl border border-gray-200 p-3 dark:border-gray-800">
                                        <p className="text-xs text-gray-500 dark:text-gray-400">
                                            Sin precios válidos
                                        </p>
                                        <p className="mt-1 text-xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                            {numberFormatter.format(
                                                catalog.pricing.without_valid_prices,
                                            )}
                                        </p>
                                    </div>
                                </div>
                                <p className="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">
                                    Se clasifica cada plan con su última versión publicada y precios
                                    MXN válidos; no se calculan ingresos.
                                </p>
                            </div>
                        </div>

                        <div className="border-t border-gray-200 pt-5 dark:border-gray-800">
                            <h4 className="text-sm font-medium text-gray-800 dark:text-white/90">
                                Actividad reciente del catálogo
                            </h4>
                            {catalog.recent_events.length === 0 ? (
                                <div className="mt-3">
                                    <EmptyState
                                        compact
                                        title="Sin eventos del catálogo"
                                        description="Todavía no hay altas, publicaciones ni descontinuaciones registradas."
                                    />
                                </div>
                            ) : (
                                <ul className="mt-3 divide-y divide-gray-200 rounded-xl border border-gray-200 dark:divide-gray-800 dark:border-gray-800">
                                    {catalog.recent_events.map((event, index) => (
                                        <li
                                            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                                            key={`${event.created_at ?? 'sin-fecha'}-${index}`}
                                        >
                                            <div className="min-w-0">
                                                <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                                    {event.action_label}
                                                </p>
                                                <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                    {event.actor_name ??
                                                        event.actor_role ??
                                                        'Sistema'}
                                                    {event.entity_type_label !== null &&
                                                        ` · ${event.entity_type_label}`}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <StatusBadge
                                                    tone={
                                                        resultTones[
                                                            event.result as keyof typeof resultTones
                                                        ] ?? 'neutral'
                                                    }
                                                >
                                                    {event.result_label}
                                                </StatusBadge>
                                                <time className="text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                                    {formatDate(event.created_at, formatter)}
                                                </time>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>
                </section>
            )}

            {hasModuleLinks && (
                <section className="tail-card mb-6 overflow-hidden" aria-labelledby="accesos">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3
                            id="accesos"
                            className="text-base leading-6 font-medium text-gray-800 dark:text-white/90"
                        >
                            Accesos disponibles
                        </h3>
                    </div>
                    <div className="card-body flex flex-wrap gap-2">
                        {canViewOrganizations && (
                            <Link
                                href="/sistema/organizaciones"
                                className="btn-secondary"
                                preserveScroll
                            >
                                Organizaciones
                            </Link>
                        )}
                        {canViewPlans && (
                            <Link href="/sistema/planes" className="btn-secondary" preserveScroll>
                                Catálogo de planes
                            </Link>
                        )}
                        {canViewAdmins && (
                            <Link
                                href="/sistema/administradores"
                                className="btn-secondary"
                                preserveScroll
                            >
                                Administradores
                            </Link>
                        )}
                        {canViewAudit && (
                            <Link
                                href="/sistema/auditoria"
                                className="btn-secondary"
                                preserveScroll
                            >
                                Auditoría
                            </Link>
                        )}
                    </div>
                </section>
            )}

            <div className="grid grid-cols-12 gap-4 md:gap-6">
                <section
                    className="tail-card col-span-12 overflow-hidden xl:col-span-7"
                    aria-labelledby="actividad-reciente"
                >
                    <div className="card-header flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3
                                id="actividad-reciente"
                                className="text-base leading-6 font-medium text-gray-800 dark:text-white/90"
                            >
                                Actividad administrativa reciente
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Últimos {metrics.recent_events.length} eventos de auditoría de
                                plataforma.
                            </p>
                        </div>
                        {canViewAudit && (
                            <Link
                                href="/sistema/auditoria"
                                className="text-sm text-brand-600 hover:underline dark:text-brand-400"
                            >
                                Ver auditoría
                            </Link>
                        )}
                    </div>

                    {metrics.recent_events.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                compact
                                title="Sin eventos registrados"
                                description="Todavía no hay eventos en la auditoría de plataforma."
                            />
                        </div>
                    ) : (
                        <ul className="divide-y divide-gray-200 dark:divide-gray-800">
                            {metrics.recent_events.map((event, index) => (
                                <li
                                    className="px-5 py-4"
                                    key={`${event.created_at ?? 'sin-fecha'}-${index}`}
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                                {event.action_label}
                                            </p>
                                            <p className="mt-0.5 font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                                                {event.action}
                                            </p>
                                            <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                {event.actor_name ?? event.actor_role ?? 'Sistema'}
                                                {event.entity_type_label !== null &&
                                                    ` · ${event.entity_type_label}`}
                                            </p>
                                        </div>
                                        <div className="flex flex-col items-end gap-2">
                                            <StatusBadge
                                                tone={
                                                    resultTones[
                                                        event.result as keyof typeof resultTones
                                                    ] ?? 'neutral'
                                                }
                                            >
                                                {event.result_label}
                                            </StatusBadge>
                                            <time className="text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                                {formatDate(event.created_at, formatter)}
                                            </time>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section
                    className="tail-card col-span-12 overflow-hidden xl:col-span-5"
                    aria-labelledby="organizaciones-recientes"
                >
                    <div className="card-header flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3
                                id="organizaciones-recientes"
                                className="text-base leading-6 font-medium text-gray-800 dark:text-white/90"
                            >
                                Organizaciones recientes
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Últimas {metrics.recent_organizations.length} organizaciones
                                creadas.
                            </p>
                        </div>
                        {canViewOrganizations && (
                            <Link
                                href="/sistema/organizaciones"
                                className="text-sm text-brand-600 hover:underline dark:text-brand-400"
                            >
                                Ver directorio
                            </Link>
                        )}
                    </div>

                    {metrics.recent_organizations.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                compact
                                title="Sin organizaciones registradas"
                                description="Todavía no hay organizaciones en el directorio de plataforma."
                            />
                        </div>
                    ) : (
                        <ul className="divide-y divide-gray-200 dark:divide-gray-800">
                            {metrics.recent_organizations.map((organization) => (
                                <li className="px-5 py-4" key={organization.public_id}>
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            {canViewOrganizations ? (
                                                <Link
                                                    href={`/sistema/organizaciones/${organization.public_id}`}
                                                    className="text-sm font-medium text-brand-600 hover:underline dark:text-brand-400"
                                                >
                                                    {organization.name}
                                                </Link>
                                            ) : (
                                                <p className="text-sm font-medium text-gray-800 dark:text-white/90">
                                                    {organization.name}
                                                </p>
                                            )}
                                            <p className="mt-0.5 font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                                                {organization.public_id}
                                            </p>
                                            <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                                {organization.slug}
                                            </p>
                                        </div>
                                        <div className="flex flex-col items-end gap-2">
                                            <StatusBadge active={organization.is_active} />
                                            <time className="text-xs text-gray-500 tabular-nums dark:text-gray-400">
                                                {formatDate(organization.created_at, formatter)}
                                            </time>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                        Sesión activa
                    </h3>
                </div>
                <div className="card-body grid grid-cols-12 gap-4 md:gap-6">
                    <div className="col-span-12 sm:col-span-4">
                        <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                            Nombre
                        </p>
                        <p className="mt-1 text-sm text-gray-800 dark:text-white/90">
                            {platformAuth?.name}
                        </p>
                    </div>
                    <div className="col-span-12 sm:col-span-4">
                        <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                            Rol
                        </p>
                        <p className="mt-1 font-mono text-sm text-gray-800 dark:text-white/90">
                            {platform.role}
                        </p>
                    </div>
                    <div className="col-span-12 sm:col-span-4">
                        <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                            Solicitud
                        </p>
                        <p className="mt-1 font-mono text-xs break-all text-gray-700 dark:text-gray-300">
                            {platform.request_id}
                        </p>
                    </div>
                </div>
            </section>
        </PlatformLayout>
    );
}
