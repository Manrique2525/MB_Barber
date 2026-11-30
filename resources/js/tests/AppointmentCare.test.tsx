import AppointmentCareIndex from '@/pages/App/AppointmentCare/Index';
import type {
    AppointmentCareAction,
    AppointmentCareItem,
    AppointmentCarePageProps,
    AppointmentCareProps,
} from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
    routerGet: vi.fn(),
    usePageMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ title }: { title: string }) => <>{title}</>,
    Link: ({ href, children }: { href: string; children: ReactNode; [key: string]: unknown }) => (
        <a href={href}>{children}</a>
    ),
    router: { get: mocks.routerGet },
    usePage: () => mocks.usePageMock(),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const action = (
    key: string,
    label: string,
    href: string | null = null,
    reason: string | null = null,
): AppointmentCareAction => ({
    key,
    label,
    kind: href === null ? 'unavailable' : 'link',
    href,
    method: href === null ? null : 'GET',
    enabled: href !== null,
    reason,
});

const appointment = (overrides: Partial<AppointmentCareItem> = {}): AppointmentCareItem => ({
    public_id: '01JCARE0000000000000000001',
    section: 'attention',
    section_label: 'Requiere atención',
    status: 'checked_in',
    status_label: 'Check-in',
    priority: 'high',
    priority_label: 'Atención prioritaria',
    reason: 'La cita requiere seguimiento inmediato según su estado y horario registrado.',
    date: '2026-11-28',
    time: '10:00',
    end_time: '10:30',
    timezone: 'America/Santo_Domingo',
    timezone_origin: 'branch',
    branch: {
        public_id: '01JBRANCH',
        name: 'Central',
        timezone: 'America/Santo_Domingo',
    },
    barber: { public_id: '01JBARBER', name: 'Luis Pérez' },
    customer: {
        public_id: '01JCUSTOMER',
        display_name: 'Ana Prueba',
        email: 'ana@example.test',
        phone: '809-555-0101',
        is_active: true,
        is_merged: false,
    },
    services: [{ name: 'Corte', duration_minutes: 30 }],
    pending_services: ['Corte'],
    notes: 'Prefiere esperar en recepción.',
    cancellation_reason: null,
    estimated_price: {
        minor: 150000,
        currency: 'DOP',
        notice: 'Precio estimado de catálogo; no constituye venta ni comprobante de pago.',
    },
    timeline: [
        { key: 'checked_in', label: 'Llegada registrada', date: '2026-11-28', time: '09:55' },
    ],
    actions: [
        action(
            'view_detail',
            'Ver detalle de la cita',
            '/app/mb/atencion-citas?appointment=01JCARE0000000000000000001',
        ),
        action('view_customer', 'Ver cliente', '/app/mb/customers/01JCUSTOMER'),
        action('view_profile_360', 'Ver Perfil 360', '/app/mb/customers/01JCUSTOMER'),
        action(
            'confirm',
            'Confirmar cita',
            null,
            'La cita no está en un estado compatible con esta acción.',
        ),
        action(
            'start_service',
            'Iniciar atención',
            null,
            'El sistema no expone una ruta HTTP para iniciar atenciones; D-AR-08 continúa sin implementación.',
        ),
        action(
            'view_sale',
            'Ver venta relacionada',
            null,
            'No existen ventas, pagos, descuentos ni reembolsos registrados en el sistema.',
        ),
    ],
    ...overrides,
});

const props = (overrides: Partial<AppointmentCareProps> = {}): AppointmentCareProps => ({
    available: true,
    generated_at: { date: '2026-11-28', time: '11:00' },
    date: '2026-11-28',
    timezone: 'America/Santo_Domingo',
    scope: 'tenant',
    filters: {
        date: '2026-11-28',
        branch: 'all',
        barber: 'all',
        status: 'all',
        time_window: 'all',
        per_page: 15,
        page: 1,
        appointment: '',
    },
    options: {
        branches: [
            {
                value: '01JBRANCH',
                label: 'Central',
                timezone: 'America/Santo_Domingo',
            },
        ],
        barbers: [{ value: '01JBARBER', label: 'Luis Pérez' }],
        statuses: [
            { value: 'all', label: 'Todos los estados' },
            { value: 'confirmed', label: 'Confirmada' },
            { value: 'checked_in', label: 'Check-in' },
        ],
        time_windows: [
            { value: 'all', label: 'Todos los horarios' },
            { value: 'morning', label: 'Mañana (00:00–12:00)' },
            { value: 'afternoon', label: 'Tarde (12:00–18:00)' },
        ],
        per_page: [15, 25, 50],
    },
    summary: [
        { key: 'all', label: 'Citas del día', count: 1, tone: 'primary' },
        { key: 'attention', label: 'Requiere atención', count: 1, tone: 'warning' },
    ],
    items: {
        current_page: 1,
        data: [appointment()],
        from: 1,
        last_page: 1,
        per_page: 15,
        to: 1,
        total: 1,
    },
    unavailable: [
        {
            key: 'lifecycle_transitions',
            label: 'Cambios de estado',
            reason: 'D-AR-08 define la secuencia real, pero el sistema no expone rutas HTTP para ejecutarla.',
        },
    ],
    notice: 'Citas reales del día con seguimiento derivado de sus estados registradas. Las operaciones de atención permanecen deshabilitadas.',
    ...overrides,
});

