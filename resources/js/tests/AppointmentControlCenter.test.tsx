import AppointmentControlCenterIndex from '@/pages/App/AppointmentControl/Index';
import type {
    AppointmentCareItem,
    AppointmentControlCenterPageProps,
    AppointmentControlCenterProps,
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

const appointment = (overrides: Partial<AppointmentCareItem> = {}): AppointmentCareItem => ({
    public_id: '01JCONTROL00000000000000001',
    section: 'attention',
    section_label: 'Requiere atención',
    status: 'checked_in',
    status_label: 'Check-in',
    priority: 'high',
    priority_label: 'Atención prioritaria',
    reason: 'La cita tiene check-in registrado.',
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
    notes: null,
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
        {
            key: 'view_detail',
            label: 'Ver detalle de la cita',
            kind: 'link',
            href: '/app/mb/atencion-citas?appointment=01JCONTROL00000000000000001',
            method: 'GET',
            enabled: true,
            reason: null,
        },
    ],
    ...overrides,
});

const props = (
    overrides: Partial<AppointmentControlCenterProps> = {},
): AppointmentControlCenterProps => ({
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
            { value: 'checked_in', label: 'Check-in' },
        ],
        time_windows: [
            { value: 'all', label: 'Todos los horarios' },
            { value: 'morning', label: 'Mañana' },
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
    activity_summary: [],
    live: {
        refresh_interval_seconds: 30,
        in_service: 1,
        checked_in: 1,
        starting_soon: 1,
        overdue: 0,
        alerts: [
            {
                key: 'overdue',
                tone: 'danger',
                label: 'Cita atrasada',
                description: 'Una cita superó su hora de inicio sin estado terminal.',
            },
        ],
    },
    workload: {
        by_barber: [
            {
                key: 'barber-1',
                name: 'Luis Pérez',
                appointment_count: 1,
                active_count: 1,
                attention_count: 1,
                booked_minutes: 30,
                href: '/app/mb/actividad?barber=01JBARBER',
            },
        ],
        by_branch: [],
    },
    incidents: {
        can_create: true,
        can_resolve: true,
        types: [{ value: 'delay', label: 'Retraso' }],
        open: [
            {
                public_id: '01JINCIDENT',
                type: 'delay',
                type_label: 'Retraso',
                status: 'open',
                status_label: 'Abierta',
                description: 'El cliente llegó tarde.',
                resolution_note: null,
                reported_by: 'Recepción',
                reported_at: {
                    date: '2026-11-28',
                    time: '10:05',
                    timezone: 'America/Santo_Domingo',
                },
                resolved_by: null,
                resolved_at: null,
                can_resolve: true,
                appointment: {
                    public_id: '01JCONTROL00000000000000001',
                    date: '2026-11-28',
                    time: '10:00',
                    end_time: '10:30',
                    href: '/app/mb/actividad?appointment=01JCONTROL00000000000000001',
                    branch: { public_id: '01JBRANCH', name: 'Central' },
                    barber: 'Luis Pérez',
                    customer: 'Ana Prueba',
                },
            },
        ],
        history: [],
        history_limit: 10,
        limited: false,
        notice: 'Incidencias reales registradas por el equipo.',
    },
    timeline: [
        {
            key: 'transition-1',
            label: 'Cambió de Confirmada a Check-in',
            from_status: 'confirmed',
            from_status_label: 'Confirmada',
            to_status: 'checked_in',
            to_status_label: 'Check-in',
            date: '2026-11-28',
            time: '09:55',
            timezone: 'America/Santo_Domingo',
            reason: 'Llegada del cliente.',
            actor_type: 'user',
            appointment: {
                public_id: '01JCONTROL00000000000000001',
                href: '/app/mb/actividad?appointment=01JCONTROL00000000000000001',
            },
            branch: { public_id: '01JBRANCH', name: 'Central' },
            barber: 'Luis Pérez',
            customer: 'Ana Prueba',
        },
    ],
    unavailable: [],
    notice: 'Citas reales del día con seguimiento derivado de sus estados registrados.',
    context_links: [
        {
            key: 'activity',
            label: 'Centro de actividad',
            description: 'Pulso, carga, incidencias e historial completo de la jornada.',
            href: '/app/mb/actividad?date=2026-11-28',
        },
    ],
    ...overrides,
});

const renderControl = (overrides: Partial<AppointmentControlCenterProps> = {}) =>
    render(
        <AppointmentControlCenterIndex
            {...({ control: props(overrides) } as AppointmentControlCenterPageProps)}
        />,
    );

describe('AppointmentControlCenterIndex', () => {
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

    it('muestra pulso, carga, incidencias, accesos y citas reales', () => {
        renderControl();

        expect(screen.getByRole('heading', { name: 'Centro de control de citas' })).toBeTruthy();
        expect(screen.getByText('En servicio')).toBeTruthy();
        expect(screen.getByText('Cita atrasada')).toBeTruthy();
        expect(screen.getByText('El cliente llegó tarde.')).toBeTruthy();
        expect(screen.getByText('Centro de actividad')).toBeTruthy();
        expect(screen.getByText('Ana Prueba')).toBeTruthy();
        expect(screen.getByText('Luis Pérez · Central · Corte')).toBeTruthy();
        expect(screen.getByText('Cambió de Confirmada a Check-in')).toBeTruthy();
    });

    it('aplica filtros usando la ruta del centro de control', () => {
        renderControl();

        fireEvent.change(screen.getByLabelText('Fecha local'), {
            target: { value: '2026-11-29' },
        });
        fireEvent.click(screen.getByRole('button', { name: 'Aplicar filtros' }));

        expect(mocks.routerGet).toHaveBeenCalledTimes(1);
        expect(mocks.routerGet.mock.calls[0][0]).toContain('/app/mb/control-citas?');
        expect(mocks.routerGet.mock.calls[0][0]).toContain('date=2026-11-29');
        expect(mocks.routerGet.mock.calls[0][0]).toContain('page=1');
    });

    it('muestra el motivo cuando el centro no está disponible', () => {
        renderControl({
            available: false,
            notice: 'No hay sucursales activas para operar.',
            unavailable: [
                {
                    key: 'branches',
                    label: 'Sucursales',
                    reason: 'El espacio no tiene sucursales activas.',
                },
            ],
        });

        expect(screen.getByText('Centro no disponible')).toBeTruthy();
        expect(screen.getByText('No hay sucursales activas para operar.')).toBeTruthy();
        expect(screen.getByText(/El espacio no tiene sucursales activas/)).toBeTruthy();
    });
});
