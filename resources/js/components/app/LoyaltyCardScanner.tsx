import Card from '@/components/app/Card';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';

interface LoyaltyCardScannerProps {
    endpoint: string;
}

interface ValidationResponse {
    valid: boolean;
    customer_name: string | null;
    card_status: string | null;
}

interface DetectedCode {
    rawValue?: unknown;
}

interface BarcodeDetectorLike {
    detect(source: HTMLVideoElement): Promise<DetectedCode[]>;
}

type BarcodeDetectorConstructor = new (options: { formats: string[] }) => BarcodeDetectorLike;

type ValidationResult =
    | { kind: 'valid'; customerName: string; cardStatus: string }
    | { kind: 'invalid' }
    | { kind: 'message'; message: string };

const SCAN_INTERVAL_MS = 250;

function csrfToken(): string {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function isValidationResponse(value: unknown): value is ValidationResponse {
    if (typeof value !== 'object' || value === null) return false;
    const candidate = value as Record<string, unknown>;

    return (
        typeof candidate.valid === 'boolean' &&
        (candidate.customer_name === null || typeof candidate.customer_name === 'string') &&
        (candidate.card_status === null || typeof candidate.card_status === 'string')
    );
}

function browserBarcodeDetector(): BarcodeDetectorConstructor | null {
    const candidate = (window as Window & { BarcodeDetector?: BarcodeDetectorConstructor })
        .BarcodeDetector;

    return typeof candidate === 'function' ? candidate : null;
}

export default function LoyaltyCardScanner({ endpoint }: LoyaltyCardScannerProps) {
    const videoRef = useRef<HTMLVideoElement | null>(null);
    const streamRef = useRef<MediaStream | null>(null);
    const detectorRef = useRef<BarcodeDetectorLike | null>(null);
    const scanTimerRef = useRef<number | null>(null);
    const mountedRef = useRef(true);
    const cameraActiveRef = useRef(false);
    const startingRef = useRef(false);
    const inFlightRef = useRef(false);
    const submittedCameraTokenRef = useRef<string | null>(null);

    const [cameraActive, setCameraActive] = useState(false);
    const [manualToken, setManualToken] = useState('');
    const [processing, setProcessing] = useState(false);
    const [result, setResult] = useState<ValidationResult | null>(null);
    const [cameraMessage, setCameraMessage] = useState<string | null>(null);

    const clearScanTimer = useCallback(() => {
        if (scanTimerRef.current !== null) {
            window.clearTimeout(scanTimerRef.current);
            scanTimerRef.current = null;
        }
    }, []);

    const stopCamera = useCallback(() => {
        clearScanTimer();
        const stream = streamRef.current;
        if (stream !== null) {
            stream.getTracks().forEach((track) => track.stop());
            streamRef.current = null;
        }
        detectorRef.current = null;
        if (videoRef.current !== null) videoRef.current.srcObject = null;
        cameraActiveRef.current = false;
        submittedCameraTokenRef.current = null;
        setCameraActive(false);
    }, [clearScanTimer]);

    useEffect(() => {
        mountedRef.current = true;

        return () => {
            mountedRef.current = false;
            stopCamera();
        };
    }, [stopCamera]);

    const validateToken = useCallback(
        async (rawToken: string, source: 'camera' | 'manual' = 'manual') => {
            const token = rawToken.trim();
            if (token === '' || inFlightRef.current) return;

            if (source === 'camera') {
                if (submittedCameraTokenRef.current === token) return;
                submittedCameraTokenRef.current = token;
            }

            inFlightRef.current = true;
            setProcessing(true);
            setResult(null);

            try {
                const headers: Record<string, string> = {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                };
                const tokenHeader = csrfToken();
                if (tokenHeader !== '') headers['X-CSRF-TOKEN'] = tokenHeader;

                const response = await fetch(endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers,
                    body: JSON.stringify({ token }),
                });

                if (response.status === 401) {
                    setResult({
                        kind: 'message',
                        message: 'Tu sesión terminó. Inicia sesión de nuevo.',
                    });
                    stopCamera();
                    return;
                }
                if (response.status === 403) {
                    setResult({
                        kind: 'message',
                        message: 'No tienes permiso para validar tarjetas.',
                    });
                    stopCamera();
                    return;
                }
                if (response.status === 429) {
                    setResult({
                        kind: 'message',
                        message: 'Demasiados intentos. Espera un momento antes de continuar.',
                    });
                    stopCamera();
                    return;
                }
                if (response.status === 503) {
                    setResult({
                        kind: 'message',
                        message: 'La validación no está disponible. Intenta de nuevo.',
                    });
                    stopCamera();
                    return;
                }
                if (!response.ok) {
                    setResult({ kind: 'invalid' });
                    stopCamera();
                    return;
                }

                const payload: unknown = await response.json();
                if (
                    isValidationResponse(payload) &&
                    payload.valid &&
                    typeof payload.customer_name === 'string' &&
                    typeof payload.card_status === 'string'
                ) {
                    setResult({
                        kind: 'valid',
                        customerName: payload.customer_name,
                        cardStatus: payload.card_status,
                    });
                    stopCamera();
                    return;
                }

                setResult({ kind: 'invalid' });
            } catch {
                setResult({ kind: 'invalid' });
                stopCamera();
            } finally {
                inFlightRef.current = false;
                setProcessing(false);
                setManualToken('');
            }
        },
        [endpoint, stopCamera],
    );

    const scan = useCallback(
        async function scanNextCode(): Promise<void> {
            if (!mountedRef.current || !cameraActiveRef.current) return;

            const video = videoRef.current;
            const detector = detectorRef.current;

            if (video !== null && detector !== null && !inFlightRef.current) {
                try {
                    const codes = await detector.detect(video);
                    const token = codes.find((code) => typeof code.rawValue === 'string')?.rawValue;
                    if (typeof token === 'string' && token.trim() !== '') {
                        await validateToken(token, 'camera');
                    }
                } catch {
                    if (mountedRef.current) {
                        setCameraMessage('No se pudo leer el código. Intenta de nuevo.');
                    }
                }
            }

            if (mountedRef.current && cameraActiveRef.current) {
                scanTimerRef.current = window.setTimeout(() => {
                    void scanNextCode();
                }, SCAN_INTERVAL_MS);
            }
        },
        [validateToken],
    );

    const startCamera = useCallback(async () => {
        if (cameraActiveRef.current || startingRef.current) return;

        const Detector = browserBarcodeDetector();
        if (Detector === null || typeof navigator.mediaDevices?.getUserMedia !== 'function') {
            setCameraMessage(
                'Este navegador no puede leer QR. Puedes validar el código manualmente.',
            );
            return;
        }

        startingRef.current = true;
        setCameraMessage(null);

        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });

            if (!mountedRef.current) {
                stream.getTracks().forEach((track) => track.stop());
                return;
            }

            streamRef.current = stream;
            const video = videoRef.current;
            if (video === null) {
                stopCamera();
                return;
            }

            video.srcObject = stream;
            if (typeof video.play === 'function') await video.play();

            detectorRef.current = new Detector({ formats: ['qr_code'] });
            cameraActiveRef.current = true;
            setCameraActive(true);
            setResult(null);
            void scan();
        } catch {
            stopCamera();
            setCameraMessage('No se pudo iniciar la cámara. Puedes validar el código manualmente.');
        } finally {
            startingRef.current = false;
        }
    }, [scan, stopCamera]);

    const submitManual = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        void validateToken(manualToken);
    };

    return (
        <Card title="Escanear tarjeta" className="mt-6">
            <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,320px)]">
                <div>
                    <div className="relative flex aspect-video items-center justify-center overflow-hidden rounded-2xl border border-gray-200 bg-gray-950 dark:border-gray-700">
                        <video
                            ref={videoRef}
                            className="size-full object-cover"
                            playsInline
                            muted
                            aria-label="Vista previa de la cámara"
                        />
                        {!cameraActive && (
                            <div className="absolute inset-0 flex items-center justify-center bg-gray-950/75 px-6 text-center">
                                <p className="text-sm text-gray-200">
                                    Inicia la cámara para leer el QR del cliente.
                                </p>
                            </div>
                        )}
                        <span
                            className={`absolute top-3 left-3 rounded-full px-3 py-1 text-xs font-medium ${
                                cameraActive
                                    ? 'bg-emerald-500 text-white'
                                    : 'bg-gray-700 text-gray-100'
                            }`}
                            aria-live="polite"
                        >
                            {cameraActive ? 'Cámara activa' : 'Cámara inactiva'}
                        </span>
                    </div>

                    <div className="mt-4 flex flex-wrap gap-2">
                        <button
                            type="button"
                            className="btn-primary"
                            onClick={() => void startCamera()}
                            disabled={cameraActive}
                        >
                            Iniciar cámara
                        </button>
                        <button
                            type="button"
                            className="btn-secondary"
                            onClick={stopCamera}
                            disabled={!cameraActive}
                        >
                            Detener cámara
                        </button>
                    </div>

                    {cameraMessage !== null && (
                        <p
                            className="mt-3 text-sm text-amber-700 dark:text-amber-300"
                            role="status"
                        >
                            {cameraMessage}
                        </p>
                    )}
                </div>

                <div className="space-y-4">
                    <form onSubmit={submitManual} className="space-y-3">
                        <div>
                            <label
                                htmlFor="manual-loyalty-token"
                                className="block text-sm font-medium text-gray-700 dark:text-gray-200"
                            >
                                Código manual
                            </label>
                            <input
                                id="manual-loyalty-token"
                                type="text"
                                value={manualToken}
                                onChange={(event) => setManualToken(event.target.value)}
                                autoComplete="off"
                                spellCheck={false}
                                placeholder="Introduce el código de la tarjeta"
                                className="mt-2 w-full rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                            />
                        </div>
                        <button
                            type="submit"
                            className="btn-secondary w-full"
                            disabled={processing || manualToken.trim() === ''}
                        >
                            Validar manualmente
                        </button>
                    </form>

                    <div aria-live="polite" aria-atomic="true" className="min-h-24">
                        {processing && (
                            <p className="text-sm text-gray-500 dark:text-gray-400" role="status">
                                Validando tarjeta…
                            </p>
                        )}

                        {result?.kind === 'valid' && (
                            <div className="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                                <p className="text-sm font-medium text-emerald-800 dark:text-emerald-200">
                                    Tarjeta válida
                                </p>
                                <dl className="mt-3 space-y-2 text-sm">
                                    <div>
                                        <dt className="text-gray-500 dark:text-gray-400">
                                            Cliente
                                        </dt>
                                        <dd className="font-medium text-gray-800 dark:text-white/90">
                                            {result.customerName}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-gray-500 dark:text-gray-400">
                                            Estado de tarjeta
                                        </dt>
                                        <dd className="font-medium text-gray-800 dark:text-white/90">
                                            {result.cardStatus}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        )}

                        {result?.kind === 'invalid' && (
                            <p
                                className="rounded-2xl bg-red-50 p-4 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"
                                role="alert"
                            >
                                No se pudo validar la tarjeta
                            </p>
                        )}

                        {result?.kind === 'message' && (
                            <p
                                className="rounded-2xl bg-amber-50 p-4 text-sm font-medium text-amber-800 dark:bg-amber-500/10 dark:text-amber-200"
                                role="alert"
                            >
                                {result.message}
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </Card>
    );
}
