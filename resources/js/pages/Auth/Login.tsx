import FormField from '@/components/app/FormField';
import AuthLayout from '@/layouts/AuthLayout';
import type { LoginProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function Login({ status }: LoginProps) {
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/login', { preserveState: true });
    };

    return (
        <AuthLayout
            title="Ingresar a MB Barber"
            description="Usa tu cuenta para acceder a los espacios donde tienes una membresía activa."
        >
            <Head title="Iniciar sesión" />

            {status && (
                <div
                    className="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm leading-6 text-green-700 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-400"
                    role="status"
                >
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-5">
                <FormField label="Correo electrónico" error={form.errors.email}>
                    <input
                        type="email"
                        className="input"
                        value={form.data.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        autoComplete="email"
                        autoFocus
                        required
                    />
                </FormField>

                <FormField label="Contraseña" error={form.errors.password}>
                    <input
                        type="password"
                        className="input"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        autoComplete="current-password"
                        required
                    />
                </FormField>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <label className="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-400">
                        <input
                            type="checkbox"
                            className="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900"
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                        />
                        Mantener la sesión iniciada
                    </label>

                    <Link
                        href="/forgot-password"
                        className="text-sm font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300"
                    >
                        ¿Olvidaste tu contraseña?
                    </Link>
                </div>

                <button type="submit" className="btn-primary w-full" disabled={form.processing}>
                    {form.processing ? 'Ingresando…' : 'Ingresar'}
                </button>
            </form>
        </AuthLayout>
    );
}
