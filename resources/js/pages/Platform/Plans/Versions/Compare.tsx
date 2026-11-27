import EmptyState from '@/components/app/EmptyState';
import PlatformBreadcrumbs from '@/components/platform/PlatformBreadcrumbs';
import { platformRootBreadcrumb } from '@/components/platform/platformNavigation';
import PlatformLayout from '@/layouts/PlatformLayout';
import type {
    PlatformPlanComparisonChange,
    PlatformPlanComparisonRow,
    PlatformPlanVersionCompareProps,
} from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const base = '/sistema/planes';

function formatDateTime(value: string | null): string {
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

function displayValue(
    row: Pick<PlatformPlanComparisonRow, 'from' | 'to' | 'from_display' | 'to_display' | 'format'>,
    side: 'from' | 'to',
): string {
    const display = side === 'from' ? row.from_display : row.to_display;
    const value = side === 'from' ? row.from : row.to;

    if (row.format === 'date' && value !== null) {
        return formatDateTime(value);
    }

    return display;
}

function changeClass(change: PlatformPlanComparisonChange): string {
    return {
        added: 'bg-green-100 text-green-700 dark:bg-green-500/10 dark:text-green-400',
        removed: 'bg-red-100 text-red-700 dark:bg-red-500/10 dark:text-red-400',
        modified: 'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
        unchanged: 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
    }[change];
}

function ChangeBadge({ change, label }: { change: PlatformPlanComparisonChange; label: string }) {
    return (
        <span
            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${changeClass(change)}`}
        >
            {label}
        </span>
    );
}

function ComparisonRows({ rows }: { rows: PlatformPlanComparisonRow[] }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[640px] text-left text-sm">
                <thead className="bg-gray-50 text-xs font-medium tracking-wide text-gray-500 uppercase dark:bg-white/5 dark:text-gray-400">
                    <tr>
                        <th className="px-4 py-3 font-medium">Concepto</th>
                        <th className="px-4 py-3 font-medium">Origen</th>
                        <th className="px-4 py-3 font-medium">Destino</th>
                        <th className="px-4 py-3 font-medium">Estado</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-gray-200 dark:divide-gray-800">
                    {rows.map((row) => (
                        <tr key={row.label}>
                            <th className="px-4 py-3 font-medium text-gray-700 dark:text-gray-300">
                                {row.label}
                            </th>
                            <td className="px-4 py-3 text-gray-600 tabular-nums dark:text-gray-400">
                                {displayValue(row, 'from')}
                            </td>
                            <td className="px-4 py-3 text-gray-600 tabular-nums dark:text-gray-400">
                                {displayValue(row, 'to')}
                            </td>
                            <td className="px-4 py-3">
                                <ChangeBadge change={row.change} label={row.change_label} />
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function PlatformPlanVersionCompare({
    plan,
    comparison,
    flash,
    errors,
    platformAuth,
}: PlatformPlanVersionCompareProps) {
    const permissions = platformAuth?.permissions ?? [];
    const breadcrumbItems = [
        platformRootBreadcrumb(permissions),
        ...(permissions.includes('platform.plans.view') ? [{ label: 'Planes', href: base }] : []),
        { label: plan.name, href: `${base}/${plan.public_id}` },
        { label: 'Comparar versiones' },
    ];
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
    const summaryItems = [
        { label: 'Agregados', value: comparison.summary.added },
        { label: 'Eliminados', value: comparison.summary.removed },
        { label: 'Modificados', value: comparison.summary.modified },
        { label: 'Sin cambios', value: comparison.summary.unchanged },
    ];

    return (
        <PlatformLayout>
            <Head title={`Comparar versiones: ${plan.name}`} />

            <PlatformBreadcrumbs items={breadcrumbItems} />

            {loading && (
                <div
                    className="mb-5 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300"
                    role="status"
                >
                    Cargando información de la comparación…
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
                className="mb-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300"
                role="note"
            >
                Comparación de sólo lectura. Se muestran datos persistidos en cada versión del mismo
                plan; no se modifica el historial, precios, límites, suscripciones ni
                organizaciones.
            </div>

            <section className="mb-6">
                <h2 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                    Comparar versiones de {plan.name}
                </h2>
                <p className="mt-1 max-w-3xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                    Revisa diferencias entre dos versiones registradas. La ausencia de datos se
                    muestra explícitamente como “Sin información disponible”.
                </p>
            </section>

            <div className="mb-6 grid grid-cols-12 gap-4 md:gap-6">
                <section className="tail-card col-span-12 overflow-hidden md:col-span-6">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Origen: {comparison.from.label}
                        </h3>
                    </div>
                    <div className="card-body">
                        <p className="text-sm text-gray-700 dark:text-gray-300">
                            {comparison.from.summary}
                        </p>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            {comparison.from.status_label}
                            {comparison.from.scope_label !== null
                                ? ` · ${comparison.from.scope_label}`
                                : ''}
                        </p>
                        <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            Publicada: {formatDateTime(comparison.from.published_at)}
                        </p>
                    </div>
                </section>

                <section className="tail-card col-span-12 overflow-hidden md:col-span-6">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Destino: {comparison.to.label}
                        </h3>
                    </div>
                    <div className="card-body">
                        <p className="text-sm text-gray-700 dark:text-gray-300">
                            {comparison.to.summary}
                        </p>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            {comparison.to.status_label}
                            {comparison.to.scope_label !== null
                                ? ` · ${comparison.to.scope_label}`
                                : ''}
                        </p>
                        <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            Publicada: {formatDateTime(comparison.to.published_at)}
                        </p>
                    </div>
                </section>
            </div>

            <section className="tail-card mb-6 overflow-hidden">
                <div className="card-header border-b border-gray-200 dark:border-gray-800">
                    <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                        Resumen de cambios
                    </h3>
                </div>
                <div className="card-body grid grid-cols-2 gap-3 md:grid-cols-4">
                    {summaryItems.map((item) => (
                        <div
                            className="rounded-xl border border-gray-200 px-4 py-3 dark:border-gray-800"
                            key={item.label}
                        >
                            <p className="text-xs font-medium tracking-wide text-gray-500 uppercase dark:text-gray-400">
                                {item.label}
                            </p>
                            <p className="mt-1 text-xl font-semibold text-gray-800 tabular-nums dark:text-white/90">
                                {item.value}
                            </p>
                        </div>
                    ))}
                </div>
            </section>

            <div className="space-y-6">
                {comparison.field_groups.map((group) => (
                    <section className="tail-card overflow-hidden" key={group.label}>
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                {group.label}
                            </h3>
                        </div>
                        <ComparisonRows rows={group.rows} />
                    </section>
                ))}

                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <h3 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                            Beneficios y límites
                        </h3>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Se comparan por clave comercial, no por posición.
                        </p>
                    </div>
                    {comparison.limit_changes.length === 0 ? (
                        <div className="card-body">
                            <EmptyState
                                compact
                                title="Sin límites para comparar"
                                description="Ninguna de las versiones seleccionadas registra límites comerciales."
                            />
                        </div>
                    ) : (
                        <ComparisonRows rows={comparison.limit_changes} />
                    )}
                </section>
            </div>

            <div className="mt-6 flex flex-wrap gap-3">
                <Link href={`${base}/${plan.public_id}`} className="btn-secondary">
                    Volver al detalle del plan
                </Link>
                <Link href={base} className="btn-secondary">
                    Volver al catálogo
                </Link>
            </div>
        </PlatformLayout>
    );
}
