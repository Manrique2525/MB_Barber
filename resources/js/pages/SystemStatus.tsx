import EmptyState from '@/components/app/EmptyState';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import PublicLayout from '@/layouts/PublicLayout';
import type { SystemStatusProps } from '@/types';
import { Head } from '@inertiajs/react';

export default function SystemStatus({ environment, checks }: SystemStatusProps) {
    return (
        <PublicLayout>
            <Head title="Sistema" />

            <section className="site-container py-8 sm:py-10">
                <PageHeader
                    eyebrow="Diagnóstico técnico"
                    title="Estado de la base"
                    description="Lectura directa del runtime y del estado actual de la instalación. Los valores se obtienen en servidor; no representan una verificación histórica ni exponen credenciales."
                />

                <div className="grid grid-cols-12 gap-4 md:gap-6">
                    <div className="tail-card col-span-12 p-5 sm:col-span-6 sm:p-6 xl:col-span-3">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Aplicación</p>
                        <p className="mt-3 text-[1.375rem] leading-7 font-semibold text-gray-800 dark:text-white/90">
                            {environment.app}
                        </p>
                        <p className="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                            Entorno {environment.environment}
                        </p>
                    </div>
                    <div className="tail-card col-span-12 p-5 sm:col-span-6 sm:p-6 xl:col-span-3">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Runtime</p>
                        <p className="mt-3 text-[1.375rem] leading-7 font-semibold text-gray-800 dark:text-white/90">
                            PHP {environment.php}
                        </p>
                        <p className="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                            Runtime independiente de Herd
                        </p>
                    </div>
                    <div className="tail-card col-span-12 p-5 sm:col-span-6 sm:p-6 xl:col-span-3">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Laravel</p>
                        <p className="mt-3 text-[1.375rem] leading-7 font-semibold text-gray-800 dark:text-white/90">
                            {environment.laravel}
                        </p>
                        <p className="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                            Framework de aplicación
                        </p>
                    </div>
                    <div className="tail-card col-span-12 p-5 sm:col-span-6 sm:p-6 xl:col-span-3">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                Base de datos
                            </p>
                            <StatusBadge tone={environment.databaseOk ? 'success' : 'danger'}>
                                {environment.databaseStatus}
                            </StatusBadge>
                        </div>
                        <p className="mt-3 text-[1.375rem] leading-7 font-semibold text-gray-800 dark:text-white/90">
                            {environment.databaseTarget}
                        </p>
                        <p className="mt-1.5 text-sm text-gray-500 dark:text-gray-400">
                            {environment.databaseStatus}
                        </p>
                    </div>
                </div>

                <div className="mt-6 grid grid-cols-12 gap-4 md:gap-6">
                    <section className="tail-card col-span-12 overflow-hidden lg:col-span-6">
                        <div className="card-header border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Señales del entorno
                            </h2>
                        </div>
                        {checks.length === 0 ? (
                            <EmptyState
                                title="Sin señales disponibles"
                                description="No hay verificaciones para mostrar en este entorno."
                                compact
                            />
                        ) : (
                            <div className="table-wrap">
                                <table className="w-full min-w-[520px]">
                                    <caption className="sr-only">Señales del sistema</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Señal
                                            </th>
                                            <th className="px-5 py-4 text-right">Valor</th>
                                            <th className="px-5 py-4 text-right">Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {checks.map((check) => (
                                            <tr className="table-row" key={check.label}>
                                                <td className="table-cell font-medium text-gray-800 dark:text-white/90">
                                                    {check.label}
                                                </td>
                                                <td className="table-cell text-right">
                                                    {check.value}
                                                </td>
                                                <td className="table-cell text-right">
                                                    <StatusBadge
                                                        tone={
                                                            check.state === 'ok'
                                                                ? 'success'
                                                                : 'danger'
                                                        }
                                                    >
                                                        {check.state === 'ok'
                                                            ? 'Verificado'
                                                            : 'Pendiente'}
                                                    </StatusBadge>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>

                    <section className="tail-card col-span-12 overflow-hidden lg:col-span-6">
                        <div className="card-header flex items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                            <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                                Objetivo MySQL 8.4 LTS
                            </h2>
                            <StatusBadge tone={environment.databaseOk ? 'success' : 'danger'}>
                                {environment.databaseStatus}
                            </StatusBadge>
                        </div>
                        <div className="card-body p-5 sm:p-6">
                            <div className="table-wrap">
                                <table className="w-full min-w-[420px]">
                                    <caption className="sr-only">
                                        Estado de la base de datos
                                    </caption>
                                    <tbody>
                                        <tr className="table-row">
                                            <th
                                                scope="row"
                                                className="table-cell text-left font-normal text-gray-500 dark:text-gray-400"
                                            >
                                                Conexión configurada
                                            </th>
                                            <td className="table-cell text-right font-medium text-gray-800 dark:text-white/90">
                                                {environment.databaseConnection}
                                            </td>
                                        </tr>
                                        <tr className="table-row">
                                            <th
                                                scope="row"
                                                className="table-cell text-left font-normal text-gray-500 dark:text-gray-400"
                                            >
                                                Estado
                                            </th>
                                            <td className="table-cell text-right font-medium text-brand-600 dark:text-brand-400">
                                                {environment.databaseStatus}
                                            </td>
                                        </tr>
                                        <tr className="table-row">
                                            <th
                                                scope="row"
                                                className="table-cell text-left font-normal text-gray-500 dark:text-gray-400"
                                            >
                                                Migraciones
                                            </th>
                                            <td className="table-cell text-right font-medium text-gray-800 dark:text-white/90">
                                                {environment.migrations}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p className="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm leading-6 text-gray-500 dark:border-gray-800 dark:bg-white/5 dark:text-gray-400">
                                Estado calculado en la petición actual. No se muestran host, usuario
                                ni credenciales de la conexión.
                            </p>
                        </div>
                    </section>
                </div>

                <div className="mt-6">
                    <ButtonLink href="/" variant="secondary">
                        Volver al inicio
                    </ButtonLink>
                </div>
            </section>
        </PublicLayout>
    );
}
