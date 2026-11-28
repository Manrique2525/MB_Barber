import ExecutiveReports from '@/pages/App/Executive/Reports';
import type { ExecutiveReportsProps } from '@/types';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { routerGet, fetchMock } = vi.hoisted(() => ({
    routerGet: vi.fn(),
    fetchMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: { get: routerGet },
    usePage: () => ({
        props: {
            tenant: { slug: 'acme' },
            flash: {},
        },
    }),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children?: ReactNode }) => <div>{children}</div>,
}));

const props = {
    available: true,
    filters: {
        date_from: '2026-11-01',
        date_to: '2026-11-30',
        branch: 'all',
        barber: 'all',
        service: 'all',
        status: 'all',
        per_page: 15,
        report: 'appointments',
    },
    report: 'appointments',
    definition: {
        label: 'Detalle de citas',
        description:
            'Citas del periodo con estado, sucursal, barbero, cliente y servicios reservados.',
    },
    table: {
        headers: [
            'Fecha',
            'Hora',
            'Cita',
            'Estado',
            'Sucursal',
            'Barbero',
            'Cliente',
            'Servicios reservados',
        ],
        rows: [
            [
                '2026-11-20',
                '10:30',
                'APPOINTMENT01',
                'Completada',
                'Sucursal Centro',
                'Ana Barbero',
                'Cliente Uno',
                'Corte, Afeitado',
            ],
        ],
        pagination: {
            current_page: 1,
            last_page: 2,
            per_page: 15,
            total: 16,
            from: 1,
            to: 15,
        },
    },
    options: {
        branches: [{ value: 'branch-01', label: 'Sucursal Centro' }],
        barbers: [{ value: 'barber-01', label: 'Ana Barbero' }],
        services: [{ value: 'service-01', label: 'Corte' }],
        statuses: [
            { value: 'all', label: 'Todos los estados' },
            { value: 'completed', label: 'Completada' },
        ],
        per_page: [15, 25, 50],
        reports: [
            { value: 'appointments', label: 'Detalle de citas', description: 'Detalle' },
            {
                value: 'all',
                label: 'Libro ejecutivo completo',
                description: 'Libro',
                formats: ['xlsx'],
            },
        ],
    },
    notice: 'Reporte de solo lectura.',
} as unknown as ExecutiveReportsProps;

describe('reportes generales', () => {
    beforeEach(() => {
        routerGet.mockReset();
        fetchMock.mockReset();
        global.fetch = fetchMock as unknown as typeof fetch;
        vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:exportacion');
        vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => {});
        vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {});
        window.history.pushState({}, '', '/app/acme/ejecutivo/reportes');
    });

    it('muestra la tabla paginada con datos reales', () => {
        render(<ExecutiveReports {...props} />);

        expect(screen.getByText('Reportes generales')).toBeTruthy();
        expect(screen.getByText('APPOINTMENT01')).toBeTruthy();
        expect(screen.getByText('Cliente Uno')).toBeTruthy();
        expect(screen.getByText('1–15 de 16')).toBeTruthy();
        expect(screen.getByText('Exportar reporte')).toBeTruthy();
    });

    it('envía filtros combinados y el reporte seleccionado', () => {
        render(<ExecutiveReports {...props} />);

        fireEvent.change(screen.getByLabelText('Barbero'), {
            target: { value: 'barber-01' },
        });
        fireEvent.change(screen.getByLabelText('Estado de cita'), {
            target: { value: 'completed' },
        });
        fireEvent.click(screen.getByRole('button', { name: 'Aplicar' }));

        const url = String(routerGet.mock.calls[0]?.[0] ?? '');
        expect(url).toContain('barber=barber-01');
        expect(url).toContain('status=completed');
        expect(url).toContain('report=appointments');
    });

    it('descarga la exportación con el reporte y formato seleccionados', async () => {
        fetchMock.mockResolvedValue({
            ok: true,
            blob: vi.fn().mockResolvedValue(new Blob(['contenido'])),
            headers: { get: () => 'attachment; filename="detalle-citas.csv"' },
        });

        render(<ExecutiveReports {...props} />);

        fireEvent.click(screen.getByRole('button', { name: 'Descargar' }));

        await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(1));

        const url = String(fetchMock.mock.calls[0]?.[0] ?? '');
        expect(url).toContain('report=appointments');
        expect(url).toContain('format=csv');
    });

    it('muestra estado vacío cuando el reporte no tiene filas', () => {
        render(
            <ExecutiveReports {...props} table={{ ...props.table, rows: [], pagination: null }} />,
        );

        expect(screen.getByText('Sin datos para los filtros')).toBeTruthy();
    });
});
