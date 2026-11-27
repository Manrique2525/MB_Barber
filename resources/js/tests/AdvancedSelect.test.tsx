import { act, fireEvent, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { useState } from 'react';
import { describe, expect, it, vi } from 'vitest';
import AdvancedSelect from '@/components/forms/AdvancedSelect';
import type { AdvancedSelectOption } from '@/components/forms/AdvancedSelect';

const localOptions: AdvancedSelectOption<string>[] = [
    { value: 'bra-1', label: 'María López' },
    { value: 'bra-2', label: 'Carlos Ruiz' },
    { value: 'bra-3', label: 'Lucía Pérez' },
];

function SingleHarness() {
    const [value, setValue] = useState<string | null>(null);

    return (
        <AdvancedSelect<string>
            label="Barbero"
            name="barber_public_id"
            options={localOptions}
            value={value}
            onChange={setValue}
        />
    );
}

function MultiHarness() {
    const [values, setValues] = useState<number[]>([]);

    return (
        <AdvancedSelect<number>
            isMulti
            label="Servicios"
            name="service_ids"
            options={[
                { value: 1, label: 'Corte' },
                { value: 2, label: 'Afeitado' },
            ]}
            value={values}
            onChange={setValues}
        />
    );
}

describe('AdvancedSelect', () => {
    it('renderiza la etiqueta y filtra opciones locales mientras se escribe', async () => {
        const user = userEvent.setup();
        render(<SingleHarness />);

        const combobox = screen.getByRole('combobox');
        expect(screen.getByLabelText('Barbero')).toBe(combobox);

        await user.type(combobox, 'mar');

        expect(screen.getByText('María López')).toBeInTheDocument();
        expect(screen.queryByText('Carlos Ruiz')).not.toBeInTheDocument();
    });

    it('selecciona una opción local y sincroniza el input oculto', async () => {
        const user = userEvent.setup();
        render(<SingleHarness />);

        await user.click(screen.getByRole('combobox'));
        await user.click(screen.getByText('María López'));

        expect(
            document.querySelector<HTMLInputElement>('input[name="barber_public_id"]'),
        ).toHaveValue('bra-1');
    });

    it('limpia la selección', async () => {
        const user = userEvent.setup();
        render(<SingleHarness />);

        await user.click(screen.getByRole('combobox'));
        await user.click(screen.getByText('Carlos Ruiz'));
        expect(
            document.querySelector<HTMLInputElement>('input[name="barber_public_id"]'),
        ).toHaveValue('bra-2');

        await user.click(screen.getByLabelText('Limpiar selección'));
        expect(
            document.querySelector<HTMLInputElement>('input[name="barber_public_id"]'),
        ).toHaveValue('');
    });

    it('selecciona múltiples opciones y genera inputs ocultos por valor', async () => {
        const user = userEvent.setup();
        render(<MultiHarness />);

        await user.click(screen.getByRole('combobox'));
        await user.click(screen.getByText('Corte'));
        await user.click(screen.getByRole('combobox'));
        await user.click(screen.getByText('Afeitado'));

        const hiddenValues = Array.from(
            document.querySelectorAll<HTMLInputElement>('input[name="service_ids[]"]'),
        ).map((input) => input.value);
        expect(hiddenValues).toEqual(['1', '2']);
    });

    it('respeta el estado deshabilitado', () => {
        render(
            <AdvancedSelect<string>
                label="Sucursal"
                options={localOptions}
                value={null}
                isDisabled
            />,
        );

        expect(screen.getByLabelText('Sucursal')).toBeDisabled();
    });

    it('respeta opciones deshabilitadas', async () => {
        const user = userEvent.setup();
        render(
            <AdvancedSelect<string>
                label="Servicio"
                name="service_id"
                options={[
                    { value: 'corte', label: 'Corte' },
                    { value: 'afeitado', label: 'Afeitado', disabled: true },
                ]}
                value={null}
            />,
        );

        await user.click(screen.getByRole('combobox'));
        const option = screen.getByRole('option', { name: 'Afeitado' });

        expect(option).toHaveAttribute('aria-disabled', 'true');

        await user.click(option);

        expect(document.querySelector<HTMLInputElement>('input[name="service_id"]')).toHaveValue(
            '',
        );
    });

    it('muestra el estado de carga configurado', () => {
        render(
            <AdvancedSelect<string>
                label="Cliente"
                options={[]}
                value={null}
                isLoading
                loadingMessage="Buscando clientes..."
            />,
        );

        fireEvent.keyDown(screen.getByRole('combobox'), { key: 'ArrowDown' });
        expect(screen.getByText('Buscando clientes...')).toBeInTheDocument();
    });

    it('muestra el mensaje sin resultados', async () => {
        const user = userEvent.setup();
        render(<SingleHarness />);

        await user.type(screen.getByRole('combobox'), 'zzz');
        expect(screen.getByText('Sin resultados')).toBeInTheDocument();
    });

    it('conecta errores de validación y atributos ARIA', () => {
        render(
            <AdvancedSelect<string>
                label="Barbero"
                options={localOptions}
                value={null}
                error="Selecciona un barbero"
            />,
        );

        const combobox = screen.getByRole('combobox');
        const describedBy = combobox.getAttribute('aria-describedby');

        expect(screen.getByRole('alert')).toHaveTextContent('Selecciona un barbero');
        expect(combobox).toHaveAttribute('aria-invalid', 'true');
        expect(describedBy).toBeTruthy();
        const descriptions = (describedBy as string)
            .split(' ')
            .map((id) => document.getElementById(id))
            .filter((element): element is HTMLElement => element !== null);
        expect(
            descriptions.some((element) => element.textContent?.includes('Selecciona un barbero')),
        ).toBe(true);
    });

    it('marca visualmente y para lectores de pantalla un campo obligatorio', () => {
        render(
            <AdvancedSelect<string>
                label="Sucursal"
                required
                options={localOptions}
                value={null}
            />,
        );

        expect(screen.getByRole('combobox')).toHaveAttribute('aria-required', 'true');
        expect(screen.getByText(/Sucursal/)).toHaveTextContent('(obligatorio)');
    });

    it('carga opciones remotas después del debounce sin consultar al montar', async () => {
        const loadOptions = vi.fn(async (inputValue: string) => [
            { value: `remote-${inputValue}`, label: `Resultado ${inputValue}` },
        ]);

        render(
            <AdvancedSelect<string>
                label="Cliente"
                options={[]}
                loadOptions={loadOptions}
                value={null}
            />,
        );

        expect(loadOptions).not.toHaveBeenCalled();

        fireEvent.change(screen.getByRole('combobox'), { target: { value: 'mar' } });

        await waitFor(
            () => {
                expect(loadOptions).toHaveBeenCalledWith('mar', expect.any(AbortSignal));
            },
            { timeout: 1000 },
        );
        expect(await screen.findByText('Resultado mar')).toBeInTheDocument();
    });

    it('descarta respuestas remotas obsoletas', async () => {
        let resolveFirst: ((options: AdvancedSelectOption<string>[]) => void) | undefined;
        let resolveSecond: ((options: AdvancedSelectOption<string>[]) => void) | undefined;

        const loadOptions = vi.fn(
            (inputValue: string) =>
                new Promise<AdvancedSelectOption<string>[]>((resolve) => {
                    if (inputValue === 'a') resolveFirst = resolve;
                    else resolveSecond = resolve;
                }),
        );

        render(
            <AdvancedSelect<string>
                label="Cliente"
                options={[]}
                loadOptions={loadOptions}
                value={null}
            />,
        );

        const combobox = screen.getByRole('combobox');
        fireEvent.change(combobox, { target: { value: 'a' } });
        await waitFor(
            () => expect(loadOptions).toHaveBeenCalledWith('a', expect.any(AbortSignal)),
            {
                timeout: 1000,
            },
        );

        fireEvent.change(combobox, { target: { value: 'ab' } });
        await waitFor(
            () => expect(loadOptions).toHaveBeenCalledWith('ab', expect.any(AbortSignal)),
            {
                timeout: 1000,
            },
        );

        await act(async () => {
            resolveSecond?.([{ value: 'remote-ab', label: 'Reciente ab' }]);
            resolveFirst?.([{ value: 'remote-a', label: 'Obsoleto a' }]);
            await Promise.resolve();
        });

        expect(await screen.findByText('Reciente ab')).toBeInTheDocument();
        expect(screen.queryByText('Obsoleto a')).not.toBeInTheDocument();
    });

    it('permite configurar el debounce de búsqueda remota', async () => {
        const loadOptions = vi.fn(async (inputValue: string) => [
            { value: `remote-${inputValue}`, label: `Resultado ${inputValue}` },
        ]);

        render(
            <AdvancedSelect<string>
                label="Cliente"
                options={[]}
                loadOptions={loadOptions}
                debounceMs={50}
                value={null}
            />,
        );

        fireEvent.change(screen.getByRole('combobox'), { target: { value: 'ana' } });
        expect(loadOptions).not.toHaveBeenCalled();

        await waitFor(() => expect(loadOptions).toHaveBeenCalledTimes(1), { timeout: 500 });
        expect(await screen.findByText('Resultado ana')).toBeInTheDocument();
    });

    it('muestra un mensaje de error cuando falla la búsqueda remota', async () => {
        const loadOptions = vi.fn(async () => {
            throw new Error('network');
        });

        render(
            <AdvancedSelect<string>
                label="Cliente"
                options={[]}
                loadOptions={loadOptions}
                debounceMs={50}
                searchErrorMessage="No se pudieron cargar los clientes."
                value={null}
            />,
        );

        fireEvent.change(screen.getByRole('combobox'), { target: { value: 'ana' } });

        expect(await screen.findByText('No se pudieron cargar los clientes.')).toBeInTheDocument();
        expect(screen.getByRole('combobox')).toHaveAttribute('aria-invalid', 'true');
    });
});
