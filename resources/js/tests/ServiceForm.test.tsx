import ServiceForm from '@/components/forms/ServiceForm';
import type { ServiceRecord } from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { usePageMock, useFormMock, postMock, putMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    useFormMock: vi.fn(),
    postMock: vi.fn(),
    putMock: vi.fn(),
}));

vi.mock('@inertiajs/react', () => ({
    Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
        <a href={href} {...props}>
            {children}
        </a>
    ),
    useForm: (initial: Record<string, unknown>) => useFormMock(initial),
    usePage: () => usePageMock(),
}));

const sharedProps = {
    tenant: {
        public_id: 'tenant-1',
        name: 'Acme',
        slug: 'acme',
        currency_code: 'MXN',
        currency_scale: 2,
    },
};

const service: ServiceRecord = {
    public_id: 'service-1',
    name: 'Corte clásico',
    description: 'Corte con acabado tradicional.',
    duration_minutes: 45,
    buffer_before_minutes: 5,
    buffer_after_minutes: 10,
    price: '350.50',
    price_display: 'MXN 350.50',
    tax_included: false,
    is_active: false,
    created_at: '2026-11-20T10:00:00.000000Z',
    updated_at: '2026-11-26T10:00:00.000000Z',
};

describe('ServiceForm', () => {
    beforeEach(() => {
        postMock.mockReset();
        putMock.mockReset();
        useFormMock.mockReset();
        usePageMock.mockReset();
        usePageMock.mockReturnValue({ props: sharedProps });
        useFormMock.mockImplementation((initial) => ({
            data: { ...initial },
            errors: {},
            processing: false,
            setData: vi.fn(),
            post: postMock,
            put: putMock,
        }));
    });

    it('muestra valores iniciales según la moneda del tenant y envía la creación', () => {
        render(<ServiceForm submitLabel="Crear servicio" cancelHref="/app/acme/services" />);

        expect(screen.getByLabelText(/Nombre/)).toHaveValue('');
        expect(screen.getByLabelText(/Duración/)).toHaveValue(30);
        expect(screen.getByLabelText(/Precio/)).toHaveValue('0.00');
        expect(screen.getByText(/Moneda MXN, 2 decimales/)).toBeInTheDocument();
        expect(screen.getByRole('link', { name: 'Cancelar' })).toHaveAttribute(
            'href',
            '/app/acme/services',
        );

        fireEvent.submit(screen.getByRole('button', { name: 'Crear servicio' }).closest('form')!);

        expect(postMock).toHaveBeenCalledWith('/app/acme/services');
        expect(putMock).not.toHaveBeenCalled();
    });

    it('precarga la edición y envía la actualización por identificador público', () => {
        useFormMock.mockImplementation((initial) => ({
            data: { ...initial },
            errors: {},
            processing: false,
            setData: vi.fn(),
            post: postMock,
            put: putMock,
        }));

        render(
            <ServiceForm
                service={service}
                submitLabel="Guardar cambios"
                cancelHref="/app/acme/services"
            />,
        );

        expect(screen.getByLabelText(/Nombre/)).toHaveValue('Corte clásico');
        expect(screen.getByLabelText(/Duración/)).toHaveValue(45);
        expect(screen.getByLabelText(/Buffer antes/)).toHaveValue(5);
        expect(screen.getByLabelText(/Buffer después/)).toHaveValue(10);
        expect(screen.getByLabelText(/Precio/)).toHaveValue('350.50');
        expect(screen.getByLabelText('Impuesto incluido')).not.toBeChecked();

        fireEvent.submit(screen.getByRole('button', { name: 'Guardar cambios' }).closest('form')!);

        expect(putMock).toHaveBeenCalledWith('/app/acme/services/service-1');
        expect(postMock).not.toHaveBeenCalled();
    });

    it('muestra errores de validación del formulario', () => {
        useFormMock.mockImplementation((initial) => ({
            data: { ...initial },
            errors: { name: 'Ya existe un servicio con ese nombre en esta organización.' },
            processing: false,
            setData: vi.fn(),
            post: postMock,
            put: putMock,
        }));

        render(<ServiceForm submitLabel="Crear servicio" cancelHref="/app/acme/services" />);

        expect(
            screen.getByText('Ya existe un servicio con ese nombre en esta organización.'),
        ).toBeInTheDocument();
    });
});
