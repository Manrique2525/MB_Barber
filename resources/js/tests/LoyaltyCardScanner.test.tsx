import LoyaltyCardScanner from '@/components/app/LoyaltyCardScanner';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const TOKEN = 'mbc_abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ12';

const { getUserMediaMock, stopMock, detectMock, fetchMock } = vi.hoisted(() => ({
    getUserMediaMock: vi.fn(),
    stopMock: vi.fn(),
    detectMock: vi.fn(),
    fetchMock: vi.fn(),
}));

function mockResponse(status: number, body: unknown = null): Response {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: vi.fn().mockResolvedValue(body),
    } as unknown as Response;
}

function renderScanner() {
    return render(<LoyaltyCardScanner endpoint="/app/acme/loyalty-card/validate" />);
}

function submitManualToken() {
    fireEvent.change(screen.getByLabelText('Código manual'), { target: { value: TOKEN } });
    fireEvent.click(screen.getByRole('button', { name: 'Validar manualmente' }));
}

describe('LoyaltyCardScanner', () => {
    beforeEach(() => {
        document.head.innerHTML = '<meta name="csrf-token" content="csrf-123">';

        getUserMediaMock.mockReset();
        stopMock.mockReset();
        detectMock.mockReset();
        fetchMock.mockReset();

        getUserMediaMock.mockResolvedValue({ getTracks: () => [{ stop: stopMock }] });
        detectMock.mockResolvedValue([]);

        Object.defineProperty(navigator, 'mediaDevices', {
            configurable: true,
            value: { getUserMedia: getUserMediaMock },
        });
        Object.defineProperty(HTMLMediaElement.prototype, 'play', {
            configurable: true,
            writable: true,
            value: vi.fn().mockResolvedValue(undefined),
        });
        Object.defineProperty(window, 'BarcodeDetector', {
            configurable: true,
            writable: true,
            value: class MockBarcodeDetector {
                detect = detectMock;
            },
        });

        vi.stubGlobal('fetch', fetchMock);
    });

    it('muestra la sección con cámara inactiva y entrada manual', () => {
        renderScanner();

        expect(screen.getByText('Escanear tarjeta')).toBeInTheDocument();
        expect(screen.getByText('Cámara inactiva')).toBeInTheDocument();
        expect(screen.getByLabelText('Código manual')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Iniciar cámara' })).toBeEnabled();
        expect(screen.getByRole('button', { name: 'Detener cámara' })).toBeDisabled();
    });

    it('inicia y detiene la cámara liberando todas las pistas', async () => {
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() => expect(screen.getByText('Cámara activa')).toBeInTheDocument());
        expect(getUserMediaMock).toHaveBeenCalledWith({
            video: { facingMode: { ideal: 'environment' } },
            audio: false,
        });

        fireEvent.click(screen.getByRole('button', { name: 'Detener cámara' }));

        await waitFor(() => expect(screen.getByText('Cámara inactiva')).toBeInTheDocument());
        expect(stopMock).toHaveBeenCalledTimes(1);
    });

    it('libera la cámara al desmontar el componente', async () => {
        const { unmount } = renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));
        await waitFor(() => expect(screen.getByText('Cámara activa')).toBeInTheDocument());

        unmount();

        expect(stopMock).toHaveBeenCalledTimes(1);
    });

    it('permite la entrada manual cuando BarcodeDetector no está disponible', async () => {
        Object.defineProperty(window, 'BarcodeDetector', {
            configurable: true,
            writable: true,
            value: undefined,
        });
        fetchMock.mockResolvedValue(
            mockResponse(200, {
                valid: true,
                customer_name: 'Ana Pérez',
                card_status: 'active',
            }),
        );
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        expect(
            screen.getByText(
                /Este navegador no puede leer QR. Puedes validar el código manualmente./,
            ),
        ).toBeInTheDocument();
        expect(getUserMediaMock).not.toHaveBeenCalled();

        submitManualToken();

        await waitFor(() => expect(screen.getByText('Tarjeta válida')).toBeInTheDocument());
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it('muestra un mensaje seguro cuando se deniega la cámara', async () => {
        getUserMediaMock.mockRejectedValueOnce(new Error('denied'));
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() =>
            expect(
                screen.getByText(
                    'No se pudo iniciar la cámara. Puedes validar el código manualmente.',
                ),
            ).toBeInTheDocument(),
        );
        expect(screen.getByText('Cámara inactiva')).toBeInTheDocument();
        expect(screen.getByLabelText('Código manual')).toBeInTheDocument();
    });

    it('valida manualmente y envía el token solo en el cuerpo POST', async () => {
        fetchMock.mockResolvedValue(
            mockResponse(200, {
                valid: true,
                customer_name: 'Ana Pérez',
                card_status: 'active',
            }),
        );
        renderScanner();

        submitManualToken();

        await waitFor(() => expect(screen.getByText('Tarjeta válida')).toBeInTheDocument());
        expect(screen.getByText('Ana Pérez')).toBeInTheDocument();
        expect(screen.getByText('active')).toBeInTheDocument();
        expect(fetchMock).toHaveBeenCalledWith(
            '/app/acme/loyalty-card/validate',
            expect.objectContaining({
                method: 'POST',
                credentials: 'same-origin',
                body: JSON.stringify({ token: TOKEN }),
                headers: expect.objectContaining({ 'X-CSRF-TOKEN': 'csrf-123' }),
            }),
        );
        expect('/app/acme/loyalty-card/validate').not.toContain(TOKEN);
    });

    it('muestra el mensaje uniforme cuando el servidor responde inválido', async () => {
        fetchMock.mockResolvedValue(
            mockResponse(200, { valid: false, customer_name: null, card_status: null }),
        );
        renderScanner();

        submitManualToken();

        await waitFor(() =>
            expect(screen.getByText('No se pudo validar la tarjeta')).toBeInTheDocument(),
        );
        expect(screen.queryByText('Tarjeta válida')).not.toBeInTheDocument();
    });

    it('evita peticiones duplicadas mientras hay una validación en curso', async () => {
        let resolveRequest: (response: Response) => void = () => undefined;
        fetchMock.mockReturnValue(
            new Promise<Response>((resolve) => {
                resolveRequest = resolve;
            }),
        );
        renderScanner();

        submitManualToken();
        fireEvent.click(screen.getByRole('button', { name: 'Validar manualmente' }));

        expect(fetchMock).toHaveBeenCalledTimes(1);
        expect(screen.getByText('Validando tarjeta…')).toBeInTheDocument();

        resolveRequest(
            mockResponse(200, {
                valid: true,
                customer_name: 'Ana Pérez',
                card_status: 'active',
            }),
        );

        await waitFor(() => expect(screen.getByText('Tarjeta válida')).toBeInTheDocument());
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });

    it.each([
        [401, 'Tu sesión terminó. Inicia sesión de nuevo.'],
        [403, 'No tienes permiso para validar tarjetas.'],
        [429, 'Demasiados intentos. Espera un momento antes de continuar.'],
        [503, 'La validación no está disponible. Intenta de nuevo.'],
    ])('gestiona el estado HTTP %i sin revelar detalles internos', async (status, message) => {
        fetchMock.mockResolvedValue(mockResponse(status));
        renderScanner();

        submitManualToken();

        await waitFor(() => expect(screen.getByText(message)).toBeInTheDocument());
        expect(document.body.textContent).not.toContain(TOKEN);
    });

    it('no muestra el token en mensajes de error', async () => {
        fetchMock.mockResolvedValue(mockResponse(422, { message: `Fallo con ${TOKEN}` }));
        renderScanner();

        submitManualToken();

        await waitFor(() =>
            expect(screen.getByText('No se pudo validar la tarjeta')).toBeInTheDocument(),
        );
        expect(screen.queryByText(TOKEN)).not.toBeInTheDocument();
        expect(document.body.textContent).not.toContain(TOKEN);
    });

    it('detiene la cámara después de una validación QR exitosa', async () => {
        detectMock.mockResolvedValueOnce([{ rawValue: TOKEN }]).mockResolvedValue([]);
        fetchMock.mockResolvedValue(
            mockResponse(200, {
                valid: true,
                customer_name: 'Ana Pérez',
                card_status: 'active',
            }),
        );
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));
        await waitFor(() => expect(screen.getByText('Tarjeta válida')).toBeInTheDocument());
        expect(stopMock).toHaveBeenCalledTimes(1);
        expect(screen.getByText('Cámara inactiva')).toBeInTheDocument();
    });

    it('no envía dos veces el mismo QR detectado mientras la cámara permanece activa', async () => {
        detectMock.mockResolvedValue([{ rawValue: TOKEN }]);
        fetchMock.mockResolvedValue(
            mockResponse(200, { valid: false, customer_name: null, card_status: null }),
        );
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));
        await new Promise((resolve) => setTimeout(resolve, 800));

        expect(detectMock.mock.calls.length).toBeGreaterThan(1);
        expect(fetchMock).toHaveBeenCalledTimes(1);
        expect(stopMock).not.toHaveBeenCalled();
    });

    it.each([
        [401, 'Tu sesión terminó. Inicia sesión de nuevo.'],
        [403, 'No tienes permiso para validar tarjetas.'],
        [429, 'Demasiados intentos. Espera un momento antes de continuar.'],
        [503, 'La validación no está disponible. Intenta de nuevo.'],
    ])('libera la cámara al recibir HTTP %i durante el escaneo', async (status, message) => {
        detectMock.mockResolvedValue([{ rawValue: TOKEN }]);
        fetchMock.mockResolvedValue(mockResponse(status));
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() => expect(screen.getByText(message)).toBeInTheDocument());
        expect(stopMock).toHaveBeenCalledTimes(1);
        expect(screen.getByText('Cámara inactiva')).toBeInTheDocument();
    });

    it('permite reenviar manualmente el mismo token tras un error transitorio', async () => {
        fetchMock.mockResolvedValueOnce(mockResponse(503)).mockResolvedValueOnce(
            mockResponse(200, {
                valid: true,
                customer_name: 'Ana Pérez',
                card_status: 'active',
            }),
        );
        renderScanner();

        submitManualToken();

        await waitFor(() =>
            expect(
                screen.getByText('La validación no está disponible. Intenta de nuevo.'),
            ).toBeInTheDocument(),
        );
        submitManualToken();

        await waitFor(() => expect(screen.getByText('Tarjeta válida')).toBeInTheDocument());
        expect(fetchMock).toHaveBeenCalledTimes(2);
    });

    it('permite volver a enviar el mismo QR tras reiniciar la cámara', async () => {
        detectMock.mockResolvedValue([{ rawValue: TOKEN }]);
        fetchMock.mockResolvedValue(
            mockResponse(200, { valid: false, customer_name: null, card_status: null }),
        );
        renderScanner();

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));
        fireEvent.click(screen.getByRole('button', { name: 'Detener cámara' }));
        await waitFor(() => expect(screen.getByText('Cámara inactiva')).toBeInTheDocument());

        fireEvent.click(screen.getByRole('button', { name: 'Iniciar cámara' }));

        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(2));
    });
});
