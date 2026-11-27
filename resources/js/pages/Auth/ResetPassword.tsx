import FormField from '@/components/app/FormField';
import AuthLayout from '@/layouts/AuthLayout';
import type { SharedProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface ResetPasswordProps extends SharedProps {
    token: string;
    email: string;
    status?: string | null;
}

export default function ResetPassword({ token, email, status }: ResetPasswordProps) {
    const form = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/reset-password', {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout
            title="Restablecer contraseña"
            description="Define una nueva contraseña para tu cuenta. El enlace es de un solo uso y tiene vigencia limitada."
        >
            <Head title="Restablecer contraseña" />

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
                        required
                    />
                </FormField>

                <FormField label="Nueva contraseña" error={form.errors.password}>
                    <input
                        type="password"
                        className="input"
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        autoComplete="new-password"
                        autoFocus
                        required
                    />
                </FormField>

                <FormField label="Confirmar contraseña" error={form.errors.password_confirmation}>
                    <input
                        type="password"
                        className="input"
                        value={form.data.password_confirmation}
                        onChange={(event) =>
                            form.setData('password_confirmation', event.target.value)
                        }
                        autoComplete="new-password"
                        required
                    />
                </FormField>

                {form.errors.token && (
                    <p className="error-text -mt-2" role="alert">
                        {form.errors.token}
                    </p>
                )}

                <button type="submit" className="btn-primary w-full" disabled={form.processing}>
                    {form.processing ? 'Guardando…' : 'Restablecer contraseña'}
                </button>

                <p className="border-t border-gray-200 pt-5 text-center text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400">
                    <Link
                        href="/login"
                        className="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-400 dark:hover:text-brand-300"
                    >
                        Volver a iniciar sesión
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
