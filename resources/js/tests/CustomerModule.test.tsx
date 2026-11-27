import CustomerLoyaltyCard from '@/pages/App/Customers/LoyaltyCard';
import LoyaltyProgramCreate from '@/pages/App/LoyaltyPrograms/Create';
import LoyaltyProgramEdit from '@/pages/App/LoyaltyPrograms/Edit';
import LoyaltyProgramShow from '@/pages/App/LoyaltyPrograms/Show';
import LoyaltyProgramsIndex from '@/pages/App/LoyaltyPrograms/Index';
import type {
    LoyaltyCardProps,
    LoyaltyProgramEditProps,
    LoyaltyProgramsIndexProps,
    LoyaltyProgramShowProps,
} from '@/types';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import type { AnchorHTMLAttributes, ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const {
    usePageMock,
    routerGetMock,
    routerPostMock,
    routerPatchMock,
    confirmActionMock,
    toDataURLMock,
} = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    routerGetMock: vi.fn(),
    routerPostMock: vi.fn(),
    routerPatchMock: vi.fn(),
    confirmActionMock: vi.fn(),
    toDataURLMock: vi.fn().mockResolvedValue('data:image/png;base64,qr'),
}));

vi.mock('@inertiajs/react', () => ({
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    router: {
        get: routerGetMock,
        post: routerPostMock,
        patch: routerPatchMock,
        delete: vi.fn(),
        on: vi.fn(() => vi.fn()),
    },
    useForm: () => ({
        data: { name: '', code: '', description: '', is_active: true },
        errors: {},
        processing: false,
        setData: vi.fn(),
        clearErrors: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
    }),
    usePage: () => usePageMock(),
}));

vi.mock('@/layouts/AppLayout', () => ({
    default: ({ children }: { children: ReactNode }) => <div>{children}</div>,
}));

vi.mock('@/components/app/DeleteButton', () => ({
    default: ({ label }: { label: string }) => <button>{`Eliminar ${label}`}</button>,
}));

vi.mock('@/services/alerts', () => ({
    confirmAction: confirmActionMock,
    UserFacingError: class UserFacingError extends Error {},
}));

vi.mock('qrcode', () => ({
    default: {
        toDataURL: toDataURLMock,
    },
}));

const shared = {
    appName: 'MB Barber',
    url: '/app/acme/loyalty-programs',
    auth: null,
    customerAuth: null,
    own_barber: null,
    tenant: {
        public_id: 'tenant-1',
        name: 'Acme',
        slug: 'acme',
        currency_code: 'MXN',
        currency_scale: 2,
    },
    role: null,
    permissions: [
        'tenant.update',
        'customers.update',
        'loyalty_cards.manage',
        'loyalty_cards.validate',
    ],
    canViewSystemStatus: false,
    flash: {},
    errors: {},
};

const programProps = {
    ...shared,
    programs: {
        data: [
            {
                public_id: 'program-1',
                name: 'Visitas',
                code: 'VISITAS',
                description: 'Programa base',
                is_active: true,
                accounts_count: 0,
                cards_count: 0,
                ledger_entries_count: 0,
                created_at: '2026-11-26',
                updated_at: '2026-11-26',
            },
        ],
        current_page: 1,
        last_page: 1,
        per_page: 15,
        from: 1,
        to: 1,
        total: 1,
    },
    filters: { q: '', status: 'all', per_page: 15 },
    summary: { total: 1, active: 1, inactive: 0, with_accounts: 0 },
    available: true,
} as LoyaltyProgramsIndexProps;

const showProgramProps = {
    ...shared,
    program: {
        public_id: 'program-1',
        name: 'Visitas',
        code: 'VISITAS',
        description: 'Programa base',
        is_active: true,
        accounts_count: 2,
        cards_count: 2,
        ledger_entries_count: 4,
        created_at: '2026-11-26',
        updated_at: '2026-11-26',
    },
    history: [
        {
            action: 'loyalty_program.created',
            action_label: 'Programa creado',
            result: 'success',
            user: 'María Gómez',
            created_at: '2026-11-26 10:00:00',
        },
    ],
    can_update: true,
} as LoyaltyProgramShowProps;

const cardProps = {
    ...shared,
    customer: { public_id: 'customer-1', full_name: 'Ana Pérez' },
    card: {
        public_id: 'card-1',
        token_hint: 'A1B2',
        issued_at: '26 nov 2026, 10:00',
        rotated_at: null,
        merged_customer_count: 0,
    },
    token: 'mbc_token',
    loyaltyPending: 'Reglas pendientes.',
} as LoyaltyCardProps;

