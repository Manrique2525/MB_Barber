import EmptyState from '@/components/app/EmptyState';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type { PlatformPlanCommercialSnapshot, PlatformPlanShowProps } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const base = '/sistema/planes';

function formatDate(value: string | null): string {
    if (value === null) {
        return 'Sin información disponible';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Sin información disponible'
        : new Intl.DateTimeFormat('es-MX', {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          }).format(date);
}

function available(value: string | null): string {
    return value ?? 'Sin información disponible';
}

function CommercialSummary({
    commercial,
    compact = false,
}: {
    commercial: PlatformPlanCommercialSnapshot;
    compact?: boolean;
}) {
    if (compact) {
        return (
            <div className="mt-3 rounded-xl border border-gray-200 p-3 dark:border-gray-800">
                <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                    Datos comerciales inmutables
                </p>
                <p className="mt-2 text-sm text-gray-700 tabular-nums dark:text-gray-300">
                    {available(commercial.monthly_price_display)} ·{' '}
                    {available(commercial.annual_price_display)} ·{' '}
                    {available(commercial.billing_period_label)}
                </p>
                {commercial.limits.length > 0 && (
                    <ul className="mt-2 space-y-1 text-sm text-gray-600 dark:text-gray-300">
                        {commercial.limits.map((limit) => (
                            <li key={limit.public_id}>
                                {limit.feature_label}: {limit.limit_value} {limit.limit_unit} ·{' '}
                                {limit.enforcement_label}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        );
    }

    return (
        <div className="mt-5 border-t border-gray-200 pt-4 dark:border-gray-800">
            <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                Datos comerciales inmutables
            </p>
            <dl className="mt-2 grid grid-cols-12 gap-4 md:gap-6">
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Precio mensual
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 tabular-nums dark:text-white/90">
                        {available(commercial.monthly_price_display)}
                    </dd>
                </div>
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Precio anual
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 tabular-nums dark:text-white/90">
                        {available(commercial.annual_price_display)}
                    </dd>
                </div>
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Moneda
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                        {available(commercial.currency_code)}
                    </dd>
                </div>
                <div className="col-span-12 sm:col-span-6">
                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                        Periodicidad
                    </dt>
                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                        {available(commercial.billing_period_label)}
                    </dd>
                </div>
            </dl>

            <p className="mt-4 text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                Límites
            </p>
            {commercial.limits.length === 0 ? (
                <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Esta versión no registra límites.
                </p>
            ) : (
                <ul className="mt-2 space-y-2">
                    {commercial.limits.map((limit) => (
                        <li
                            className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 px-3 py-2 text-sm dark:border-gray-800"
                            key={limit.public_id}
                        >
                            <span className="text-gray-700 dark:text-gray-300">
                                {limit.feature_label}
                            </span>
                            <span className="text-gray-500 tabular-nums dark:text-gray-400">
                                {limit.limit_value} {limit.limit_unit} · {limit.enforcement_label}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}

export default function PlatformPlanShow({
    plan,
    versions,
    errors,
    flash,
    platformAuth,
}: PlatformPlanShowProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: 'Detalle' },
    ];
    const canManage = permissions.includes('platform.plans.manage');
    const canPublish = permissions.includes('platform.plan_versions.publish');
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const stopStart = router.on('start', () => setLoading(true));
        const stopFinish = router.on('finish', () => setLoading(false));

        return () => {
            stopStart();
            stopFinish();
        };
    }, []);

    const errorMessage = flash.error ?? Object.values(errors)[0] ?? null;
    const successMessage = flash.success ?? null;

    return (
        <PlatformLayout>
            <Head title={`Plan: ${plan.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Cargando información del plan…
                </div>
            )}

            {successMessage && (
                <div
                    className="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-400"
                    role="status"
                >
                    {successMessage}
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

            <div
                className="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
                role="note"
            >
                La publicación registra el alcance elegido, pero no aplica cambios a suscripciones
                ni organizaciones. Los datos comerciales de cada versión quedan congelados y no se
                editan de forma retroactiva.
            </div>

            <section className="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div className="min-w-0">
                    <h2 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                        {plan.name}
                    </h2>
                    <p className="mt-1 font-mono text-xs break-all text-gray-500 dark:text-gray-400">
                        {plan.public_id}
                    </p>
                </div>
                <div className="flex flex-wrap gap-3">
                    <span className="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        {plan.status_label}
                    </span>
                    {canManage && plan.status !== 'discontinued' && (
                        <Link href={`${base}/${plan.public_id}/editar`} className="btn-secondary">
                            Editar
                        </Link>
                    )}
                    {canManage && plan.status !== 'discontinued' && (
                        <Link
                            href={`${base}/${plan.public_id}/versiones/crear`}
                            className="btn-primary"
                        >
                            Nueva versión
                        </Link>
                    )}
                    {canManage && plan.status !== 'discontinued' && (
                        <Link
                            href={`${base}/${plan.public_id}/descontinuar`}
                            className="btn-secondary"
                        >
                            Descontinuar
                        </Link>
                    )}
                </div>
            </section>

            <div className="grid grid-cols-12 gap-4 md:gap-6">
                <section className="tail-card col-span-12 overflow-hidden lg:col-span-7">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Información general
                        </h3>
                    </div>
                    <div className="card-body">
                        <dl className="grid grid-cols-12 gap-4 md:gap-6">
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Identificador
                                </dt>
                                <dd className="mt-1 font-mono text-sm text-gray-800 dark:text-white/90">
                                    {plan.key}
                                </dd>
                            </div>
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Versiones
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 tabular-nums dark:text-white/90">
                                    {plan.versions_count}
                                </dd>
                            </div>
                            <div className="col-span-12">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Descripción
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {plan.description ?? 'Sin información disponible'}
                                </dd>
                            </div>
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Fecha de creación
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {formatDate(plan.created_at)}
                                </dd>
                            </div>
                            <div className="col-span-12 sm:col-span-6">
                                <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                    Última actualización
                                </dt>
                                <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                    {formatDate(plan.updated_at)}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section className="tail-card col-span-12 overflow-hidden lg:col-span-5">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Versión publicada
                        </h3>
                    </div>
                    <div className="card-body">
                        {plan.published_version === null ? (
                            <EmptyState
                                compact
                                title="Sin versión publicada"
                                description="El plan permanece en catálogo mientras no se publique una versión."
                            />
                        ) : (
                            <dl className="space-y-4">
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Versión
                                    </dt>
                                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                        {plan.published_version.summary} (
                                        {plan.published_version.version})
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Publicación
                                    </dt>
                                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                        {formatDate(plan.published_version.published_at)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Alcance registrado
                                    </dt>
                                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                        {plan.published_version.scope_label ?? 'No identificado'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                        Estado
                                    </dt>
                                    <dd className="mt-1 text-sm text-gray-800 dark:text-white/90">
                                        {plan.published_version.status_label}
                                    </dd>
                                </div>
                            </dl>
                        )}
                        {plan.published_version !== null && (
                            <CommercialSummary commercial={plan.published_version.commercial} />
                        )}
                    </div>
                </section>

                <section className="tail-card col-span-12 overflow-hidden">
                    <div className="card-header flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Historial de versiones
                            </h3>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Las versiones se conservan como registro inmutable.
                            </p>
                        </div>
                        {versions.length > 1 && (
                            <form
                                className="flex flex-wrap items-center gap-2"
                                method="get"
                                action={`${base}/${plan.public_id}/versiones/comparar`}
                            >
                                <label
                                    className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400"
                                    htmlFor="compare-from"
                                >
                                    Comparar
                                </label>
                                <select
                                    key={`${plan.public_id}-from`}
                                    id="compare-from"
                                    name="from"
                                    className="input w-auto"
                                    defaultValue={versions[1]?.public_id}
                                >
                                    {versions.map((version) => (
                                        <option key={version.public_id} value={version.public_id}>
                                            {version.label}
                                        </option>
                                    ))}
                                </select>
                                <span className="text-sm text-gray-400 dark:text-gray-500">
                                    con
                                </span>
                                <select
                                    key={`${plan.public_id}-to`}
                                    id="compare-to"
                                    name="to"
                                    className="input w-auto"
                                    defaultValue={versions[0]?.public_id}
                                >
                                    {versions.map((version) => (
                                        <option key={version.public_id} value={version.public_id}>
                                            {version.label}
                                        </option>
                                    ))}
                                </select>
                                <button type="submit" className="btn-secondary">
                                    Comparar versiones
                                </button>
                            </form>
                        )}
                    </div>
                    <div className="card-body">
                        {versions.length === 0 ? (
                            <EmptyState
                                compact
                                title="Todavía no hay versiones"
                                description="Crea una versión para iniciar el historial del plan."
                            />
                        ) : (
                            <ul className="space-y-4">
                                {versions.map((version) => (
                                    <li
                                        key={version.public_id}
                                        className="rounded-xl border border-gray-200 p-4 dark:border-gray-800"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <p className="font-medium text-gray-800 dark:text-white/90">
                                                    {version.label}: {version.summary}
                                                </p>
                                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                                    {version.status_label}
                                                    {version.scope_label !== null
                                                        ? ` · ${version.scope_label}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                {version.status === 'draft' &&
                                                    canPublish &&
                                                    plan.status !== 'archived' &&
                                                    plan.status !== 'discontinued' && (
                                                        <Link
                                                            href={`${base}/${plan.public_id}/versiones/${version.public_id}/publicar`}
                                                            className="btn-secondary"
                                                        >
                                                            Publicar
                                                        </Link>
                                                    )}
                                                {version.status === 'published' &&
                                                    version.is_current &&
                                                    canPublish &&
                                                    plan.status !== 'discontinued' && (
                                                        <Link
                                                            href={`${base}/${plan.public_id}/versiones/${version.public_id}/descontinuar`}
                                                            className="btn-secondary"
                                                        >
                                                            Descontinuar
                                                        </Link>
                                                    )}
                                            </div>
                                        </div>
                                        {version.notes !== null && (
                                            <p className="mt-3 text-sm text-gray-600 dark:text-gray-300">
                                                {version.notes}
                                            </p>
                                        )}
                                        <CommercialSummary
                                            commercial={version.commercial}
                                            compact
                                        />
                                        {version.applications.length > 0 && (
                                            <div className="mt-4 border-t border-gray-200 pt-3 dark:border-gray-800">
                                                <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                                    Alcance registrado
                                                </p>
                                                {version.applications.map((application) => (
                                                    <p
                                                        className="mt-2 text-sm text-gray-600 dark:text-gray-300"
                                                        key={application.public_id}
                                                    >
                                                        {application.scope_label}
                                                        {application.effective_at !== null
                                                            ? ` · ${application.effective_at.slice(0, 10)}`
                                                            : ''}
                                                    </p>
                                                ))}
                                            </div>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </section>
            </div>

            <div className="mt-6">
                <Link href={base} className="btn-secondary">
                    Volver al catálogo
                </Link>
            </div>
        </PlatformLayout>
    );
}
