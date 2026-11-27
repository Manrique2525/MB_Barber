import FormField from '@/components/app/FormField';
import AuthLayout from '@/layouts/AuthLayout';
import type { PlatformLoginProps } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function PlatformLogin({ csrfToken, status }: PlatformLoginProps) {
    const form = useForm({
        _token: csrfToken,
        email: '',
        password: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/sistema/acceso', { preserveState: true });
    };

    return (
        <AuthLayout
            title="Acceso de plataforma"
            description="Este espacio es exclusivo para administración de MB Barber y no utiliza membresías de barbería."
        >
            <Head title="Acceso de plataforma" />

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

                <button type="submit" className="btn-primary w-full" disabled={form.processing}>
                    {form.processing ? 'Ingresando…' : 'Ingresar a plataforma'}
                </button>
            </form>
        </AuthLayout>
    );
}
