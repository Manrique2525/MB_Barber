import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import { confirmAction } from '@/services/alerts';
import type {
    LoyaltyProgramFilters,
    LoyaltyProgramRecord,
    LoyaltyProgramsIndexProps,
    SharedProps,
} from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';

export default function LoyaltyProgramsIndex({
    programs,
    filters,
    summary,
    available,
}: LoyaltyProgramsIndexProps) {
    const { permissions } = usePage<SharedProps>().props;
    const base = '/app/'.concat(
        usePage<SharedProps>().props.tenant?.slug ?? '',
        '/loyalty-programs',
    );
    const canManage = permissions.includes('tenant.update');
    const [search, setSearch] = useState(filters.q);
    const [status, setStatus] = useState<LoyaltyProgramFilters['status']>(filters.status);
    const [perPage, setPerPage] = useState(String(filters.per_page));

    useEffect(() => {
        setSearch(filters.q);
        setStatus(filters.status);
        setPerPage(String(filters.per_page));
    }, [filters.q, filters.status, filters.per_page]);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            base,
            { q: search, status, per_page: Number(perPage) },
            { preserveState: true, preserveScroll: true },
        );
    };

    const toggle = async (program: LoyaltyProgramRecord) => {
        await confirmAction({
            title: program.is_active ? '¿Desactivar el programa?' : '¿Activar el programa?',
            description: 'Esta acción no modifica movimientos ni reglas de puntos.',
            confirmLabel: program.is_active ? 'Desactivar' : 'Activar',
            onConfirm: () => router.patch(`${base}/${program.public_id}/toggle`),
        });
    };

    const pageUrl = (page: number) =>
        `${base}?q=${encodeURIComponent(filters.q)}&status=${filters.status}&per_page=${filters.per_page}&page=${page}`;

    return (
        <AppLayout>
            <Head title="Programas de lealtad" />

            <PageHeader
                eyebrow="Configuración"
                title="Programas de lealtad"
                description="Catálogo de programas por organización. Las reglas de puntos, vencimientos y canjes siguen pendientes de decisión."
                actions={
                    canManage && available ? (
                        <ButtonLink href={`${base}/create`}>Nuevo programa</ButtonLink>
                    ) : undefined
                }
            />

            <div className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div className="stats-small">
                    <p className="stats-small-label">Total de programas</p>
                    <p className="stats-small-value mt-2">{summary.total}</p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Activos</p>
                    <p className="stats-small-value mt-2 text-green-700 dark:text-green-400">
                        {summary.active}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Inactivos</p>
                    <p className="stats-small-value mt-2 text-gray-700 dark:text-gray-300">
                        {summary.inactive}
                    </p>
                </div>
                <div className="stats-small">
                    <p className="stats-small-label">Con cuentas creadas</p>
                    <p className="stats-small-value mt-2">{summary.with_accounts}</p>
                </div>
            </div>

            <section className="tail-card mt-6 overflow-hidden">
                <div className="card-header flex flex-col gap-4 border-b border-gray-200 lg:flex-row lg:items-end lg:justify-between dark:border-gray-800">
                    <div>
                        <h2 className="text-base font-medium text-gray-800 dark:text-white/90">
                            Programas registrados
                        </h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {available
                                ? 'Estructura lista para futuras reglas.'
                                : 'Migración pendiente.'}
                        </p>
                    </div>
                    <form onSubmit={applyFilters} className="flex flex-wrap gap-2">
                        <label className="w-full sm:w-56">
                            <span className="label">Buscar</span>
                            <input
                                className="input"
                                value={search}
                                onChange={(event) => setSearch(event.target.value)}
                                placeholder="Nombre o código"
                                maxLength={80}
                            />
                        </label>
                        <label className="w-full sm:w-36">
                            <span className="label">Estado</span>
                            <select
                                className="input"
                                value={status}
                                onChange={(event) =>
                                    setStatus(event.target.value as LoyaltyProgramFilters['status'])
                                }
                            >
                                <option value="all">Todos</option>
                                <option value="active">Activos</option>
                                <option value="inactive">Inactivos</option>
                            </select>
                        </label>
                        <label className="w-full sm:w-28">
                            <span className="label">Por página</span>
                            <select
                                className="input"
                                value={perPage}
                                onChange={(event) => setPerPage(event.target.value)}
                            >
                                <option value="15">15</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </label>
                        <button type="submit" className="btn-secondary self-end">
                            Buscar
                        </button>
                    </form>
                </div>

                {programs.data.length === 0 ? (
                    <div className="p-5 sm:p-6">
                        <EmptyState
                            title={available ? 'Sin programas' : 'Módulo no disponible'}
                            description={
                                available
                                    ? 'Crea el primer programa de la organización.'
                                    : 'Aplica la migración de clientes y lealtad para habilitar esta sección.'
                            }
                            action={
                                canManage && available ? (
                                    <ButtonLink href={`${base}/create`}>Crear programa</ButtonLink>
                                ) : undefined
                            }
                        />
                    </div>
                ) : (
                    <div className="card-body p-0">
                        <div className="table-wrap">
                            <table className="w-full min-w-[820px]">
                                <caption className="sr-only">Listado de programas</caption>
                                <thead className="table-head">
                                    <tr>
                                        <th scope="col" className="px-5 py-4">
                                            Programa
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Código
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Cuentas
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Tarjetas
                                        </th>
                                        <th scope="col" className="px-5 py-4">
                                            Estado
                                        </th>
                                        <th className="px-5 py-4 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {programs.data.map((program) => (
                                        <tr className="table-row" key={program.public_id}>
                                            <td className="table-cell">
                                                <Link
                                                    href={`${base}/${program.public_id}`}
                                                    className="block font-medium text-gray-800 hover:text-brand-600 dark:text-white/90 dark:hover:text-brand-400"
                                                >
                                                    {program.name}
                                                </Link>
                                                <span className="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
                                                    {program.description ?? 'Sin descripción'}
                                                </span>
                                            </td>
                                            <td className="table-cell">{program.code}</td>
                                            <td className="table-cell">{program.accounts_count}</td>
                                            <td className="table-cell">{program.cards_count}</td>
                                            <td className="table-cell">
                                                <StatusBadge active={program.is_active} />
                                            </td>
                                            <td className="table-cell text-right">
                                                {canManage && (
                                                    <div className="flex flex-wrap justify-end gap-2">
                                                        <ButtonLink
                                                            href={`${base}/${program.public_id}`}
                                                            variant="secondary"
                                                            className="px-3 py-1.5 text-xs"
                                                        >
                                                            Ver
                                                        </ButtonLink>
                                                        <ButtonLink
                                                            href={`${base}/${program.public_id}/edit`}
                                                            variant="secondary"
                                                            className="px-3 py-1.5 text-xs"
                                                        >
                                                            Editar
                                                        </ButtonLink>
                                                        <button
                                                            type="button"
                                                            className="btn-secondary px-3 py-1.5 text-xs"
                                                            onClick={() => toggle(program)}
                                                        >
                                                            {program.is_active
                                                                ? 'Desactivar'
                                                                : 'Activar'}
                                                        </button>
                                                        <DeleteButton
                                                            href={`${base}/${program.public_id}`}
                                                            label={program.name}
                                                            resource="programa"
                                                        />
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                )}
            </section>

            <Pagination
                current_page={programs.current_page}
                last_page={programs.last_page}
                from={programs.from}
                to={programs.to}
                total={programs.total}
                urlFor={pageUrl}
            />
        </AppLayout>
    );
}
