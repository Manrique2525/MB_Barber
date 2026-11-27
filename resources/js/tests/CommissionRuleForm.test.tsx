import CommissionRuleForm from '@/components/forms/CommissionRuleForm';
import type { CommissionRuleRecord } from '@/types';
import { fireEvent, render, screen } from '@testing-library/react';
import type { AnchorHTMLAttributes } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { usePageMock, postMock, putMock } = vi.hoisted(() => ({
    usePageMock: vi.fn(),
    postMock: vi.fn(),
    putMock: vi.fn(),
}));

vi.mock('@inertiajs/react', async () => {
    const { useState } = await import('react');

    return {
        Link: ({ href, children, ...props }: AnchorHTMLAttributes<HTMLAnchorElement>) => (
            <a href={href} {...props}>
                {children}
            </a>
        ),
        useForm: (initial: Record<string, unknown>) => {
            const [data, setData] = useState(initial);

            return {
                data,
                errors: {},
                processing: false,
                setData: (key: string, value: unknown) =>
                    setData((current) => ({ ...current, [key]: value })),
                post: postMock,
                put: putMock,
            };
        },
        usePage: () => usePageMock(),
    };
});

vi.mock('@/components/forms/AdvancedSelect', () => ({
    default: ({
        label,
        value,
        onChange,
        options,
        error,
    }: {
        label: string;
        value: string;
        onChange: (value: string | null) => void;
        options: { value: string; label: string }[];
        error?: string;
    }) => (
        <label>
            {label}
            <select value={value} onChange={(event) => onChange(event.target.value)}>
                <option value="">Selecciona una opción</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            {error && <span role="alert">{error}</span>}
        </label>
    ),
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

const options = {
    barbers: [{ public_id: 'barber-1', label: 'Ana López', is_active: true }],
    services: [{ public_id: 'service-1', label: 'Corte clásico', is_active: true }],
};

const rule: CommissionRuleRecord = {
    public_id: 'rule-1',
    target_type: 'service',
    target_label: 'Corte clásico',
    calculation_type: 'percentage',
    rate_bps: 1250,
    value: null,
    value_display: '12.50%',
    barber: null,
    service: { public_id: 'service-1', name: 'Corte clásico', is_active: true },
    is_active: true,
    created_at: '2026-11-20T10:00:00.000000Z',
    updated_at: '2026-11-26T10:00:00.000000Z',
};

describe('CommissionRuleForm', () => {
    beforeEach(() => {
        usePageMock.mockReset();
        postMock.mockReset();
        putMock.mockReset();
        usePageMock.mockReturnValue({ props: sharedProps });
    });

    it('muestra la advertencia de decisiones pendientes y crea una regla fija', () => {
        render(
            <CommissionRuleForm
                options={options}
                submitLabel="Crear regla"
                cancelHref="/app/acme/commissions"
            />,
        );

        expect(screen.getByText(/D-04 y D-05/)).toBeInTheDocument();
        expect(screen.getByLabelText(/Aplicar por/)).toHaveValue('barber');
        expect(screen.getByLabelText(/Tipo de comisión/)).toHaveValue('fixed');
        expect(screen.getByLabelText(/Importe fijo/)).toHaveValue('');

        fireEvent.submit(screen.getByRole('button', { name: 'Crear regla' }).closest('form')!);

        expect(postMock).toHaveBeenCalledWith('/app/acme/commissions', { preserveScroll: true });
        expect(putMock).not.toHaveBeenCalled();
    });

    it('precarga la edición porcentual y envía la actualización', () => {
        render(
            <CommissionRuleForm
                rule={rule}
                options={options}
                submitLabel="Guardar cambios"
                cancelHref="/app/acme/commissions"
            />,
        );

        expect(screen.getByLabelText(/Aplicar por/)).toHaveValue('service');
        expect(screen.getByLabelText(/Tipo de comisión/)).toHaveValue('percentage');
        expect(screen.getByLabelText(/Porcentaje/)).toHaveValue(1250);

        fireEvent.submit(screen.getByRole('button', { name: 'Guardar cambios' }).closest('form')!);

        expect(putMock).toHaveBeenCalledWith('/app/acme/commissions/rule-1', {
            preserveScroll: true,
        });
        expect(postMock).not.toHaveBeenCalled();
    });

    it('cambia el selector según el tipo de regla', () => {
        render(
            <CommissionRuleForm
                options={options}
                submitLabel="Crear regla"
                cancelHref="/app/acme/commissions"
            />,
        );

        fireEvent.change(screen.getByLabelText(/Aplicar por/), { target: { value: 'service' } });

        expect(screen.getByLabelText('Servicio')).toBeInTheDocument();
        expect(screen.queryByLabelText('Barbero')).not.toBeInTheDocument();
    });
});
