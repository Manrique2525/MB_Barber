import { confirmAction, UserFacingError } from '@/services/alerts';
import { router } from '@inertiajs/react';
import { useState } from 'react';

interface CommissionStatusToggleProps {
    href: string;
    label: string;
    isActive: boolean;
}

export default function CommissionStatusToggle({
    href,
    label,
    isActive,
}: CommissionStatusToggleProps) {
    const [processing, setProcessing] = useState(false);

    const toggle = async () => {
        await confirmAction({
            title: isActive ? '¿Desactivar esta regla?' : '¿Activar esta regla?',
            description: isActive
                ? `${label} dejará de considerarse para nuevas reglas. El historial existente no se modifica.`
                : `${label} volverá a estar disponible para nuevas configuraciones.`,
            confirmLabel: isActive ? 'Sí, desactivar' : 'Sí, activar',
            errorMessage: 'No se pudo cambiar el estado de la regla.',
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
                                            'No se pudo cambiar el estado de la regla.',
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
            disabled={processing}
            aria-label={`${isActive ? 'Desactivar' : 'Activar'} ${label}`}
        >
            {processing ? 'Actualizando…' : isActive ? 'Desactivar' : 'Activar'}
        </button>
    );
}
