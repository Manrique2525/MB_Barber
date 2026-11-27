import { router } from '@inertiajs/react';
import { useState } from 'react';
import { confirmDelete, UserFacingError } from '@/services/alerts';

type ResourceGender = 'masculine' | 'feminine';

interface DeleteButtonProps {
    href: string;
    label: string;
    resource: string;
    gender?: ResourceGender;
    title?: string;
    description?: string;
    successMessage?: string;
    errorMessage?: string;
}

export default function DeleteButton({
    href,
    label,
    resource,
    gender = 'masculine',
    title,
    description,
    successMessage,
    errorMessage,
}: DeleteButtonProps) {
    const [processing, setProcessing] = useState(false);

    const remove = async () => {
        if (processing) return;

        setProcessing(true);
        try {
            await confirmDelete({
                title: title ?? `¿Eliminar ${gender === 'feminine' ? 'esta' : 'este'} ${resource}?`,
                description:
                    description ?? `Se eliminará "${label}". Esta acción no se puede deshacer.`,
                successMessage,
                errorMessage,
                onConfirm: () =>
                    new Promise<string | void>((resolve, reject) => {
                        let settled = false;
                        router.delete(href, {
                            preserveScroll: true,
                            onSuccess: (page) => {
                                settled = true;
                                const flash = page.props.flash as
                                    { success?: string | null; error?: string | null } | undefined;
                                if (flash?.error) {
                                    reject(new UserFacingError(flash.error));
                                    return;
                                }
                                resolve(flash?.success ?? undefined);
                            },
                            onError: (errors) => {
                                settled = true;
                                const message = Object.values(errors)[0];
                                reject(
                                    new UserFacingError(
                                        message ?? errorMessage ?? 'No se pudo eliminar.',
                                    ),
                                );
                            },
                            onFinish: () => {
                                if (!settled) {
                                    reject(
                                        new UserFacingError(
                                            errorMessage ?? 'No se pudo completar la eliminación.',
                                        ),
                                    );
                                }
                            },
                        });
                    }),
            });
        } finally {
            setProcessing(false);
        }
    };

    return (
        <button
            type="button"
            className="btn-danger h-9! rounded-[10px] px-3 text-xs shadow-theme-xs"
            onClick={() => void remove()}
            disabled={processing}
            aria-label={`Eliminar ${resource} ${label}`}
        >
            {processing ? 'Eliminando...' : 'Eliminar'}
        </button>
    );
}