describe('CustomerModule', () => {
    beforeEach(() => {
        usePageMock.mockReset();
        routerGetMock.mockReset();
        routerPostMock.mockReset();
        routerPatchMock.mockReset();
        confirmActionMock.mockReset();
        toDataURLMock.mockReset();
        toDataURLMock.mockResolvedValue('data:image/png;base64,qr');
        usePageMock.mockReturnValue({ props: shared });
    });

    it('muestra programas, límites y búsqueda', () => {
        usePageMock.mockReturnValue({ props: programProps });
        render(<LoyaltyProgramsIndex {...programProps} />);

        expect(screen.getByText('Programas de lealtad')).toBeInTheDocument();
        expect(screen.getByText('VISITAS')).toBeInTheDocument();
        expect(screen.getByText(/reglas de puntos, vencimientos y canjes/i)).toBeInTheDocument();

        fireEvent.change(screen.getByPlaceholderText('Nombre o código'), {
            target: { value: 'Visitas' },
        });
        fireEvent.submit(screen.getByRole('button', { name: 'Buscar' }).closest('form')!);

        expect(routerGetMock).toHaveBeenCalledWith(
            '/app/acme/loyalty-programs',
            { q: 'Visitas', status: 'all', per_page: 15 },
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        );
    });

    it('muestra el detalle con indicadores reales y reglas pendientes', () => {
        usePageMock.mockReturnValue({ props: showProgramProps });
        render(<LoyaltyProgramShow {...showProgramProps} />);

        expect(screen.getByText('Cuentas creadas')).toBeInTheDocument();
        expect(screen.getAllByText('2')).toHaveLength(2);
        expect(screen.getAllByText('Pendiente · D-08').length).toBeGreaterThan(0);
        expect(screen.getByText('Programa creado')).toBeInTheDocument();
    });

    it('muestra el formulario sin reglas comerciales no aprobadas', () => {
        usePageMock.mockReturnValue({ props: shared });
        render(<LoyaltyProgramCreate />);

        expect(screen.getByText(/Solo se administra identidad/)).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Crear programa' })).toBeInTheDocument();
    });

    it('muestra el formulario de edición del programa', () => {
        const editProps = {
            ...shared,
            program: showProgramProps.program,
        } as LoyaltyProgramEditProps;
        usePageMock.mockReturnValue({ props: editProps });
        render(<LoyaltyProgramEdit {...editProps} />);

        expect(screen.getByText('Guardar cambios')).toBeInTheDocument();
        expect(screen.getByText(/No se modifican movimientos ni saldos/)).toBeInTheDocument();
    });

    it('muestra el código QR y advierte que el token solo se ve una vez', () => {
        usePageMock.mockReturnValue({ props: cardProps });
        render(<CustomerLoyaltyCard {...cardProps} />);

        expect(screen.getByText('mbc_token')).toBeInTheDocument();
        expect(screen.getByText('Código mostrado una sola vez')).toBeInTheDocument();
        expect(screen.getByText(/Muéstralo al cliente ahora/)).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Ya entregué el código' })).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Rotar código' })).toBeInTheDocument();
    });

    it('genera el QR exactamente con el token visible', async () => {
        usePageMock.mockReturnValue({ props: cardProps });
        render(<CustomerLoyaltyCard {...cardProps} />);

        await waitFor(() =>
            expect(toDataURLMock).toHaveBeenCalledWith(
                cardProps.token,
                expect.objectContaining({ width: 320, margin: 2 }),
            ),
        );
    });

    it('oculta el token y el QR al confirmar la entrega presencial', () => {
        usePageMock.mockReturnValue({ props: cardProps });
        render(<CustomerLoyaltyCard {...cardProps} />);

        fireEvent.click(screen.getByRole('button', { name: 'Ya entregué el código' }));

        expect(screen.queryByText('mbc_token')).not.toBeInTheDocument();
        expect(screen.queryByAltText('Código QR de la tarjeta')).not.toBeInTheDocument();
    });

    it('no habilita la tarjeta solo con customers.update', () => {
        usePageMock.mockReturnValue({
            props: { ...cardProps, permissions: ['customers.update'] },
        });
        render(<CustomerLoyaltyCard {...cardProps} />);

        expect(screen.queryByRole('button', { name: 'Rotar código' })).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Emitir tarjeta' })).not.toBeInTheDocument();
        expect(screen.queryByText('Escanear tarjeta')).not.toBeInTheDocument();
    });

    it('muestra el escáner solo con loyalty_cards.validate', () => {
        usePageMock.mockReturnValue({ props: cardProps });
        render(<CustomerLoyaltyCard {...cardProps} />);

        expect(screen.getByText('Escanear tarjeta')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Iniciar cámara' })).toBeInTheDocument();
    });

    it('oculta el escáner con permisos genéricos de clientes', () => {
        usePageMock.mockReturnValue({
            props: {
                ...cardProps,
                permissions: [
                    'customers.view',
                    'customers.update',
                    'tenant.update',
                    'loyalty_cards.manage',
                ],
            },
        });
        render(<CustomerLoyaltyCard {...cardProps} />);

        expect(screen.queryByText('Escanear tarjeta')).not.toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Iniciar cámara' })).not.toBeInTheDocument();
        expect(screen.queryByLabelText('Código manual')).not.toBeInTheDocument();
    });
});
