import OperationalActivityIndex from '@/pages/App/Activity/Index';
import type {
    OperationalActivityAction,
    OperationalActivityItem,
    OperationalActivityPageProps,
    OperationalActivityProps,
} from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const mocks = vi.hoisted(() => ({
    routerGet: vi.fn(),
    routerPost: vi.fn(),
    routerPatch: vi.fn(),
    usePageMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ title }: { title: string }) => <>{title}</>,
    Link: ({
        href,
        children,
        'aria-label': ariaLabel,
    }: {
        href: string;
        children: ReactNode;
        'aria-label'?: string;
    }) => (
        <a href={href} aria-label={ariaLabel}>
            {children}
        </a>
    ),
    router: {
        get: mocks.routerGet,
        post: mocks.routerPost,
        patch: mocks.routerPatch,
    },
    usePage: () => mocks.usePageMock(),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

const action = (
    key: string,
    label: string,
    href: string | null = null,
): OperationalActivityAction => ({
    key,
    label,
    kind: href === null ? 'unavailable' : 'link',
    href,
    method: href === null ? null : 'GET',
    enabled: href !== null,
    reason: href === null ? 'No existe un flujo implementado.' : null,
});

const item = (overrides: Partial<OperationalActivityItem> = {}): OperationalActivityItem => ({
    public_id: '01JACTIVITY00000000000000001',
    section: 'attention',
    section_label: 'Requiere atención',
    status: 'checked_in',
    status_label: 'Check-in',
    priority: 'high',
    priority_label: 'Atención inmediata',
    reason: 'La cita tiene check-in registrado.',
    date: '2026-11-28',
    time: '10:00',
    end_time: '10:30',
    timezone: 'America/Santo_Domingo',
    timezone_origin: 'tenant',
    event: { label: null, date: null, time: null },
    branch: { public_id: '01JBRANCH', name: 'Central', timezone: 'America/Santo_Domingo' },
    barber: { public_id: '01JBARBER', name: 'Luis Pérez' },
    customer: {
        public_id: '01JCUSTOMER',
        display_name: 'Ana Prueba',
        is_active: true,
        is_merged: false,
    },
    services: [{ name: 'Corte', duration_minutes: 30 }],
    pending_services: ['Corte'],
    cancellation_reason: null,
    actions: [
        action(
            'view_activity',
            'Ver detalle',
            '/app/mb/actividad?appointment=01JACTIVITY00000000000000001',
        ),
        action('view_customer', 'Ver cliente', '/app/mb/customers/01JCUSTOMER'),
        action('manage_appointment', 'Gestionar cita'),
    ],
    ...overrides,
});

const props = (overrides: Partial<OperationalActivityProps> = {}): OperationalActivityProps =>
    ({
        available: true,
        generated_at: { date: '2026-11-28', time: '11:00' },
        date: '2026-11-28',
        timezone: 'America/Santo_Domingo',
        scope: 'tenant',
        filters: {
            date: '2026-11-28',
            branch: 'all',
            barber: 'all',
            section: 'all',
            per_page: 15,
            page: 1,
            appointment: '',
        },
        options: {
            branches: [{ value: '01JBRANCH', label: 'Central', timezone: 'America/Santo_Domingo' }],
            barbers: [{ value: '01JBARBER', label: 'Luis Pérez' }],
            sections: [
                { value: 'all', label: 'Todas las actividades' },
                { value: 'attention', label: 'Requiere atención' },
            ],
            per_page: [15, 25, 50],
        },
        live: {
            refresh_interval_seconds: 30,
            in_service: 1,
            checked_in: 1,
            starting_soon: 2,
            overdue: 0,
            alerts: [
                {
                    key: 'in_service',
                    tone: 'info',
                    label: 'Servicios en curso',
                    description: 'Hay 1 cita en servicio en este momento.',
                },
            ],
        },
        timeline: [
            {
                key: 'history-1',
                label: 'Cambió de Pendiente a Confirmada',
                from_status: 'pending',
                from_status_label: 'Pendiente',
                to_status: 'confirmed',
                to_status_label: 'Confirmada',
                date: '2026-11-28',
                time: '10:45',
                timezone: 'America/Santo_Domingo',
                reason: null,
                actor_type: 'user',
                appointment: {
                    public_id: '01JACTIVITY00000000000000001',
                    href: '/app/mb/actividad?appointment=01JACTIVITY00000000000000001',
                },
                branch: { public_id: '01JBRANCH', name: 'Central' },
                barber: 'Luis Pérez',
                customer: 'Ana Prueba',
            },
        ],
        summary: [
            { key: 'all', label: 'Actividades del día', count: 2, tone: 'primary' },
            { key: 'attention', label: 'Requiere atención', count: 1, tone: 'warning' },
        ],
        workload: {
            by_barber: [
                {
                    key: 'barber-01JBARBER',
                    name: 'Luis',
                    appointment_count: 4,
                    active_count: 3,
                    attention_count: 2,
                    booked_minutes: 90,
                    href: '/app/mb/actividad?date=2026-11-28&barber=01JBARBER',
                },
                {
                    key: 'barber-02JBARBER',
                    name: 'Ana',
                    appointment_count: 2,
                    active_count: 1,
                    attention_count: 0,
                    booked_minutes: 45,
                    href: null,
                },
            ],
            by_branch: [
                {
                    key: 'branch-01JBRANCH',
                    name: 'Central',
                    appointment_count: 6,
                    active_count: 4,
                    attention_count: 2,
                    booked_minutes: 135,
                    href: '/app/mb/actividad?date=2026-11-28&branch=01JBRANCH',
                },
            ],
        },
        incidents: {
            can_create: true,
            can_resolve: true,
            types: [
                { value: 'delay', label: 'Retraso en la cita' },
                { value: 'other', label: 'Otro' },
            ],
            open: [
                {
                    public_id: '01JINCIDENT0000000000000001',
                    type: 'delay',
                    type_label: 'Retraso en la cita',
                    status: 'open',
                    status_label: 'Abierta',
                    description: 'El cliente llegó diez minutos tarde.',
                    resolution_note: null,
                    reported_by: 'Owner Prueba',
                    reported_at: {
                        date: '2026-11-28',
                        time: '10:05',
                        timezone: 'America/Santo_Domingo',
                    },
                    resolved_by: null,
                    resolved_at: null,
                    can_resolve: true,
                    appointment: {
                        public_id: '01JACTIVITY00000000000000001',
                        date: '2026-11-28',
                        time: '10:00',
                        end_time: '10:30',
                        href: '/app/mb/actividad?appointment=01JACTIVITY00000000000000001',
                        branch: { public_id: '01JBRANCH', name: 'Central' },
                        barber: 'Luis Pérez',
                        customer: 'Ana Prueba',
                    },
                },
            ],
            history: [
                {
                    public_id: '01JINCIDENT0000000000000002',
                    type: 'other',
                    type_label: 'Otro',
                    status: 'resolved',
                    status_label: 'Resuelta',
                    description: 'Se atendió fuera del horario previsto.',
                    resolution_note: 'Cliente atendido sin cambios en la cita.',
                    reported_by: 'Owner Prueba',
                    reported_at: {
                        date: '2026-11-28',
                        time: '09:10',
                        timezone: 'America/Santo_Domingo',
                    },
                    resolved_by: 'Owner Prueba',
                    resolved_at: {
                        date: '2026-11-28',
                        time: '09:20',
                        timezone: 'America/Santo_Domingo',
                    },
                    can_resolve: false,
                    appointment: {
                        public_id: '01JACTIVITY00000000000000003',
                        date: '2026-11-28',
                        time: '09:00',
                        end_time: '09:30',
                        href: '/app/mb/actividad?appointment=01JACTIVITY00000000000000003',
                        branch: { public_id: '01JBRANCH', name: 'Central' },
                        barber: 'Luis Pérez',
                        customer: 'Beto Prueba',
                    },
                },
            ],
            history_limit: 20,
            limited: false,
            notice: 'Las incidencias respetan la sucursal, el barbero y la cita seleccionados, pero no el filtro de fecha de la jornada.',
        },
        items: {
            current_page: 1,
            data: [item()],
            from: 1,
            last_page: 2,
            per_page: 15,
            to: 15,
            total: 16,
        },
        unavailable: [
            {
                key: 'commercial_follow_up',
                label: 'Seguimiento comercial',
                reason: 'No existen ventas, pagos, descuentos ni reembolsos registrados en el sistema.',
            },
        ],
        notice: 'Actividades reales derivadas de citas y sus estados registrados.',
        ...overrides,
    }) as unknown as OperationalActivityProps;

const renderActivity = (activity: OperationalActivityProps = props()) =>
    render(
        <OperationalActivityIndex {...({ activity } as unknown as OperationalActivityPageProps)} />,
    );

describe('Centro de actividad operativa', () => {
    beforeEach(() => {
        mocks.routerGet.mockReset();
        mocks.routerPost.mockReset();
        mocks.routerPatch.mockReset();
        mocks.usePageMock.mockReset();
        window.history.pushState({}, '', '/app/mb/actividad');
        mocks.usePageMock.mockReturnValue({
            props: {
                tenant: { slug: 'mb' },
                flash: {},
                errors: {},
            },
        });
    });

    it('muestra actividades reales, prioridades y contexto del cliente', () => {
        renderActivity();

        expect(screen.getByText('Centro de actividad')).toBeTruthy();
        expect(screen.getAllByText('Atención inmediata').length).toBeGreaterThan(0);
        expect(screen.getByText('La cita tiene check-in registrado.')).toBeTruthy();
        expect(screen.getByText('2026-11-28 10:00–10:30')).toBeTruthy();
        expect(screen.getByText('Ana Prueba')).toBeTruthy();
        expect(screen.getByText(/Corte/)).toBeTruthy();
        expect(screen.getAllByText(/America\/Santo_Domingo/).length).toBeGreaterThan(0);
        expect(screen.getByRole('link', { name: 'Ver cliente' })).toHaveAttribute(
            'href',
            '/app/mb/customers/01JCUSTOMER',
        );
    });

    it('muestra el pulso en vivo y los cambios de estado reales', () => {
        renderActivity();

        expect(screen.getByText('Pulso de la jornada')).toBeTruthy();
        expect(screen.getByText('Servicios en curso')).toBeTruthy();
        expect(screen.getByText('Hay 1 cita en servicio en este momento.')).toBeTruthy();
        expect(screen.getByText('Últimos cambios de estado')).toBeTruthy();
        expect(screen.getByText('Cambió de Pendiente a Confirmada')).toBeTruthy();
        expect(screen.getByText('2026-11-28 10:45 · America/Santo_Domingo')).toBeTruthy();
        expect(
            screen
                .getAllByRole('link', { name: 'Ver cita' })
                .some(
                    (link) =>
                        link.getAttribute('href') ===
                        '/app/mb/actividad?appointment=01JACTIVITY00000000000000001',
                ),
        ).toBe(true);
        expect(screen.getByRole('button', { name: 'Pausar automático' })).toHaveAttribute(
            'aria-pressed',
            'true',
        );
    });

    it('muestra la carga operativa y solo enlaza filtros autorizados', () => {
        renderActivity();

        expect(screen.getByText('Carga operativa del día')).toBeTruthy();
        expect(screen.getByText('Por barbero')).toBeTruthy();
        expect(screen.getByText('Por sucursal')).toBeTruthy();
        expect(screen.getByText('Luis')).toBeTruthy();
        expect(screen.getByText('Central')).toBeTruthy();
        expect(screen.getAllByText('2 requieren atención')).toHaveLength(2);
        expect(screen.getByRole('link', { name: 'Ver actividad de Luis' })).toHaveAttribute(
            'href',
            '/app/mb/actividad?date=2026-11-28&barber=01JBARBER',
        );
        expect(screen.getByRole('link', { name: 'Ver actividad de Central' })).toHaveAttribute(
            'href',
            '/app/mb/actividad?date=2026-11-28&branch=01JBRANCH',
        );
        expect(screen.queryByRole('link', { name: 'Ver actividad de Ana' })).toBeNull();
    });

    it('no convierte acciones no implementadas en botones', () => {
        renderActivity();

        expect(screen.getByText(/Gestionar cita: No existe un flujo implementado./)).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Gestionar cita' })).toBeNull();
        expect(screen.getByText('Seguimiento comercial')).toBeTruthy();
        expect(screen.getByText(/No existen ventas, pagos, descuentos ni reembolsos/)).toBeTruthy();
    });

    it('muestra estado vacío cuando no hay actividades', () => {
        renderActivity(
            props({
                summary: props().summary.map((entry) => ({ ...entry, count: 0 })),
                workload: { by_barber: [], by_branch: [] },
                items: {
                    current_page: 1,
                    data: [],
                    from: null,
                    last_page: 1,
                    per_page: 15,
                    to: null,
                    total: 0,
                },
            }),
        );

        expect(screen.getByText('No hay actividades para estos filtros')).toBeTruthy();
        expect(
            screen.getByText('No hay carga operativa registrada para la selección actual.'),
        ).toBeTruthy();
        expect(screen.queryByText('Ana Prueba')).toBeNull();
    });

    it('muestra errores de filtros y del servidor', () => {
        mocks.usePageMock.mockReturnValue({
            props: {
                tenant: { slug: 'mb' },
                flash: { error: 'La sucursal seleccionada no pertenece a este espacio.' },
                errors: {},
            },
        });

        renderActivity();

        expect(screen.getByRole('alert').textContent).toContain(
            'La sucursal seleccionada no pertenece a este espacio.',
        );
    });

    it('aplica filtros y conserva paginación en la URL', () => {
        renderActivity();

        fireEvent.change(screen.getByLabelText('Tipo de actividad'), {
            target: { value: 'attention' },
        });
        fireEvent.change(screen.getByLabelText('Resultados por página'), {
            target: { value: '25' },
        });
        fireEvent.submit(screen.getByRole('button', { name: 'Aplicar filtros' }).closest('form')!);

        expect(mocks.routerGet).toHaveBeenCalledWith(
            expect.stringContaining('section=attention'),
            {},
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        );
        expect(mocks.routerGet).toHaveBeenCalledWith(
            expect.stringContaining('per_page=25'),
            {},
            expect.any(Object),
        );

        expect(screen.getByLabelText('Página siguiente')).toHaveAttribute(
            'href',
            expect.stringContaining('page=2'),
        );
    });

    it('registra y resuelve incidencias vinculadas a la cita seleccionada', () => {
        renderActivity();

        expect(screen.getByText('Incidencias operativas')).toBeTruthy();
        expect(screen.getByText('El cliente llegó diez minutos tarde.')).toBeTruthy();
        expect(screen.getByText(/Cliente atendido sin cambios en la cita./)).toBeTruthy();

        fireEvent.click(screen.getByRole('button', { name: 'Registrar incidencia' }));
        fireEvent.change(screen.getByLabelText('Descripción'), {
            target: { value: 'El cliente espera desde hace diez minutos.' },
        });
        fireEvent.submit(screen.getByLabelText('Descripción').closest('form')!);

        expect(mocks.routerPost).toHaveBeenCalledWith(
            '/app/mb/actividad/incidencias',
            {
                appointment: '01JACTIVITY00000000000000001',
                type: 'delay',
                description: 'El cliente espera desde hace diez minutos.',
            },
            expect.objectContaining({ preserveScroll: true }),
        );

        fireEvent.click(screen.getByRole('button', { name: 'Resolver' }));
        fireEvent.change(screen.getByLabelText('Nota de resolución (opcional)'), {
            target: { value: 'Se informó al cliente y se mantuvo el horario.' },
        });
        fireEvent.submit(screen.getByLabelText('Nota de resolución (opcional)').closest('form')!);

        expect(mocks.routerPatch).toHaveBeenCalledWith(
            '/app/mb/actividad/incidencias/01JINCIDENT0000000000000001/resolver',
            { resolution_note: 'Se informó al cliente y se mantuvo el horario.' },
            expect.objectContaining({ preserveScroll: true }),
        );
    });

    it('oculta acciones de incidencias cuando el rol solo puede consultar', () => {
        const activity = props();

        renderActivity(
            props({
                incidents: {
                    ...activity.incidents,
                    can_create: false,
                    can_resolve: false,
                    open: activity.incidents.open.map((incident) => ({
                        ...incident,
                        can_resolve: false,
                    })),
                },
            }),
        );

        expect(screen.queryByRole('button', { name: 'Registrar incidencia' })).toBeNull();
        expect(screen.queryByRole('button', { name: 'Resolver' })).toBeNull();
    });
});
