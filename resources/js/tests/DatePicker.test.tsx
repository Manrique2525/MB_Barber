import { fireEvent, render, screen, within } from '@testing-library/react';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vitest';
import DatePicker from '@/components/forms/DatePicker';
import type { DateRangeValue } from '@/components/forms/DatePicker';
import { formatCalendarDate, parseCalendarDate, todayCalendarDateInTimeZone } from '@/lib/date';

function SingleHarness() {
    const [value, setValue] = useState<string | null>('2026-11-15');

    return (
        <>
            <DatePicker label="Fecha" name="date" value={value} onChange={setValue} />
            <output data-testid="valor">{value ?? ''}</output>
        </>
    );
}

function RangeHarness() {
    const [value, setValue] = useState<DateRangeValue>({ from: null, to: null });

    return (
        <>
            <DatePicker
                mode="range"
                label="Rango"
                nameFrom="date_from"
                nameTo="date_to"
                value={value}
                onChange={setValue}
            />
            <output data-testid="rango">{`${value.from ?? ''}|${value.to ?? ''}`}</output>
        </>
    );
}

async function openSingleCalendar() {
    const trigger = screen.getByText('15/11/2026').closest('button');
    expect(trigger).not.toBeNull();
    fireEvent.click(trigger as HTMLButtonElement);
    return screen.findByRole('dialog', { name: 'Seleccionar Fecha' });
}

describe('DatePicker', () => {
    it('muestra el estado vacío con placeholder', () => {
        render(<DatePicker label="Fecha" value={null} />);

        expect(screen.getByText('Seleccionar fecha')).toBeInTheDocument();
    });

    it('muestra la fecha local y devuelve YYYY-MM-DD al seleccionar un día', async () => {
        render(<SingleHarness />);

        expect(screen.getByText('15/11/2026')).toBeInTheDocument();
        expect(document.querySelector<HTMLInputElement>('input[name="date"]')).toHaveValue(
            '2026-11-15',
        );

        const dialog = await openSingleCalendar();
        const day = within(dialog).getByRole('button', { name: /20 de noviembre de 2026/ });
        fireEvent.click(day);

        expect(screen.getByTestId('valor')).toHaveTextContent('2026-11-20');
        expect(document.querySelector<HTMLInputElement>('input[name="date"]')).toHaveValue(
            '2026-11-20',
        );
    });

    it('deshabilita fechas fuera de minDate y maxDate', async () => {
        render(
            <DatePicker
                label="Fecha"
                value="2026-11-15"
                minDate="2026-11-10"
                maxDate="2026-11-20"
            />,
        );

        const dialog = await openSingleCalendar();

        expect(
            within(dialog).getByRole('button', { name: 'lunes, 9 de noviembre de 2026' }),
        ).toBeDisabled();
        expect(
            within(dialog).getByRole('button', { name: 'sábado, 21 de noviembre de 2026' }),
        ).toBeDisabled();
        expect(
            within(dialog).getByRole('button', {
                name: 'domingo, 15 de noviembre de 2026, seleccionado',
            }),
        ).toBeEnabled();
    });

    it('deshabilita fechas específicas', async () => {
        render(<DatePicker label="Fecha" value="2026-11-15" disabledDates={['2026-11-18']} />);

        const dialog = await openSingleCalendar();

        expect(
            within(dialog).getByRole('button', { name: /18 de noviembre de 2026/ }),
        ).toBeDisabled();
    });

    it('localiza meses y accesibilidad en español', async () => {
        render(<DatePicker label="Fecha" value="2026-11-15" />);

        const dialog = await openSingleCalendar();

        expect(within(dialog).getByRole('grid')).toHaveAttribute('aria-label', 'noviembre 2026');
        expect(within(dialog).getByRole('combobox', { name: 'Elegir el mes' })).toHaveValue('10');
        expect(within(dialog).getByRole('option', { name: 'noviembre' })).toBeInTheDocument();
    });

    it('localiza el formato de fecha', () => {
        render(
            <DatePicker label="Fecha" value="2026-11-15" displayFormat="d 'de' MMMM 'de' yyyy" />,
        );

        expect(screen.getByText('15 de noviembre de 2026')).toBeInTheDocument();
    });

    it('selecciona un rango y sincroniza los inputs ocultos', async () => {
        render(<RangeHarness />);

        fireEvent.click(screen.getByRole('button', { name: /Rango/ }));
        const dialog = await screen.findByRole('dialog', { name: 'Seleccionar Rango' });

        fireEvent.click(within(dialog).getByRole('button', { name: /10 de noviembre de 2026/ }));
        fireEvent.click(within(dialog).getByRole('button', { name: /14 de noviembre de 2026/ }));

        expect(screen.getByTestId('rango')).toHaveTextContent('2026-11-10|2026-11-14');
        expect(document.querySelector<HTMLInputElement>('input[name="date_from"]')).toHaveValue(
            '2026-11-10',
        );
        expect(document.querySelector<HTMLInputElement>('input[name="date_to"]')).toHaveValue(
            '2026-11-14',
        );
    });

    it('respeta el estado deshabilitado', () => {
        render(<DatePicker label="Fecha" value="2026-11-15" disabled />);

        expect(screen.getByText('15/11/2026').closest('button')).toBeDisabled();
    });

    it('conecta errores de validación', () => {
        render(<DatePicker label="Fecha" value={null} error="Fecha obligatoria" />);

        const trigger = screen.getByText('Seleccionar fecha').closest('button');
        const describedBy = trigger?.getAttribute('aria-describedby');

        expect(screen.getByRole('alert')).toHaveTextContent('Fecha obligatoria');
        expect(trigger).toHaveAttribute('aria-invalid', 'true');
        expect(describedBy).toBeTruthy();
        expect(document.getElementById(describedBy as string)).toHaveTextContent(
            'Fecha obligatoria',
        );
    });

    it('preserva fechas de calendario sin desplazamientos UTC', () => {
        const parsed = parseCalendarDate('2026-11-15');

        expect(parsed).toBeDefined();
        expect(formatCalendarDate(parsed as Date)).toBe('2026-11-15');
        expect(parseCalendarDate('2026-02-30')).toBeUndefined();

        vi.useFakeTimers();
        try {
            vi.setSystemTime(new Date('2026-11-24T05:30:00Z'));
            expect(todayCalendarDateInTimeZone('America/Mexico_City')).toBe('2026-11-23');
        } finally {
            vi.useRealTimers();
        }
    });

    it('limpia la fecha desde el botón del campo', () => {
        render(<SingleHarness />);

        fireEvent.click(screen.getByRole('button', { name: 'Limpiar fecha' }));

        expect(screen.getByTestId('valor')).toHaveTextContent('');
        expect(document.querySelector<HTMLInputElement>('input[name="date"]')).toHaveValue('');
    });

    it('muestra estado de carga y deshabilita el campo', () => {
        render(<DatePicker label="Fecha" value="2026-11-15" loading />);

        const trigger = screen.getByText('15/11/2026').closest('button');

        expect(trigger).toBeDisabled();
        expect(trigger).toHaveAttribute('aria-busy', 'true');
    });
});
