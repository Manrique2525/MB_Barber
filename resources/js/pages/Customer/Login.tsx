import FormField from '@/components/app/FormField';
import CustomerLayout from '@/layouts/CustomerLayout';
import type { CustomerLoginProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function CustomerLogin({ status }: CustomerLoginProps) {
    const form = useForm({
        email: '',
        password: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/mi-cuenta/login');
    };

    return (
        <CustomerLayout>
            <Head title="Mi cuenta" />

            <div className="mx-auto max-w-md">
                <section className="tail-card overflow-hidden">
                    <div className="card-header border-b border-gray-200 dark:border-gray-800">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            Acceso del cliente
                        </p>
                        <h1 className="mt-1 text-xl font-semibold text-gray-800 dark:text-white/90">
                            Mi cuenta
                        </h1>
                        <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                            Usa tu identidad global. Después elige la barbería con la que quieres
                            trabajar.
                        </p>
                    </div>

                    {status && (
                        <div className="px-5 pt-5 sm:px-6">
                            <div
                                className="status-success rounded-xl border p-3 text-sm"
                                role="status"
                            >
                                {status}
                            </div>
                        </div>
                    )}

                    <form
                        onSubmit={submit}
                        className="card-body space-y-5 p-5 sm:p-6"
                        aria-busy={form.processing}
                    >
                        <FormField label="Correo electrónico" error={form.errors.email} required>
                            <input
                                type="email"
                                className="input"
                                autoComplete="email"
                                autoFocus
                                value={form.data.email}
                                onChange={(event) => form.setData('email', event.target.value)}
                            />
                        </FormField>

                        <FormField label="Contraseña" error={form.errors.password} required>
                            <input
                                type="password"
                                className="input"
                                autoComplete="current-password"
                                value={form.data.password}
                                onChange={(event) => form.setData('password', event.target.value)}
                            />
                        </FormField>

                        <button
                            type="submit"
                            className="btn-primary w-full"
                            disabled={form.processing}
                        >
                            {form.processing ? 'Entrando...' : 'Entrar'}
                        </button>

                        <p className="text-xs leading-5 text-gray-500 dark:text-gray-400">
                            El registro público y la verificación de cuentas permanecen pendientes
                            de decisión.
                        </p>
                    </form>
                </section>
            </div>
        </CustomerLayout>
    );
}
