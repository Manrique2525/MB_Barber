import type { SweetAlertPosition, SweetAlertResult } from 'sweetalert2';

type SweetAlert = (typeof import('sweetalert2'))['default'];

let swalPromise: Promise<SweetAlert> | null = null;

async function getSwal(): Promise<SweetAlert> {
    if (!swalPromise) {
        swalPromise = Promise.all([
            import('sweetalert2'),
            import('sweetalert2/dist/sweetalert2.min.css'),
        ]).then(([module]) => module.default);
    }
    return swalPromise;
}

export type AlertTone = 'success' | 'error' | 'warning' | 'info';
export type AlertPosition = Extract<
    SweetAlertPosition,
    'top' | 'top-start' | 'top-end' | 'center' | 'bottom' | 'bottom-start' | 'bottom-end'
>;

export interface ShowToastOptions {
    position?: AlertPosition;
    timer?: number;
}

export interface ConfirmOptions {
    title: string;
    description?: string;
    confirmLabel?: string;
    cancelLabel?: string;
}

export interface ConfirmDeleteOptions extends ConfirmOptions {
    successMessage?: string;
    errorMessage?: string;
    onConfirm: () => string | void | Promise<string | void>;
}

export interface ConfirmActionOptions extends ConfirmOptions {
    errorMessage?: string;
    onConfirm: () => void | Promise<void>;
}

export class UserFacingError extends Error {}

const defaultTimers: Record<AlertTone, number> = {
    success: 3200,
    error: 5000,
    warning: 4500,
    info: 4000,
};

const announcedFlashMessages = new Set<string>();
let deleteInFlight = false;

function normalizeError(error: unknown, fallback: string): string {
    if (error instanceof UserFacingError && error.message.trim().length > 0) {
        return error.message;
    }

    if (typeof error === 'string' && error.trim().length > 0) {
        return error;
    }

    return fallback;
}

export function markFlashAnnounced(message?: string | null): void {
    if (!message) return;
    announcedFlashMessages.add(message);
}

export function isFlashAnnounced(message?: string | null): boolean {
    return Boolean(message && announcedFlashMessages.has(message));
}

export function clearAnnouncedFlashMessages(): void {
    announcedFlashMessages.clear();
}

export function resetAlertState(): void {
    clearAnnouncedFlashMessages();
    deleteInFlight = false;
}

export async function showToast(
    message: string,
    tone: AlertTone = 'info',
    options: ShowToastOptions = {},
): Promise<SweetAlertResult> {
    markFlashAnnounced(message);
    const Swal = await getSwal();

    return Swal.fire({
        toast: true,
        position: options.position ?? 'top-end',
        icon: tone,
        title: message,
        showConfirmButton: false,
        timer: options.timer ?? defaultTimers[tone],
        timerProgressBar: true,
        width: 'auto',
        customClass: {
            popup: 'swal-tail-toast',
            title: 'swal-tail-toast-title',
            icon: `swal-tail-icon swal-tail-icon-${tone}`,
        },
        showClass: {
            popup: 'swal-tail-fade-in',
        },
        hideClass: {
            popup: 'swal-tail-fade-out',
        },
    });
}

export function showSuccess(
    message: string,
    options?: ShowToastOptions,
): Promise<SweetAlertResult> {
    return showToast(message, 'success', options);
}

export function showError(message: string, options?: ShowToastOptions): Promise<SweetAlertResult> {
    return showToast(message, 'error', options);
}

export function showWarning(
    message: string,
    options?: ShowToastOptions,
): Promise<SweetAlertResult> {
    return showToast(message, 'warning', options);
}

export function showInfo(message: string, options?: ShowToastOptions): Promise<SweetAlertResult> {
    return showToast(message, 'info', options);
}

async function showConfirmDialog(
    options: ConfirmOptions & { confirmLabel: string },
): Promise<boolean> {
    const Swal = await getSwal();
    const result = await Swal.fire({
        title: options.title,
        text: options.description,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: options.confirmLabel,
        cancelButtonText: options.cancelLabel ?? 'Cancelar',
        buttonsStyling: false,
        reverseButtons: true,
        focusCancel: true,
        allowOutsideClick: () => !deleteInFlight,
        allowEscapeKey: true,
        customClass: {
            container: 'swal-tail-container',
            popup: 'swal-tail-popup',
            title: 'swal-tail-title',
            htmlContainer: 'swal-tail-text',
            actions: 'swal-tail-actions',
            confirmButton: 'swal-tail-confirm',
            cancelButton: 'swal-tail-cancel',
            icon: 'swal-tail-icon swal-tail-icon-warning',
        },
        showClass: {
            popup: 'swal-tail-fade-in',
        },
        hideClass: {
            popup: 'swal-tail-fade-out',
        },
    });

    return result.isConfirmed;
}

export async function confirmAction(options: ConfirmActionOptions): Promise<boolean> {
    const confirmed = await showConfirmDialog({
        ...options,
        confirmLabel: options.confirmLabel ?? 'Continuar',
    });
    if (!confirmed) return false;

    try {
        await options.onConfirm();
        return true;
    } catch (error) {
        await showError(
            normalizeError(error, options.errorMessage ?? 'No se pudo completar la acción.'),
        );
        return false;
    }
}

export async function confirmDelete(options: ConfirmDeleteOptions): Promise<boolean> {
    if (deleteInFlight) {
        return false;
    }

    const confirmed = await showConfirmDialog({
        ...options,
        confirmLabel: options.confirmLabel ?? 'Sí, eliminar',
    });
    if (!confirmed) {
        return false;
    }

    deleteInFlight = true;

    try {
        const confirmedMessage = await options.onConfirm();
        const message =
            typeof confirmedMessage === 'string' ? confirmedMessage : options.successMessage;
        if (message) {
            await showSuccess(message);
        }
        return true;
    } catch (error) {
        await showError(
            normalizeError(error, options.errorMessage ?? 'No se pudo completar la eliminación.'),
        );
        return false;
    } finally {
        deleteInFlight = false;
    }
}