const renderCare = (overrides: Partial<AppointmentCareProps> = {}) =>
    render(<AppointmentCareIndex {...({ care: props(overrides) } as AppointmentCarePageProps)} />);

describe('AppointmentCareIndex', () => {
    beforeEach(() => {
        mocks.routerGet.mockReset();
        mocks.usePageMock.mockReturnValue({
            props: {
                tenant: { slug: 'mb' },
                flash: {},
                errors: {},
            },
        });
    });

    it('muestra citas reales, cliente, servicios y navegación disponible', () => {
        renderCare();

        expect(screen.getByRole('heading', { name: 'Centro de atención de citas' })).toBeTruthy();
        expect(screen.getByText('Ana Prueba')).toBeTruthy();
        expect(screen.getByText('Luis Pérez · Central · Corte')).toBeTruthy();
        expect(screen.getByText('ana@example.test · 809-555-0101')).toBeTruthy();
        expect(screen.getByText('Pendientes: Corte')).toBeTruthy();
        expect(screen.getByText('Llegada registrada · 2026-11-28 09:55')).toBeTruthy();

        const detail = screen.getByRole('link', { name: 'Ver detalle de la cita' });
        expect(detail.getAttribute('href')).toBe(
            '/app/mb/atencion-citas?appointment=01JCARE0000000000000000001',
        );
        expect(screen.getByRole('link', { name: 'Ver Perfil 360' }).getAttribute('href')).toBe(
            '/app/mb/customers/01JCUSTOMER',
        );
    });

    it('no convierte transiciones inexistentes en botones ejecutables', () => {
        renderCare();

        expect(screen.queryByRole('button', { name: 'Iniciar atención' })).toBeNull();
        expect(screen.getByText(/acciones no ejecutables/)).toBeTruthy();
        expect(
            screen.getByText(
                'El sistema no expone una ruta HTTP para iniciar atenciones; D-AR-08 continúa sin implementación.',
            ),
        ).toBeTruthy();
        expect(screen.getByText('Cambios de estado')).toBeTruthy();
    });

    it('aplica filtros de estado y horario sin mutar la cita', () => {
        renderCare();

        const selects = screen.getAllByRole('combobox');
        fireEvent.change(selects[0], { target: { value: 'checked_in' } });
        fireEvent.change(selects[1], { target: { value: 'morning' } });
        fireEvent.click(screen.getByRole('button', { name: 'Aplicar filtros' }));

        expect(mocks.routerGet).toHaveBeenCalledTimes(1);
        const url = String(mocks.routerGet.mock.calls[0][0]);
        expect(url).toContain('status=checked_in');
        expect(url).toContain('time_window=morning');
        expect(url).toContain('page=1');
        expect(url).toContain('/app/mb/atencion-citas?');
    });

    it('muestra estado vacío cuando no hay citas', () => {
        renderCare({
            items: {
                current_page: 1,
                data: [],
                from: null,
                last_page: 1,
                per_page: 15,
                to: null,
                total: 0,
            },
        });

        expect(screen.getByText('No hay citas para estos filtros')).toBeTruthy();
    });

    it('muestra errores de validación del backend', () => {
        mocks.usePageMock.mockReturnValue({
            props: {
                tenant: { slug: 'mb' },
                flash: {},
                errors: { status: 'El estado seleccionado no es válido.' },
            },
        });

        renderCare();

        expect(screen.getByRole('alert').textContent).toBe('El estado seleccionado no es válido.');
    });
});
