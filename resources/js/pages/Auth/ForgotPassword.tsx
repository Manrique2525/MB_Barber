import FormField from '@/components/app/FormField';
import AuthLayout from '@/layouts/AuthLayout';
import type { SharedProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

interface ForgotPasswordProps extends SharedProps {
    status?: string | null;
}

export default function ForgotPassword({ status }: ForgotPasswordProps) {
    const form = useForm({
        email: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/forgot-password');
    };

    return (
        <AuthLayout
            title="Recuperar acceso"
            description="Ingresa tu correo y, si está registrado, te enviaremos un enlace para restablecer tu contraseña."
        >
            <Head title="Recuperar acceso" />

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

                <button type="submit" className="btn-primary w-full" disabled={form.processing}>
                    {form.processing ? 'Enviando…' : 'Enviar enlace de recuperación'}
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
