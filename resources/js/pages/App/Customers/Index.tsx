import DeleteButton from '@/components/app/DeleteButton';
import EmptyState from '@/components/app/EmptyState';
import Pagination from '@/components/app/Pagination';
import PageHeader from '@/components/app/PageHeader';
import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import AppLayout from '@/layouts/AppLayout';
import type { CustomersIndexProps, SharedProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';

export default function CustomersIndex({ customers, filters }: CustomersIndexProps) {
    const { tenant, permissions } = usePage<SharedProps>().props;
    const base = tenant === null ? '' : `/app/${tenant.slug}/customers`;
    const [search, setSearch] = useState(filters.q);

    const canView = permissions.includes('customers.view');
    const canCreate = permissions.includes('customers.create');
    const canUpdate = permissions.includes('customers.update');
    const canDelete = permissions.includes('customers.delete');

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(base, { q: search }, { preserveState: true, preserveScroll: true });
    };

    return (
        <AppLayout>
            <Head title="Clientes" />

            <PageHeader
                eyebrow="Operación"
                title="Clientes"
                description="Perfiles pertenecientes a este tenant. Correo y teléfono se normalizan, pero no se comparten entre barberías."
                actions={
                    canCreate && <ButtonLink href={`${base}/create`}>Nuevo cliente</ButtonLink>
                }
            />

            <div className="mt-6">
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <div>
                            <h2 className="text-base leading-6 font-medium text-gray-800 dark:text-white/90">
                                Clientes registrados
                            </h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {customers.total} en total
                            </p>
                        </div>
                        <form
                            onSubmit={submitSearch}
                            className="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:items-end"
                        >
                            <label className="w-full sm:w-80">
                                <span className="label">Nombre, correo o teléfono</span>
                                <input
                                    className="input"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Buscar por nombre, correo o teléfono"
                                    aria-label="Buscar clientes"
                                />
                            </label>
                            <button type="submit" className="btn-secondary">
                                Buscar
                            </button>
                        </form>
                    </div>
                    {customers.data.length === 0 ? (
                        <div className="p-5 sm:p-6">
                            <EmptyState
                                title="No encontramos clientes"
                                description="Ajusta la búsqueda o crea un nuevo perfil."
                            />
                        </div>
                    ) : (
                        <div className="card-body p-0">
                            <div className="table-wrap">
                                <table className="w-full min-w-[840px]">
                                    <caption className="sr-only">Listado de clientes</caption>
                                    <thead className="table-head">
                                        <tr>
                                            <th scope="col" className="px-5 py-4">
                                                Cliente
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Contacto
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Usuario vinculado
                                            </th>
                                            <th scope="col" className="px-5 py-4">
                                                Estado
                                            </th>
                                            <th className="px-5 py-4 text-right">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {customers.data.map((customer) => (
                                            <tr className="table-row" key={customer.public_id}>
                                                <td className="table-cell">
                                                    <span className="block font-medium text-gray-800 dark:text-white/90">
                                                        {customer.full_name}
                                                    </span>
                                                    <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                        Desde {customer.created_at ?? '—'}
                                                    </span>
                                                </td>
                                                <td className="table-cell">
                                                    <span className="block">
                                                        {customer.email ?? '—'}
                                                    </span>
                                                    <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                        {customer.phone ?? '—'}
                                                    </span>
                                                </td>
                                                <td className="table-cell">
                                                    {customer.user === null ? (
                                                        '—'
                                                    ) : (
                                                        <span>
                                                            <span className="block font-medium text-gray-800 dark:text-white/90">
                                                                {customer.user.name}
                                                            </span>
                                                            <span className="mt-0.5 block text-sm text-gray-500 dark:text-gray-400">
                                                                {customer.user.email}
                                                            </span>
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="table-cell">
                                                    <StatusBadge active={customer.is_active} />
                                                </td>
                                                <td className="table-cell text-right">
                                                    <div className="flex flex-wrap justify-end gap-2">
                                                        {canView && (
                                                            <Link
                                                                href={`${base}/${customer.public_id}`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Perfil
                                                            </Link>
                                                        )}
                                                        {canUpdate && (
                                                            <Link
                                                                href={`${base}/${customer.public_id}/edit`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Editar
                                                            </Link>
                                                        )}
                                                        {canUpdate && (
                                                            <Link
                                                                href={`${base}/${customer.public_id}/loyalty-card`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                {customer.has_loyalty_card
                                                                    ? 'Tarjeta'
                                                                    : 'Emitir tarjeta'}
                                                            </Link>
                                                        )}
                                                        {canDelete && (
                                                            <Link
                                                                href={`${base}/${customer.public_id}/duplicates`}
                                                                className="btn-secondary px-3 py-1.5 text-xs"
                                                            >
                                                                Duplicados
                                                            </Link>
                                                        )}
                                                        {canDelete && (
                                                            <DeleteButton
                                                                href={`${base}/${customer.public_id}`}
                                                                label={customer.full_name}
                                                                resource="cliente"
                                                            />
                                                        )}
                                                    </div>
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
                    current_page={customers.current_page}
                    last_page={customers.last_page}
                    from={customers.from}
                    to={customers.to}
                    total={customers.total}
                    urlFor={(page) => `${base}?q=${encodeURIComponent(filters.q)}&page=${page}`}
                />
            </div>
        </AppLayout>
    );
}
