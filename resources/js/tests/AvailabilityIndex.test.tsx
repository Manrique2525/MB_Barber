import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps, ReactNode } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import AvailabilityIndex from '@/pages/App/Availability/Index';

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    usePage: () => ({ props: { tenant: null } }),
}));

const fetchMock = vi.fn();

function jsonResponse(body: unknown, status = 200): Response {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: async () => body,
    } as Response;
}

function renderPage(overrides: Partial<ComponentProps<typeof AvailabilityIndex>> = {}) {
    const props = {
        branches: [{ public_id: 'bra-1', name: 'Sucursal Centro' }],
        branch_timezones: { 'bra-1': 'America/Mexico_City' },
        barbers: [{ public_id: 'bar-1', name: 'María López' }],
        services: [
            {
                id: 1,
                public_id: 'ser-1',
                name: 'Corte',
                duration_minutes: 30,
                buffer_before_minutes: 0,
                buffer_after_minutes: 0,
            },
        ],
        timezone: 'America/Santo_Domingo',
        limitsToOwnBarber: false,
        ...overrides,
    } as ComponentProps<typeof AvailabilityIndex>;

    return render(<AvailabilityIndex {...props} />);
}

describe('Disponibilidad', () => {
    afterEach(() => {
        fetchMock.mockReset();
        vi.unstubAllGlobals();
    });

    it('anuncia la carga y limpia resultados obsoletos cuando falla una consulta', async () => {
        const user = userEvent.setup();
        vi.stubGlobal('fetch', fetchMock);
        fetchMock
            .mockResolvedValueOnce(
                jsonResponse({
                    timezone: 'America/Santo_Domingo',
                    service_summary: {
                        occupied_minutes: 30,
                        total_duration_minutes: 30,
                        buffer_before_minutes: 0,
                        buffer_after_minutes: 0,
                    },
                    barbers: [
                        {
                            public_id: 'bar-1',
                            name: 'María López',
                            slots: [],
                        },
                    ],
                }),
            )
            .mockResolvedValueOnce(jsonResponse({ message: 'SQLSTATE[23000]' }, 403));

        renderPage();

        await user.click(screen.getByRole('button', { name: 'Consultar disponibilidad' }));
        expect(await screen.findByText('María López')).toBeInTheDocument();

        await user.click(screen.getByRole('button', { name: 'Consultar disponibilidad' }));

        await waitFor(() => {
            expect(screen.queryByText('María López')).not.toBeInTheDocument();
        });
        expect(
            screen.getByText('No tienes permiso para consultar esta disponibilidad.'),
        ).toBeInTheDocument();
        expect(screen.queryByText('SQLSTATE[23000]')).not.toBeInTheDocument();
    });

    it('muestra un mensaje seguro cuando la respuesta no es válida', async () => {
        const user = userEvent.setup();
        vi.stubGlobal('fetch', fetchMock);
        fetchMock.mockResolvedValueOnce(
            jsonResponse({ message: 'Exception: SQLSTATE[23000]' }, 500),
        );

        renderPage();

        await user.click(screen.getByRole('button', { name: 'Consultar disponibilidad' }));

        expect(
            await screen.findByText('No se pudo consultar la disponibilidad. Intenta de nuevo.'),
        ).toBeInTheDocument();
        expect(screen.queryByText('Exception: SQLSTATE[23000]')).not.toBeInTheDocument();
    });

    it('muestra la zona efectiva de la sucursal seleccionada', () => {
        renderPage();

        expect(
            screen.getByText(/Zona horaria efectiva de la sucursal: America\/Mexico_City/),
        ).toBeInTheDocument();
        expect(screen.queryByText(/Zona horaria base tenant/)).not.toBeInTheDocument();
    });

    it('limita la consulta al barbero propio cuando el contexto es propio', () => {
        renderPage({ limitsToOwnBarber: true });

        expect(screen.getByText('María López')).toBeInTheDocument();
        expect(screen.queryByText('Todos los barberos activos')).not.toBeInTheDocument();
    });
});
