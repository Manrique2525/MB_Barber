import { confirmAction, UserFacingError } from '@/services/alerts';
import { router } from '@inertiajs/react';
import { useState } from 'react';

interface ServiceStatusToggleProps {
    href: string;
    name: string;
    isActive: boolean;
    disabled?: boolean;
}

export default function ServiceStatusToggle({
    href,
    name,
    isActive,
    disabled = false,
}: ServiceStatusToggleProps) {
    const [processing, setProcessing] = useState(false);

    const toggle = async () => {
        await confirmAction({
            title: isActive ? '¿Desactivar este servicio?' : '¿Activar este servicio?',
            description: isActive
                ? `${name} dejará de estar disponible para nuevas reservaciones. El historial existente no se modifica.`
                : `${name} volverá a estar disponible para nuevas reservaciones.`,
            confirmLabel: isActive ? 'Sí, desactivar' : 'Sí, activar',
            errorMessage: 'No se pudo cambiar el estado del servicio.',
            onConfirm: () =>
                new Promise<void>((resolve, reject) => {
                    setProcessing(true);
                    router.patch(
                        href,
                        {},
                        {
                            preserveScroll: true,
                            onSuccess: () => resolve(),
                            onError: (errors) =>
                                reject(
                                    new UserFacingError(
                                        Object.values(errors)[0] ??
                                            'No se pudo cambiar el estado del servicio.',
                                    ),
                                ),
                            onFinish: () => setProcessing(false),
                        },
                    );
                }),
        });
    };

    return (
        <button
            type="button"
            className="btn-quiet px-3 py-1.5 text-xs"
            onClick={() => void toggle()}
            disabled={disabled || processing}
            aria-label={`${isActive ? 'Desactivar' : 'Activar'} ${name}`}
        >
            {processing ? 'Actualizando…' : isActive ? 'Desactivar' : 'Activar'}
        </button>
    );
}
