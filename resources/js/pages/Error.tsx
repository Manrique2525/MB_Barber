import StatusBadge from '@/components/app/StatusBadge';
import ButtonLink from '@/components/ui/ButtonLink';
import PublicLayout from '@/layouts/PublicLayout';
import type { ErrorPageProps } from '@/types';
import { Head } from '@inertiajs/react';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Acceso restringido.',
        description:
            'No tienes permiso para abrir esta sección. Si crees que es un error, solicita acceso al administrador del espacio.',
    },
    404: {
        title: 'La página no existe.',
        description: 'La dirección solicitada no está disponible o cambió de lugar.',
    },
    419: {
        title: 'La sesión expiró.',
        description: 'Vuelve a intentarlo desde el inicio para renovar la sesión.',
    },
    429: {
        title: 'Demasiadas solicitudes.',
        description: 'Espera un momento antes de volver a intentarlo.',
    },
    500: {
        title: 'No pudimos completar la solicitud.',
        description: 'Ocurrió un problema interno. Inténtalo de nuevo en unos momentos.',
    },
    503: {
        title: 'El servicio no está disponible.',
        description: 'La aplicación está en mantenimiento o no puede responder ahora.',
    },
};

export default function Error({ status }: ErrorPageProps) {
    const message = messages[status] ?? {
        title: 'Algo no salió como esperábamos.',
        description: 'La solicitud no pudo completarse. Vuelve al inicio para continuar.',
    };

    return (
        <PublicLayout>
            <Head title={`Error ${status}`} />

            <section className="site-container py-8 sm:py-12">
                <div className="tail-card mx-auto max-w-2xl overflow-hidden">
                    <div className="card-header flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 dark:border-gray-800">
                        <p className="text-xs leading-5 font-medium tracking-[0.04em] text-brand-600 uppercase dark:text-brand-400">
                            Estado de la solicitud
                        </p>
                        <StatusBadge tone="danger">Error {status}</StatusBadge>
                    </div>

                    <div className="card-body p-5 sm:p-6">
                        <h1 className="text-title-lg font-semibold text-gray-800 dark:text-white/90">
                            {message.title}
                        </h1>
                        <p className="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                            {message.description}
                        </p>
                    </div>

                    <div className="card-footer border-t border-gray-200 dark:border-gray-800">
                        <ButtonLink href="/" variant="secondary">
                            Volver al inicio
                        </ButtonLink>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
